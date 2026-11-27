<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 0.7 · November 2026 · nulltack.com

# TESTING.md
**NullTack File Inclusion Lab — Phase 7 deliverable**

Every result in this report was produced by **running** the suites. Nothing is
marked passed that was not executed. Rows that require Windows/XAMPP are listed
as **PENDING** with the exact step to run them there.

---

## 1. How to run the tests

The suites are **dependency-free** — plain PHP, no Composer, works offline.

```bash
# 1) Offline suite: unit + static security + content integrity
php tests/offline.php

# 2) Dynamic suite: start the app, then run the HTTP checks
php -S 127.0.0.1:8099 -t public        # (or start XAMPP Apache)
NT_BASE=http://127.0.0.1:8099 php tests/dynamic.php
```

Each script prints `PASS`/`FAIL` per check and exits non-zero if anything fails,
so it drops straight into CI. PHPUnit remains an optional dev dependency in
`composer.json` for teams that prefer it; the bundled runner is the supported
path and needs nothing installed.

---

## 2. Environment of record

| Item | Value |
|---|---|
| Date | 2026-11-25 |
| PHP | 8.3.6 (CLI) |
| Server under test | PHP built-in server (`php -S`) |
| OS of record | Linux |
| Pending environment | Windows 10/11 + XAMPP (Apache + PHP 8.1–8.2), see §6 |

---

## 3. Results — offline suite (`tests/offline.php`)

**58 passed, 0 failed.**

| Group | IDs | What it proves | Result |
|---|---|---|---|
| SafePath | U-SP1…6 | The platform's own file access resolves real paths, rejects traversal, rejects missing files, and only accepts module ids `01`–`08`. | 6/6 PASS |
| Output encoding | U-H1 | `e()` escapes `<`, `>`, `"`. | PASS |
| Markdown renderer | U-MD1…5 | Escapes raw HTML first, renders bold/code/callouts, and drops `javascript:` links. | 5/5 PASS |
| Answer set-equality | U-AV1…3 | Multi-select grading is order-insensitive and rejects supersets and empties. | 3/3 PASS |
| Static — sinks | S-SINK1/2 | No `eval`/`exec`/`system`/`shell_exec`/`passthru`/`proc_open`/`popen`/`assert`/`create_function` anywhere in `app/`; no `include`/`require` on a line with a superglobal. | 2/2 PASS |
| Static — SQL | S-SQL1 | No variable concatenated into a SQL string (prepared statements only). | PASS |
| Content | C-01…08 (A/B/T/H/S) | Every module parses, has metadata, every scored task has a checkable answer and exactly 3 hints, and theory exists. | 39/39 PASS |
| Assessment bank | C-AB1/2 | ≥ 30 questions; every question's answer is a real option and has an explanation. | 2/2 PASS |

The static sink scan deliberately excludes `public/vuln/` — those files are the
intentionally vulnerable targets and are *expected* to contain `include($_GET…)`.
The scan guards the **shell**, which must stay clean.

---

## 4. Results — dynamic suite (`tests/dynamic.php`)

**21 passed, 0 failed.**

### 4.1 The shell resists the attacks it teaches
| ID | Test | Expected | Actual | Result |
|---|---|---|---|---|
| D-H1…3 | Security headers on `/` | CSP, `X-Frame-Options: DENY`, `nosniff` present | present | PASS |
| D-TR ×4 | Traversal on shell routes (`/labs/../config/app.php`, `/labs/99`, `/labs/%2e%2e`, `/labs/01/../../etc/passwd`) | 404/400 | 404 | PASS |
| D-CSRF1 | POST without CSRF token | 403 | 403 | PASS |
| D-CSRF2 | POST with wrong CSRF token | 403 | 403 | PASS |
| D-XSS1 | `<script>` submitted as an answer | never reflected unescaped | not reflected | PASS |
| D-SQLI1 | `' OR '1'='1` submitted as an answer | handled as a wrong answer, no error | `correct:false`, 200 | PASS |

