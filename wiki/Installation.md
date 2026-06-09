# Installation Guide

This page covers everything needed to install and activate the NasiDomain Registrar module on your WHMCS instance.

---

## Prerequisites

Before you begin, ensure:

1. The **NasiDomain API Bridge** addon is installed and activated on the target WHMCS.
2. You have created an API key in the Bridge with the required permissions.
3. You have FTP/SFTP or cPanel File Manager access to your WHMCS installation.
4. Your WHMCS version is **7.x or 8.x** and PHP is **7.4+**.

---

## Step 1 — Upload Files

Upload the `nasidomain/` folder to:

```
/home/youraccount/public_html/modules/registrars/
```

The resulting structure should be:

```
modules/
└── registrars/
    └── nasidomain/
        └── nasidomain.php
```

> **Important:** The folder name must be exactly `nasidomain` (lowercase, no hyphens). WHMCS uses the folder name to identify the module.

---

## Step 2 — Set File Permissions

Ensure the file is readable by the web server:

```bash
chmod 644 modules/registrars/nasidomain/nasidomain.php
```

---

## Step 3 — Activate in WHMCS Admin

1. Log into **WHMCS Admin Panel**
2. Navigate to **Setup → Products/Services → Domain Registrars**
3. Locate **NasiDomain Registrar** in the list
4. Click the **Activate** button

If the module does not appear, check that the folder name is correct and the file has no PHP syntax errors.

---

## Step 4 — Configure

After activation, click **Configure** and fill in the required fields. See [Configuration](Configuration.md) for details.

---

## Step 5 — Test

1. Enable **Debug Logging** in the registrar settings temporarily.
2. Try a domain availability search for a TLD you have set up.
3. Check **Utilities → Activity Log** for `[NasiDomain]` entries.
4. If successful, disable Debug Logging.

---

## Uninstalling

1. Go to **Setup → Domain Registrars** and click **Deactivate**
2. Remove the `modules/registrars/nasidomain/` folder from your server
3. Reassign any TLDs that were using NasiDomain to a different registrar

---

[← Back to Home](Home.md)
