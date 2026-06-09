# Troubleshooting Guide

This page covers common issues and how to resolve them.

---

## Enable Debug Logging

Before diagnosing any issue, enable debug logging:

1. Go to **Setup → Domain Registrars → NasiDomain Registrar → Configure**
2. Set **Debug Logging** to `Yes`
3. Reproduce the issue
4. Check **WHMCS Admin → Utilities → Activity Log** for `[NasiDomain]` entries

Each log line shows:
```
[NasiDomain] METHOD action | body: {json} | http: 200 | resp: {json}
```

Disable debug logging after diagnosing.

---

## Common Errors

### `WHMCS init not found` / `CONFIG_ERROR`

**Symptom:** API Bridge returns `{"success": false, "error": "WHMCS init not found", "code": "CONFIG_ERROR"}`

**Cause:** The `WHMCS_ROOT` path in the API Bridge `api.php` is incorrect.

**Fix:** On the API Bridge server, verify the absolute path to WHMCS. In `api.php`, the default is:
```php
define('WHMCS_ROOT', dirname(__DIR__, 3));
```
This should resolve to the document root containing `init.php`. Adjust the depth if your WHMCS is in a subdirectory.

---

### `AUTH_FAILED`

**Symptom:** `{"success": false, "error": "Invalid API key", "code": "AUTH_FAILED"}`

**Causes and fixes:**
- API key is wrong → Double-check the `ndk_` key in registrar settings
- API secret is wrong → Secrets cannot be recovered; revoke the key and create a new one
- Trailing whitespace → Ensure no spaces around the key/secret values

---

### `PERMISSION_DENIED`

**Symptom:** `{"success": false, "error": "Permission denied for endpoint: register", "code": "PERMISSION_DENIED"}`

**Fix:** Edit the API key in the API Bridge and add the missing permission (e.g. `register`, `renew`).

---

### `RATE_LIMITED`

**Symptom:** `{"success": false, "error": "Rate limit exceeded.", "code": "RATE_LIMITED"}`

**Fix:** Edit the API key and increase the rate limit (requests/minute). For a production WHMCS:
- Small site: 120/min
- Medium site: 300/min
- Large site with autocomplete: 600/min

---

### `API Function Not Found` / `REGISTRATION_FAILED`

**Symptom:** `{"success": false, "error": "API Function Not Found", "code": "REGISTRATION_FAILED"}`

**Cause:** The API Bridge calls an internal WHMCS command (`OrderDomain`) that is not available in your WHMCS version.

**Fix:**
- Verify WHMCS version on the API Bridge server
- Check WHMCS API documentation for the correct command for your version
- Contact Hostnasi Technologies for a version-specific patch

---

### `CURL_ERROR` / cURL timeout

**Symptom:** `{"success": false, "error": "cURL error: ...", "code": "CURL_ERROR"}`

**Causes and fixes:**
- API Bridge URL is wrong → Verify the URL responds in a browser
- Firewall blocking outbound HTTPS from WHMCS server → Open port 443 outbound
- API Bridge server is down → Check the Bridge server's status
- Timeout too short → Increase Request Timeout in registrar settings to `60`

---

### SSL Certificate Error

**Symptom:** cURL error about SSL certificate verification

**Cause:** The API Bridge is using a self-signed or expired SSL certificate.

**Fix (development only):** This cannot be fixed in the module settings. For production, always use a valid SSL certificate on the API Bridge. Contact your hosting provider.

---

### Module Not Appearing in WHMCS

**Symptom:** NasiDomain Registrar is not listed under Domain Registrars.

**Causes and fixes:**
- Folder name is wrong → Must be exactly `nasidomain` (lowercase)
- File is missing → Ensure `nasidomain.php` exists inside the folder
- PHP parse error → Run `php -l modules/registrars/nasidomain/nasidomain.php` to check for syntax errors

---

### Domain Check Returns UNKNOWN

**Symptom:** Availability check shows Unknown status for all domains.

**Cause:** The API Bridge's `check` endpoint returned an error or unexpected format.

**Fix:**
1. Enable debug logging
2. Try a domain check
3. Check activity log for the raw API response
4. Common causes: missing `check` permission on API key, or underlying registrar WHOIS misconfiguration

---

## Checklist for New Installations

Use this checklist before going live:

- [ ] API Bridge is installed, activated, and accessible via HTTPS
- [ ] API key has all required permissions
- [ ] API key rate limit is set appropriately
- [ ] IP whitelist is configured if used
- [ ] Registrar settings are saved in WHMCS
- [ ] TLDs are assigned to NasiDomain Registrar in Domain Pricing
- [ ] Ping test via Postman returns `{"success": true}`
- [ ] Domain availability check works from WHMCS storefront
- [ ] Debug logging is disabled

---

[← Back to Home](Home.md)
