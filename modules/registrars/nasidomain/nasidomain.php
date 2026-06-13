<?php
/**
 * NasiDomain Registrar Module for WHMCS
 *
 * Connects WHMCS domain operations to the NasiDomain API Bridge.
 *
 * @package  NasiDomain Registrar
 * @version  1.0.0
 * @author   Hostnasi Technologies
 * @link     https://hostnasi.com
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

// ─── Configuration ────────────────────────────────────────────────────────────

/**
 * Module metadata
 */
function nasidomain_MetaData()
{
    return [
        'DisplayName'               => 'NasiDomain Registrar',
        'APIVersion'                => '1.1',
        'StripTagsFromParams'       => false,
    ];
}

/**
 * Module configuration fields shown in WHMCS Admin → Registrars.
 */
function nasidomain_getConfigArray()
{
    return [
        'FriendlyName' => [
            'Type'  => 'System',
            'Value' => 'NasiDomain Registrar',
        ],
        'api_url' => [
            'FriendlyName' => 'API Base URL',
            'Type'         => 'text',
            'Size'         => '80',
            'Default'      => 'https://yourdomain.com/modules/addons/nasidomain_api/api.php',
            'Description'  => 'Full URL to your NasiDomain API Bridge endpoint.',
        ],
        'api_key' => [
            'FriendlyName' => 'API Key',
            'Type'         => 'text',
            'Size'         => '60',
            'Default'      => '',
            'Description'  => 'Your ndk_xxxxxxxxxx API key.',
        ],
        'api_secret' => [
            'FriendlyName' => 'API Secret',
            'Type'         => 'password',
            'Size'         => '60',
            'Default'      => '',
            'Description'  => 'Your API secret (shown only once at key creation).',
        ],
        'timeout' => [
            'FriendlyName' => 'Request Timeout (seconds)',
            'Type'         => 'text',
            'Size'         => '5',
            'Default'      => '30',
            'Description'  => 'HTTP timeout for API requests.',
        ],
        'debug_mode' => [
            'FriendlyName' => 'Debug Logging',
            'Type'         => 'yesno',
            'Default'      => 'no',
            'Description'  => 'Log all API requests and responses to the WHMCS activity log.',
        ],
    ];
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Make an authenticated request to the NasiDomain API Bridge.
 *
 * @param  array  $params    WHMCS registrar params (contains api_url, api_key, api_secret).
 * @param  string $action    API action (check, register, renew, etc.).
 * @param  array  $body      JSON body for POST requests.
 * @param  string $method    HTTP method (GET or POST).
 * @return array  Decoded JSON response.
 */
function nasidomain_call(array $params, string $action, array $body = [], string $method = 'POST'): array
{
    $baseUrl = rtrim($params['api_url'] ?? '', '/');
    $timeout = intval($params['timeout'] ?? 30);
    $debug   = ($params['debug_mode'] ?? 'no') === 'on';

    $url = $baseUrl . '?action=' . urlencode($action);

    $ch = curl_init();

    $headers = [
        'X-API-Key: '    . ($params['api_key']    ?? ''),
        'X-API-Secret: ' . ($params['api_secret'] ?? ''),
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT      => 'NasiDomainRegistrar/1.0.0 WHMCS',
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    } else {
        // Append body params as query string for GET
        if (!empty($body)) {
            $url .= '&' . http_build_query($body);
            curl_setopt($ch, CURLOPT_URL, $url);
        }
        curl_setopt($ch, CURLOPT_HTTPGET, true);
    }

    $responseRaw = curl_exec($ch);
    $httpCode    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError   = curl_error($ch);
    curl_close($ch);

    if ($debug) {
        logActivity(sprintf(
            '[NasiDomain] %s %s | body: %s | http: %d | resp: %s',
            $method, $action, json_encode($body), $httpCode, $responseRaw
        ));
    }

    if ($curlError) {
        return ['success' => false, 'error' => 'cURL error: ' . $curlError, 'code' => 'CURL_ERROR'];
    }

    $decoded = json_decode($responseRaw, true);
    if (!is_array($decoded)) {
        return ['success' => false, 'error' => 'Invalid JSON response', 'code' => 'INVALID_RESPONSE', 'raw' => $responseRaw];
    }

    return $decoded;
}

/**
 * Build a contact array from WHMCS registrar params.
 */
function nasidomain_buildContact(array $params): array
{
    return [
        'firstname' => $params['firstname']    ?? '',
        'lastname'  => $params['lastname']     ?? '',
        'email'     => $params['email']        ?? '',
        'phone'     => $params['phonenumber']  ?? '',
        'address1'  => $params['address1']     ?? '',
        'address2'  => $params['address2']     ?? '',
        'city'      => $params['city']         ?? '',
        'state'     => $params['state']        ?? '',
        'postcode'  => $params['postcode']     ?? '',
        'country'   => $params['country']      ?? 'TZ',
        'companyname' => $params['companyname'] ?? '',
    ];
}

/**
 * Extract nameservers from WHMCS params into an array.
 */
function nasidomain_buildNameservers(array $params): array
{
    $ns = [];
    for ($i = 1; $i <= 5; $i++) {
        $key = 'ns' . $i;
        if (!empty($params[$key])) {
            $ns[] = $params[$key];
        }
    }
    return $ns;
}

/**
 * Normalize nameservers into WHMCS ns1..ns5 field format.
 */
function nasidomain_formatNameserverFields(array $nameservers): array
{
    $result = [];

    // Support both indexed arrays and associative keys like ns1, ns2 from API.
    if (!empty($nameservers['ns1'])) {
        for ($i = 1; $i <= 5; $i++) {
            $key = 'ns' . $i;
            if (!empty($nameservers[$key])) {
                $result[$key] = $nameservers[$key];
            }
        }
        return $result;
    }

    $index = 1;
    foreach ($nameservers as $server) {
        if ($index > 5) {
            break;
        }

        if (!empty($server)) {
            $result['ns' . $index] = $server;
            $index++;
        }
    }

    return $result;
}

// ─── Domain Operations ────────────────────────────────────────────────────────

/**
 * Check domain availability.
 *
 * @param  array $params WHMCS params (includes 'domainList' for batch or 'sld'+'tld')
 * @return \WHMCS\Domains\DomainLookup\ResultsList|array
 */
function nasidomain_CheckAvailability(array $params)
{
    try {
        $searchTerm = $params['searchTerm']    ?? ($params['sld'] . '.' . $params['tld']);
        $tldsToCheck = $params['tldsToSearch'] ?? [$params['tld']];

        $results = new \WHMCS\Domains\DomainLookup\ResultsList();

        foreach ($tldsToCheck as $tld) {
            $domain   = $searchTerm . '.' . ltrim($tld, '.');
            $response = nasidomain_call($params, 'check', ['domain' => $domain], 'POST');

            $result = new \WHMCS\Domains\DomainLookup\SearchResult($searchTerm, $tld);

            if (!empty($response['success'])) {
                $status = $response['available']
                    ? \WHMCS\Domains\DomainLookup\SearchResult::STATUS_NOT_REGISTERED
                    : \WHMCS\Domains\DomainLookup\SearchResult::STATUS_REGISTERED;
                $result->setStatus($status);

                if (!empty($response['price'])) {
                    $pricing = $response['price'];
                    $result->setSuggestedPrice($pricing['register'] ?? null);
                }
            } else {
                $result->setStatus(\WHMCS\Domains\DomainLookup\SearchResult::STATUS_UNKNOWN);
            }

            $results->append($result);
        }

        return $results;
    } catch (\Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

/**
 * Register a new domain.
 */
function nasidomain_RegisterDomain(array $params): array
{
    $domain = $params['sld'] . '.' . $params['tld'];

    $body = [
        'domain'      => $domain,
        'years'       => intval($params['regperiod'] ?? 1),
        'nameservers' => nasidomain_buildNameservers($params),
        'contact'     => nasidomain_buildContact($params),
    ];

    $response = nasidomain_call($params, 'register', $body, 'POST');

    if (!empty($response['success'])) {
        return ['success' => true];
    }

    return [
        'error' => $response['error'] ?? 'Domain registration failed',
    ];
}

/**
 * Renew a domain.
 */
function nasidomain_RenewDomain(array $params): array
{
    $domain = $params['sld'] . '.' . $params['tld'];

    $body = [
        'domain' => $domain,
        'years'  => intval($params['regperiod'] ?? 1),
    ];

    $response = nasidomain_call($params, 'renew', $body, 'POST');

    if (!empty($response['success'])) {
        return ['success' => true];
    }

    return [
        'error' => $response['error'] ?? 'Domain renewal failed',
    ];
}

/**
 * Initiate a domain transfer in.
 */
function nasidomain_TransferDomain(array $params): array
{
    $domain = $params['sld'] . '.' . $params['tld'];

    $body = [
        'domain'   => $domain,
        'epp_code' => $params['eppcode'] ?? '',
        'years'    => intval($params['regperiod'] ?? 1),
        'contact'  => nasidomain_buildContact($params),
    ];

    $response = nasidomain_call($params, 'transfer', $body, 'POST');

    if (!empty($response['success'])) {
        return ['success' => true];
    }

    return [
        'error' => $response['error'] ?? 'Domain transfer failed',
    ];
}

/**
 * Get domain nameservers.
 */
function nasidomain_GetNameservers(array $params): array
{
    $domain   = $params['sld'] . '.' . $params['tld'];
    $response = nasidomain_call($params, 'info', ['domain' => $domain], 'GET');

    if (!empty($response['success']) && !empty($response['nameservers'])) {
        return nasidomain_formatNameserverFields($response['nameservers']);
    }

    return ['error' => $response['error'] ?? 'Failed to retrieve nameservers'];
}

/**
 * Update domain nameservers.
 */
function nasidomain_SaveNameservers(array $params): array
{
    $domain = $params['sld'] . '.' . $params['tld'];

    $body = [
        'domain'      => $domain,
        'nameservers' => nasidomain_buildNameservers($params),
    ];

    $response = nasidomain_call($params, 'nameservers', $body, 'POST');

    if (!empty($response['success'])) {
        return ['success' => true];
    }

    return ['error' => $response['error'] ?? 'Nameserver update failed'];
}

/**
 * Get domain information (expiry, status, etc.)
 */
function nasidomain_GetDomainInformation(array $params): array
{
    $domain   = $params['sld'] . '.' . $params['tld'];
    $response = nasidomain_call($params, 'info', ['domain' => $domain], 'GET');

    if (!empty($response['success'])) {
        $nsData = nasidomain_formatNameserverFields($response['nameservers'] ?? []);

        return array_merge([
            'success'                  => true,
            'expirydate'               => $response['expiry_date'] ?? '',
            'registrationdate'         => $response['registration_date'] ?? '',
            'status'                   => $response['status'] ?? '',
            'nameservers'              => $nsData,
            'transferlock'             => 0,
        ], $nsData);
    }

    return ['error' => $response['error'] ?? 'Failed to get domain information'];
}

/**
 * Get registrar lock status.
 * NasiDomain API does not currently expose lock status — return unlocked by default.
 */
function nasidomain_GetRegistrarLock(array $params): string
{
    return 'unlocked';
}

/**
 * Save registrar lock status (no-op — not supported by this API).
 */
function nasidomain_SaveRegistrarLock(array $params): array
{
    return ['error' => 'Registrar lock management is not supported by this registrar.'];
}

/**
 * Get domain contact details.
 */
function nasidomain_GetContactDetails(array $params): array
{
    $domain   = $params['sld'] . '.' . $params['tld'];
    $response = nasidomain_call($params, 'info', ['domain' => $domain], 'GET');

    if (!empty($response['success']) && !empty($response['whois'])) {
        $whois = $response['whois'];
        $contact = [
            'First Name'    => $whois['firstname']   ?? '',
            'Last Name'     => $whois['lastname']    ?? '',
            'Email Address' => $whois['email']       ?? '',
            'Phone Number'  => $whois['phonenumber'] ?? '',
            'Address 1'     => $whois['address1']    ?? '',
            'City'          => $whois['city']        ?? '',
            'State'         => $whois['state']       ?? '',
            'Postcode'      => $whois['postcode']    ?? '',
            'Country'       => $whois['country']     ?? '',
        ];
        return [
            'Registrant' => $contact,
            'Admin'      => $contact,
            'Tech'       => $contact,
        ];
    }

    return [
        'Registrant' => [],
        'Admin'      => [],
        'Tech'       => [],
    ];
}

/**
 * Save contact details (not supported — NasiDomain API handles contacts via WHMCS).
 */
function nasidomain_SaveContactDetails(array $params): array
{
    return ['error' => 'Contact update via registrar is not supported. Update via WHMCS client area.'];
}

/**
 * Get EPP / auth code (not currently exposed by NasiDomain API).
 */
function nasidomain_GetEPPCode(array $params): array
{
    return ['error' => 'EPP code retrieval is not supported by this registrar API. Contact your administrator.'];
}

/**
 * Request domain deletion.
 */
function nasidomain_RequestDelete(array $params): array
{
    $domain   = $params['sld'] . '.' . $params['tld'];
    $response = nasidomain_call($params, 'delete', ['domain' => $domain], 'POST');

    if (!empty($response['success'])) {
        return ['success' => true];
    }

    return ['error' => $response['error'] ?? 'Domain deletion failed'];
}

/**
 * Sync domain expiry and status from the API into WHMCS.
 */
function nasidomain_Sync(array $params): array
{
    $domain   = $params['sld'] . '.' . $params['tld'];
    $response = nasidomain_call($params, 'info', ['domain' => $domain], 'GET');

    if (!empty($response['success'])) {
        $statusMap = [
            'Active'      => 'Active',
            'Expired'     => 'Expired',
            'Transferred' => 'Transferred Away',
            'Cancelled'   => 'Cancelled',
        ];

        return [
            'expirydate'     => $response['expiry_date'] ?? '',
            'active'         => in_array($response['status'] ?? '', ['Active', 'active']),
            'expired'        => in_array($response['status'] ?? '', ['Expired', 'expired']),
            'transferredAway'=> in_array($response['status'] ?? '', ['Transferred Away', 'transferred']),
        ];
    }

    return ['error' => $response['error'] ?? 'Sync failed'];
}

/**
 * Transfer sync — report that transfer is complete once domain becomes Active.
 */
function nasidomain_TransferSync(array $params): array
{
    $domain   = $params['sld'] . '.' . $params['tld'];
    $response = nasidomain_call($params, 'info', ['domain' => $domain], 'GET');

    if (!empty($response['success'])) {
        $isActive = in_array($response['status'] ?? '', ['Active', 'active']);
        return [
            'completed'  => $isActive,
            'failed'     => false,
            'expirydate' => $response['expiry_date'] ?? '',
        ];
    }

    return [
        'completed'  => false,
        'failed'     => true,
        'reason'     => $response['error'] ?? 'Transfer status check failed',
    ];
}
