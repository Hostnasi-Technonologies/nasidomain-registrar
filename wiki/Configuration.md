# Configuration Guide

This page covers all configuration options for the NasiDomain Registrar module and how to set up TLDs.

---

## Registrar Settings

Navigate to **Setup → Domain Registrars → NasiDomain Registrar → Configure**.

| Field | Required | Description |
|---|---|---|
| **API Base URL** | Yes | Full URL to your NasiDomain API Bridge `api.php` endpoint |
| **API Key** | Yes | Your `ndk_xxxxxxxx` key from the API Bridge |
| **API Secret** | Yes | The secret shown once at key creation |
| **Request Timeout** | No | Seconds to wait for an API response (default: `30`) |
| **Debug Logging** | No | Logs all API calls to WHMCS Activity Log (disable in production) |

### API Base URL format

```
https://billing.yourdomain.com/modules/addons/nasidomain_api/api.php
```

> The URL must be HTTPS in production. HTTP is only acceptable on localhost development.

---

## Obtaining API Credentials

On the server running the **NasiDomain API Bridge**:

1. Go to **Addons → NasiDomain API Bridge → API Keys**
2. Click **Create New API Key**
3. Set permissions to include all operations this registrar needs:

| Permission | Required for |
|---|---|
| `check` | Domain availability search |
| `register` | Domain registration |
| `renew` | Domain renewal |
| `transfer` | Domain transfers |
| `nameservers` | Updating nameservers |
| `info` | Sync, domain info, nameserver retrieval |
| `delete` | Domain cancellation/deletion |

4. Copy the **API Key** and **API Secret** (secret is shown only once)
5. Paste them into the registrar settings

---

## TLD Setup

For each TLD you want to sell through NasiDomain:

1. Go to **Setup → Products/Services → Domain Pricing**
2. Search for the TLD (e.g. `co.tz`)
3. Set:
   - **Registrar**: NasiDomain Registrar
   - **Register price** (1 year, 2 years, etc.)
   - **Renew price**
   - **Transfer price**
4. Click **Save Changes**

---

## Rate Limits

If your API key has a rate limit set (e.g. 60 requests/minute), high-traffic WHMCS installations (many simultaneous domain checks) could hit it.

Recommendations:
- Set the API key rate limit to at least **300/minute** for production
- If using WHMCS domain search autocomplete, use a higher limit (600+)

---

## Security Recommendations

| Practice | Notes |
|---|---|
| Use HTTPS | Always use an HTTPS API URL |
| Restrict API Key IPs | Add your WHMCS server IP to the key's IP whitelist in the Bridge |
| Disable Debug Logging in production | Logs can expose API request details |
| Rotate secrets periodically | Revoke old keys and create new ones |

---

[← Back to Home](Home.md)
