<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 1.0 · November 2026 · nulltack.com

# RELEASE_CHECKLIST.md

Run through this before publishing to GitHub.

## Content & safety
- [ ] README opens with the **intentionally-vulnerable / VM-only** warning.
- [ ] LICENSE present (all-rights-reserved, view-only) and referenced.
- [ ] SECURITY.md explains that `vuln/` bugs are by design.
- [ ] No real secrets anywhere — all flags/credentials are clearly fictional
      `NT{...}` / `nulltack_lab_*`.
- [ ] Every source file has the NullTack header; every page has the footer.

## Repository hygiene
- [ ] `.gitignore` excludes `storage/*.sqlite`, `storage/sessions/*`,
      `storage/logs/*`, `vendor/`, `.env`, IDE folders.
- [ ] `public/vuln/_labfs/` is **not** committed (it self-seeds on first run;
      it contains planted flags). Confirm it is ignored or absent.
- [ ] No `storage/database/lab.sqlite`, session files, or logs committed.
- [ ] Secret scan clean: `git grep -nE "(password|secret|api[_-]?key|token)\s*=\s*['\"]" -- . ':!*flag*' ':!docs/*'`
      returns only the intentional lab fixtures.

## Verification
- [ ] `php bin/install.php` then `php bin/doctor.php` → all OK.
- [ ] `php tests/offline.php` → 0 failed.
- [ ] `NT_BASE=... php tests/dynamic.php` against a running server → 0 failed.
- [ ] Manual: solve Lab 01 and submit its flag; take the assessment once.

## XAMPP / Windows (from TESTING.md §6)
- [ ] App boots under Apache with `DocumentRoot = public/`.
- [ ] `/app`, `/config`, `/modules`, `/storage`, `/database` denied over HTTP.
- [ ] `public/assets/` does not execute PHP.
- [ ] Runs under PHP 8.1 and 8.2 as well as 8.3.

## GitHub
- [ ] Repository description + topics (`cybersecurity`, `php`, `training`,
      `lfi`, `security-education`).
- [ ] Screenshots render in the README (relative `docs/screenshots/` paths).
- [ ] Tag the release `v1.0.0`; paste the CHANGELOG entry into the release notes.
- [ ] Add the VM-only warning to the release notes too.

---
© 2026 NullTack. All rights reserved. nulltack.com
