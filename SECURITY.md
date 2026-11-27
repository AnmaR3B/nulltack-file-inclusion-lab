<!-- © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. -->
# Security Policy

## This project is intentionally vulnerable

The eight lab targets under `public/vuln/` contain **deliberate** file-inclusion
vulnerabilities. They are the teaching material. Please **do not** report those as
security issues — they are working as designed.

## What we do want to hear about

Report a real issue in the **platform shell** — the secure layer that renders
pages and stores progress (`app/`, `config/`, `public/index.php`). For example:

- A way for student input to the **shell** (not the `vuln/` targets) to read
  arbitrary files, run code, inject SQL, or run script in another user's browser.
- A way to corrupt another profile's progress, bypass CSRF, or reach a
  non-public directory over HTTP.

## How to report

Contact the maintainers via **nulltack.com**. Please include steps to reproduce
and the affected file. Do not open a public issue for a shell vulnerability until
it has been addressed.

## Safe use

Run this software only on an isolated local machine or a disposable VM. It binds
to `127.0.0.1` and refuses non-localhost clients, but you remain responsible for
keeping it off any network or system that matters.

— NullTack | nulltack.com
