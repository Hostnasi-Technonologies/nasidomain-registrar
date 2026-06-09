# Changelog

All notable changes to the NasiDomain Registrar module are documented here.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).  
This project adheres to [Semantic Versioning](https://semver.org/).

---

## [1.0.0] — 2026-06-09

### Added
- Initial release of the NasiDomain Registrar module
- `nasidomain_getConfigArray()` — API URL, key, secret, timeout, debug mode configuration
- `nasidomain_RegisterDomain()` — Domain registration with full contact and nameserver support
- `nasidomain_RenewDomain()` — Domain renewal
- `nasidomain_TransferDomain()` — Domain transfer with EPP code support
- `nasidomain_GetNameservers()` — Retrieve domain nameservers via API info endpoint
- `nasidomain_SaveNameservers()` — Update domain nameservers (up to 5)
- `nasidomain_GetDomainInformation()` — Retrieve expiry date, status, registration date
- `nasidomain_GetContactDetails()` — Fetch registrant contact from WHOIS info
- `nasidomain_SaveContactDetails()` — Stub returning unsupported message (contacts managed at WHMCS level)
- `nasidomain_GetRegistrarLock()` — Returns `unlocked` (lock not supported via API)
- `nasidomain_SaveRegistrarLock()` — Stub returning unsupported message
- `nasidomain_GetEPPCode()` — Stub returning unsupported message
- `nasidomain_RequestDelete()` — Delete/cancel domain via API
- `nasidomain_Sync()` — Sync expiry date and status into WHMCS via periodic cron
- `nasidomain_TransferSync()` — Detect completed transfers by checking domain status
- `nasidomain_CheckAvailability()` — Single and multi-TLD domain availability check with pricing
- `nasidomain_call()` — Shared cURL HTTP helper with header-based authentication
- `nasidomain_buildContact()` — Maps WHMCS contact params to API contact structure
- `nasidomain_buildNameservers()` — Extracts ns1–ns5 from WHMCS params
- SSL verification enforced on all outbound API requests
- Optional debug logging to WHMCS Activity Log
- Comprehensive README with installation, configuration, and troubleshooting guide
- Full wiki documentation (Installation, Configuration, API Reference, Troubleshooting)

---

## Upcoming / Planned

### [1.1.0] — Planned

- [ ] EPP code retrieval via dedicated API endpoint (pending API Bridge support)
- [ ] Registrar lock/unlock support when added to API Bridge
- [ ] Contact update propagation through API
- [ ] Batch availability check optimization (single API call for multiple TLDs)
- [ ] Retry logic with exponential backoff on API timeout
- [ ] Webhook receiver to auto-sync domain events into WHMCS

### [1.2.0] — Planned

- [ ] Admin dashboard widget showing API health status
- [ ] Registrar-level rate limit visibility in WHMCS admin
- [ ] Support for domain premium pricing responses
