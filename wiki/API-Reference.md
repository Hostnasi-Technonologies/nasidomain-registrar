# API Reference

This page documents every function in the NasiDomain Registrar module and which NasiDomain API Bridge endpoint it calls.

---

## Helper Functions

### `nasidomain_call(array $params, string $action, array $body, string $method): array`

Core HTTP function used by all domain operations.

| Parameter | Description |
|---|---|
| `$params` | WHMCS registrar params (contains `api_url`, `api_key`, `api_secret`, `timeout`, `debug_mode`) |
| `$action` | API endpoint action: `check`, `register`, `renew`, `transfer`, `nameservers`, `info`, `delete` |
| `$body` | JSON payload to send with POST requests |
| `$method` | `GET` or `POST` |

**Headers sent on every request:**
```
X-API-Key: ndk_xxxxxxxx
X-API-Secret: your_secret
Content-Type: application/json
Accept: application/json
User-Agent: NasiDomainRegistrar/1.0.0 WHMCS
```

---

### `nasidomain_buildContact(array $params): array`

Maps WHMCS registrar `$params` to the contact object expected by the API:

```json
{
  "firstname": "...",
  "lastname": "...",
  "email": "...",
  "phone": "...",
  "address1": "...",
  "city": "...",
  "state": "...",
  "postcode": "...",
  "country": "TZ"
}
```

---

### `nasidomain_buildNameservers(array $params): array`

Extracts `ns1`–`ns5` from WHMCS params into an indexed array.

---

## Domain Functions

### `nasidomain_CheckAvailability($params)`

**API call:** `POST ?action=check`  
**Body:** `{"domain": "example.co.tz"}`

Checks single or multiple TLD availability. Returns a `ResultsList` with status `NOT_REGISTERED`, `REGISTERED`, or `UNKNOWN` per TLD.

---

### `nasidomain_RegisterDomain($params)`

**API call:** `POST ?action=register`

```json
{
  "domain": "example.co.tz",
  "years": 1,
  "nameservers": ["ns1.hostnasi.com", "ns2.hostnasi.com"],
  "contact": { "...": "..." }
}
```

Returns `['success' => true]` on success, or `['error' => '...']` on failure.

---

### `nasidomain_RenewDomain($params)`

**API call:** `POST ?action=renew`

```json
{"domain": "example.co.tz", "years": 1}
```

---

### `nasidomain_TransferDomain($params)`

**API call:** `POST ?action=transfer`

```json
{
  "domain": "example.co.tz",
  "epp_code": "auth123ABC",
  "years": 1,
  "contact": { "...": "..." }
}
```

---

### `nasidomain_GetNameservers($params)`

**API call:** `GET ?action=info&domain=example.co.tz`

Returns:
```php
['ns1' => 'ns1.hostnasi.com', 'ns2' => 'ns2.hostnasi.com']
```

---

### `nasidomain_SaveNameservers($params)`

**API call:** `POST ?action=nameservers`

```json
{
  "domain": "example.co.tz",
  "nameservers": ["ns1.hostnasi.com", "ns2.hostnasi.com"]
}
```

---

### `nasidomain_GetDomainInformation($params)`

**API call:** `GET ?action=info&domain=example.co.tz`

Returns:
```php
[
  'expirydate'       => '2027-01-01',
  'registrationdate' => '2026-01-01',
  'status'           => 'Active',
  'nameservers'      => ['ns1' => '...', 'ns2' => '...'],
  'transferlock'     => 0,
]
```

---

### `nasidomain_Sync($params)`

**API call:** `GET ?action=info&domain=example.co.tz`

Used by WHMCS domain sync cron. Returns:
```php
[
  'expirydate'      => '2027-01-01',
  'active'          => true,
  'expired'         => false,
  'transferredAway' => false,
]
```

---

### `nasidomain_TransferSync($params)`

**API call:** `GET ?action=info&domain=example.co.tz`

Returns:
```php
['completed' => true, 'failed' => false, 'expirydate' => '2027-01-01']
```

---

### `nasidomain_RequestDelete($params)`

**API call:** `POST ?action=delete`

```json
{"domain": "example.co.tz"}
```

---

### `nasidomain_GetContactDetails($params)`

**API call:** `GET ?action=info&domain=example.co.tz`

Returns Registrant, Admin, and Tech contact arrays from WHOIS data.

---

## Unsupported Functions

These functions exist for WHMCS compatibility but return an error:

| Function | Reason |
|---|---|
| `nasidomain_SaveContactDetails` | Contact management is handled at the WHMCS level |
| `nasidomain_GetEPPCode` | Not exposed via the current API Bridge version |
| `nasidomain_SaveRegistrarLock` | Lock/unlock not supported by the API |

---

## Error Response Format

All API errors follow this structure:

```json
{
  "success": false,
  "error": "Human-readable error message",
  "code": "ERROR_CODE",
  "timestamp": 1717900000
}
```

Common error codes:

| Code | Meaning |
|---|---|
| `AUTH_MISSING` | No API key/secret sent |
| `AUTH_FAILED` | Invalid key or secret |
| `KEY_SUSPENDED` | Key is suspended |
| `IP_BLOCKED` | Request from non-whitelisted IP |
| `PERMISSION_DENIED` | Key lacks permission for this action |
| `RATE_LIMITED` | Rate limit exceeded |
| `DOMAIN_NOT_FOUND` | Domain not in WHMCS database |
| `INVALID_DOMAIN` | Invalid domain format |
| `REGISTRATION_FAILED` | Internal WHMCS API error during registration |
| `CURL_ERROR` | Network connectivity issue |

---

[← Back to Home](Home.md)
