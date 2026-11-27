<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 1.0 · November 2026 · nulltack.com

# INSTALLATION.md
**NullTack File Inclusion Lab — Windows + XAMPP**

> [!WARNING]
> This platform is **intentionally vulnerable**. Install it only on an isolated
> machine or a disposable VM, never on a public or production server.

---

## 0. Requirements

- Windows 10 or 11
- **XAMPP** with PHP **8.1, 8.2 or 8.3** (Apache bundled)
- PHP extensions: `pdo_sqlite`, `mbstring` (both ship enabled in XAMPP)
- No internet connection needed after you have the files

---

## 1. Install XAMPP

1. Download XAMPP from the official Apache Friends site and run the installer.
2. Install at least **Apache** and **PHP**. MySQL is not required.
3. Open the **XAMPP Control Panel**.

## 2. Place the project

Copy the project to a **short path without spaces**, for example:

```
C:\nulltack\file-inclusion-lab\
```

> The authoring folder may contain spaces and symbols; Apache tolerates them in
> quoted directives, but a short clean path avoids configuration headaches.

## 3. Confirm PHP extensions

Open `C:\xampp\php\php.ini` and make sure these are **not** commented out:

```ini
extension=pdo_sqlite
extension=mbstring
```

Recommended hardening (the app warns if these are wrong):

```ini
allow_url_include = Off      ; required for the shell's safety
display_errors    = Off
expose_php        = Off
```

## 4. Create the database

Open a terminal in the project root and run:

```bash
C:\xampp\php\php.exe bin\install.php
```

You should see the schema applied and a default `student` profile created. Then
check your setup:

```bash
C:\xampp\php\php.exe bin\doctor.php
```

All rows should read `[OK]`.

## 5. Point Apache at `public/`

**Option A — dedicated VirtualHost (recommended).** Only `public/` is exposed,
and only to localhost.

Edit `C:\xampp\apache\conf\extra\httpd-vhosts.conf` and add:

```apache
Listen 127.0.0.1:8088
<VirtualHost 127.0.0.1:8088>
    DocumentRoot "C:/nulltack/file-inclusion-lab/public"
    <Directory "C:/nulltack/file-inclusion-lab/public">
        Options -Indexes -FollowSymLinks
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

Make sure `httpd.conf` includes the vhosts file (it does by default):
`Include conf/extra/httpd-vhosts.conf`. Restart Apache from the control panel,
then open:

```
http://127.0.0.1:8088/
```

**Option B — inside `htdocs` (fallback).** Copy the project to
`C:\xampp\htdocs\nulltack-fi-lab\`. The root `.htaccess` (`Require all denied`)
and `public/.htaccess` keep everything but `public/` unreachable. Open:

```
http://127.0.0.1/nulltack-fi-lab/public/
```

## 6. Verify it runs

- The dashboard loads with eight modules.
- Open Lab 01, type `../secret/flag01.txt` in the live console, press **Send** —
  you should see the flag.
- Submit that flag in the Challenge box — it should mark the lab complete.

## 7. Run the tests (optional)

```bash
C:\xampp\php\php.exe tests\offline.php
rem with Apache running on :8088
set NT_BASE=http://127.0.0.1:8088
C:\xampp\php\php.exe tests\dynamic.php
```

---

## Troubleshooting

| Symptom | Fix |
|---|---|
| `could not find driver` | Enable `extension=pdo_sqlite` in `php.ini`, restart Apache. |
| Blank page / 500 | Run `php bin\doctor.php`; check `storage\logs\app.log`. Ensure `storage\` is writable. |
| 403 on every page | You are not on localhost. The app only serves `127.0.0.1`. |
| CSS missing / unstyled | You opened the project root instead of `public/`. Use the vhost URL or `.../public/`. |
| "Directive 'allow_url_include' is deprecated" at startup | Harmless notice; it means the directive is present. Leave it `Off`. |
| Apache won't start on :8088 | Another service holds the port. Change `Listen` and the vhost to a free port. |
| Flags don't persist / reset each visit | `storage\database\` not writable, or `lab.sqlite` missing — re-run `bin\install.php`. |

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