### 4.2 The labs are genuinely solvable (exploits must work)
| ID | Lab | Exploit used | Flag reached | Result |
|---|---|---|---|---|
| D-SOL-L1 | 01 LFI | `?page=../secret/flag01.txt` | `NT{lfi_reads_any_file_you_name}` | PASS |
| D-SOL-L2 | 02 wrappers | `php://filter/convert.base64-encode/resource=config` → decode | `NT{source_leak_is_not_execution}` | PASS |
| D-SOL-L3 | 03 RFI | `?theme=remote/evil.txt` (payload executes) | `NT{remote_include_needs_the_switch}` | PASS |
| D-SOL-L4 | 04 log poisoning | poison User-Agent → include the log (real RCE) | `NT{logs_you_control_become_code}` | PASS |
| D-SOL-L5a | 05 filters L1 | `....//secret/flag05.txt` | `NT{filters_are_not_allowlists}` | PASS |
| D-SOL-L5b | 05 filters L3 | `%2e%2e%2f…` (double-decode) | `NT{filters_are_not_allowlists}` | PASS |
| D-SOL-L6 | 06 extensions | `../secret/flag06.txt` (allowlist bypass) | `NT{null_byte_died_in_php_5_3_4}` | PASS |
| D-SOL-L7 | 07 playground | `../lab01/secret/flag01.txt` | `NT{lfi_reads_any_file_you_name}` | PASS |

### 4.3 The secure controls actually block
| ID | Test | Expected | Actual | Result |
|---|---|---|---|---|
| D-SEC-L5 | Lab 05 level 4 (`realpath` + prefix) vs `../secret/flag05.txt` | blocked, no flag | "Rejected", no flag | PASS |
| D-SEC-L6 | Lab 06 null-byte path on PHP 8 | rejected | "null byte … rejected" | PASS |

---

## 5. Functional checks (run manually during build, all green)
| Area | Check | Result |
|---|---|---|
| Install | `bin/install.php` creates storage, applies schema, seeds default profile | PASS |
| Doctor | `bin/doctor.php` reports PHP 8.3, `pdo_sqlite`, `allow_url_include=Off` | PASS |
| Scoring | wrong flag rejected; correct flag → completed; score recorded in DB | PASS |
| Hints | revealed in order; `−10/−20/−30%` penalty applied (1 hint → 90/100) | PASS |
| Lab 08 | correct multi-select reveals the flag; wrong rejected | PASS |
| Assessment | 30 questions graded; all-correct run scored 30/30 with per-module breakdown | PASS |
| Reset | per-lab reset clears only that lab's rows for the current profile | PASS |
| Schema | loads idempotently; CHECK/FK constraints reject bad rows; cascade delete works | PASS |

---

## 6. PENDING — requires Windows + XAMPP (Phase 7 exit, to run on your machine)

These cannot be executed in the Linux CI environment. Run them once on the
target and tick them off.

| ID | Test | How to run | Why it matters |
|---|---|---|---|
| W-1 | App boots under Apache + `DocumentRoot = public/` | Start XAMPP, open `http://127.0.0.1:8088/` | Confirms the vhost/rewrite setup |
| W-2 | Direct HTTP to `/app`, `/config`, `/modules`, `/storage`, `/database`, `/vendor` is denied | request each over Apache | `.htaccess`/vhost confinement (SR-02); the `php -S` run can't test Apache rules |
| W-3 | `public/assets/` does not execute PHP | place a probe `.php` under assets, request it | asset `.htaccess` (`engine off`) |
| W-4 | `LocalhostOnly` blocks a LAN client | request from another host on the LAN → 403 | SR-04 / T7 |
| W-5 | Windows path semantics in Lab 05/06 | `..\secret\flag05.txt`, `FLAG06.TXT` (case), `flag06.txt.` (trailing dot) | the `WIN-UNVERIFIED` items from REFERENCE_ANALYSIS |
| W-6 | PHP 8.1 and 8.2 compatibility | run both suites under each | NFR-01 version matrix (8.3 done here) |
| W-7 | `allow_url_include=On` enables real RFI in Lab 03 (optional) | set it in php.ini, `?theme=http://127.0.0.1:8088/vuln/_labfs/lab03/remote/evil.txt` | confirms the remote path, not just the local model |

`tests/dynamic.php` runs unchanged against XAMPP — just point `NT_BASE` at
`http://127.0.0.1:8088`.

---

## 7. Open findings
**None of severity High or above.** The static scan, traversal, XSS, CSRF and
SQLi checks on the shell are all clean, and every lab is both solvable and,
where a secure control exists, correctly blocked. The only outstanding work is
the Windows/XAMPP matrix in §6, which is environmental, not a code defect.

One accepted, documented item (not a defect): Lab 01, 04 and 07 can read real
host files and Lab 04 yields real code execution — that is the intended lesson.
It is contained by the localhost bind, the on-page warning, and the VM-only
guidance in the README. Run the lab only in a disposable environment.

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
