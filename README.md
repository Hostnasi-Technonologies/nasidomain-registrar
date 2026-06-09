# NasiDomain Registrar Module for WHMCS

**Version 1.0.0 | Hostnasi Technologies | hostnasi.com**

A WHMCS domain registrar module that connects to the **NasiDomain API Bridge**, enabling your WHMCS installation to register, renew, transfer, and manage domains through the NasiDomain REST API.

---

## 📋 Table of Contents

- [Overview](#-overview)
- [Requirements](#-requirements)
- [Installation](#-installation)
- [Configuration](#-configuration)
- [Supported Operations](#-supported-operations)
- [How It Works](#-how-it-works)
- [TLD Setup](#-tld-setup)
- [Troubleshooting](#-troubleshooting)
- [FAQ](#-faq)
- [File Structure](#-file-structure)
- [Changelog](CHANGELOG.md)

---

## 🌐 Overview

The NasiDomain Registrar module acts as a bridge between WHMCS and the NasiDomain API Bridge addon. Instead of connecting directly to a registry, WHMCS calls the NasiDomain API which proxies requests to the underlying WHMCS registrar configuration.

```
Your WHMCS (Client-facing)
    └── NasiDomain Registrar Module
            └── NasiDomain API Bridge (addon)
                    └── WHMCS Registrar (e.g. Internetbs, ResellerClub, etc.)
                            └── Domain Registry
```

This setup allows you to:
- Resell domain API access to third parties
- Run a multi-tenant domain reseller platform
- Expose your domain inventory via REST API to custom storefronts

---

## 🛠 Requirements

| Requirement | Minimum Version |
|---|---|
| WHMCS | 7.x or 8.x |
| PHP | 7.4+ |
| cURL | Enabled |
| NasiDomain API Bridge | 1.0.0+ |
| SSL | Recommended (API calls over HTTPS) |

The **NasiDomain API Bridge** addon must be installed and activated on the destination WHMCS instance before using this module.

---

## 📦 Installation

### Step 1 — Upload the module

Copy the `nasidomain/` folder to your WHMCS registrars directory:

```
/home/your-whmcs/public_html/modules/registrars/nasidomain/
```

Your final path should look like:

```
modules/
└── registrars/
    └── nasidomain/
        └── nasidomain.php
```

### Step 2 — Activate in WHMCS

1. Log into **WHMCS Admin Panel**
2. Go to **Setup → Domain Registrars**
3. Find **NasiDomain Registrar** and click **Activate**

### Step 3 — Configure credentials

Click **Configure** next to the NasiDomain Registrar and fill in:

| Field | Value |
|---|---|
| API Base URL | `https://yourdomain.com/modules/addons/nasidomain_api/api.php` |
| API Key | Your `ndk_xxxxxxxx` key from the API Bridge |
| API Secret | The secret shown once at key creation |
| Request Timeout | `30` (seconds) |
| Debug Logging | Enable only during testing |

---

## ⚙️ Configuration

### Getting your API Key & Secret

1. On the WHMCS instance running the NasiDomain API Bridge, go to:
   **Addons → NasiDomain API Bridge → API Keys**
2. Click **Create New API Key**
3. Set permissions: at minimum `check`, `register`, `renew`, `transfer`, `nameservers`, `info`
4. Save and **immediately copy the secret** — it's only shown once

### Recommended permissions per use case

| Use Case | Required Permissions |
|---|---|
| Domain availability check only | `check` |
| Full domain management | `check`, `register`, `renew`, `transfer`, `nameservers`, `info`, `delete` |
| Read-only sync | `info` |

---

## ✅ Supported Operations

| WHMCS Operation | Status | Notes |
|---|---|---|
| Check Availability | ✅ Supported | Single and batch TLD checking |
| Register Domain | ✅ Supported | Full contact + nameserver support |
| Renew Domain | ✅ Supported | |
| Transfer Domain | ✅ Supported | Requires EPP code |
| Get Nameservers | ✅ Supported | |
| Update Nameservers | ✅ Supported | Up to 5 nameservers |
| Get Domain Info | ✅ Supported | Expiry, status, nameservers |
| Domain Sync | ✅ Supported | Syncs expiry and status |
| Transfer Sync | ✅ Supported | Detects completed transfers |
| Request Delete | ✅ Supported | |
| Get Contact Details | ✅ Supported | Returns WHOIS contact data |
| Save Contact Details | ❌ Not supported | Managed at WHMCS level |
| Get EPP Code | ❌ Not supported | Request from admin manually |
| Registrar Lock | ❌ Not supported | Returns `unlocked` by default |

---

## 🔄 How It Works

### Domain Registration Flow

```
WHMCS places order
    → nasidomain_RegisterDomain() called
        → POST https://api-bridge/api.php?action=register
            → API Bridge validates key + permissions
                → WHMCS internal API: OrderDomain
                    → Underlying registrar registers domain
```

### Domain Sync Flow

WHMCS periodically calls `nasidomain_Sync()` to check expiry and status:
```
WHMCS Cron
    → nasidomain_Sync()
        → GET https://api-bridge/api.php?action=info&domain=example.co.tz
            → Returns expiry_date, status
                → WHMCS updates domain record
```

---

## 🌍 TLD Setup

To sell domains through this registrar:

1. Go to **Setup → Products/Services → Domain Pricing**
2. Add your TLDs (e.g. `.co.tz`, `.com`, `.net`)
3. Set the registrar to **NasiDomain Registrar** for each TLD
4. Set register/renew/transfer pricing

---

## 🐛 Troubleshooting

### "WHMCS init not found" error on API Bridge
The API Bridge cannot find its WHMCS bootstrap. Check the `WHMCS_ROOT` path in `api.php`.

### "API Function Not Found" on registration
The `OrderDomain` internal API command is not available in the target WHMCS version. Contact Hostnasi support.

### "AUTH_FAILED" response
- Double-check your API Key and Secret in registrar settings
- Ensure the key status is **Active** in the API Bridge
- Key secrets are case-sensitive and cannot be recovered — regenerate if lost

### "PERMISSION_DENIED" response
The API key doesn't have permission for that endpoint. Edit the key in the API Bridge and add the missing permission.

### "RATE_LIMITED" response
Your key's rate limit is too low. Edit the API key and increase the requests/minute limit.

### cURL SSL errors
If your API Bridge is behind a self-signed certificate during development, temporarily disable SSL verification. **Never disable SSL in production.**

### Enable debug logging
Set **Debug Logging** to `Yes` in the registrar configuration. All requests and responses will appear in **WHMCS Admin → Utilities → Activity Log**.

---

## ❓ FAQ

**Q: Can I use this module with multiple API Bridge instances?**
You can only configure one API Bridge URL per WHMCS installation. For multi-instance setups, create separate WHMCS installations each pointing to a different API Bridge.

**Q: Is the API Secret stored securely?**
WHMCS stores registrar secrets in its encrypted `tblregistrars` table. The secret never appears in logs unless Debug Logging is enabled.

**Q: What happens if the API Bridge is down?**
Domain operations will fail with a cURL timeout error. WHMCS will log the failure and the order will remain pending.

**Q: Can I check multiple TLDs at once?**
Yes — WHMCS 7+ passes `tldsToSearch` to `CheckAvailability`, and the module iterates over each TLD sending one API call per TLD.

---

## 📁 File Structure

```
nasidomain-registrar/
├── modules/
│   └── registrars/
│       └── nasidomain/
│           └── nasidomain.php     # Main registrar module
├── README.md                      # This file
├── CHANGELOG.md                   # Version history
└── wiki/
    ├── Home.md
    ├── Installation.md
    ├── Configuration.md
    ├── API-Reference.md
    └── Troubleshooting.md
```

---

## 📄 License

This module is proprietary software developed by Hostnasi Technologies.  
Redistribution without written permission is not permitted.

---

*Built by Hostnasi Technologies — hostnasi.com*
