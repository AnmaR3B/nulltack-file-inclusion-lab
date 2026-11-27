<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 0.2 · November 2026 · nulltack.com

# REFERENCE_ANALYSIS.md
**NullTack File Inclusion Lab — Phase 1 deliverable**

---

## 0. Sources analysed

| ID | Source | Pages | Content | Use |
|---|---|---|---|---|
| **S1** | `File_Include_1.pdf` (File Inclusion theory notes, TryHackMe-derived) | 14 | Concepts, LFI/RFI, `php://filter`, `data://`, base-directory breakout, encoding/obfuscation, session files, log poisoning, wrapper RCE chain | **Primary** curriculum source |
| **S2** | `Directory_Traversal_Complete_Guide_Theory_Video_Slides.pdf` (author: Rana Khalil) | 14 | Traversal definition, spot-the-vulnerability, black-box and white-box testing, exploitation variants | Secondary source (Lab 01, 05, 06) |
| **S3** | Screenshot: the reference "File Inclusion Lab" index | 1 | Landing page with **Lab #1–#6 + Playground** list and an LFI banner | **Structure only.** It is not used as a visual reference. |
| **S4** | Master development prompt | — | Requirements | — |

**Copyright position.** S1 and S2 are third-party works (TryHackMe and Rana Khalil). The lab will **not reproduce their text, diagrams, code samples or images**. Every explanation, code sample, flag and graphic is written new under the NullTack brand. Sources are cited in `LAB_GUIDE.md` → *Further reading*. S3 shows how the reference room is organised. The NullTack interface is designed **only** from the NullTack brand standard (navy `#0D1B3E`, orange `#FF8C00`, Segoe UI, NullTack logo) and does not copy the reference look.

**Coverage gap.** S2 stops at exploitation, and S1 has no remediation section. **No source covers defence.** Lab 08 content will come from OWASP guidance (the WSTG and the Path Traversal and Input Validation cheat sheets) and the PHP manual. Each item is checked in Appendix A.

---

## 1. Verification method

Every version-sensitive claim was **executed** on PHP 8.3.6 CLI on 2026-11-25. The evidence is in Appendix A. Items marked `WIN-UNVERIFIED` will be confirmed on XAMPP in Phase 7.

---

## 2. Concepts extracted from the sources

| Concept | Source | Module |
|---|---|---|
| URL parameters as file selectors (`get.php?file=userCV.pdf`) | S1 p1 | 01 |
| Root cause: unvalidated, user-controlled input reaching file functions | S1 p2 | 01, 08 |
| Risk: data/code/credential leak → RCE when combined with a file-write primitive | S1 p2, p5 | 01, 04 |
| Server-side file handling and the include/read distinction | S1 p3 | 01, 02 |
| Traversal strings, relative vs absolute paths | S1 p4, S2 p13 | 01, 05 |
| Directory traversal as a read primitive (an images endpoint) | S2 p3–6 | 01, 05 |
| Spot the vulnerability: cookie-controlled `include` | S2 p7–8 | 01, 08 |
| RFI definition (`page=http://…`) | S1 p4–5 | 03 |
| `php://filter` + base64 source disclosure, filter categories | S1 p5–7 | 02 |
| `data://` inline-data wrapper | S1 p7–8 | 03 |
| Base-directory breakout (`/var/www/html/..//..//`) | S1 p8, S2 p14 | 05 |
| Encoding: URL, double URL, `....//` | S1 p9, S2 p14 | 05 |
| PHP session file inclusion → RCE | S1 p10–11 | **04** (added) |
| Log poisoning via a raw request / User-Agent | S1 p11–12 | 04 |
| `php://filter` + `data://` chain for code execution | S1 p13–14 | 03 |
| Null byte to bypass an extension | S2 p14 | 06 |
| Black-box vs white-box discovery methodology | S2 p9–12 | 01, 07 |
| Windows payloads (`\..\WINDOWS\win.ini`) | S2 p11, 13 | 05 |

---

## 3. Technical corrections

**Bold rows** are errors in the supplied PDFs. Other rows are common outdated claims that the lab must address. All "Evidence" references point to Appendix A.

| # | Source claim | Correct behaviour (PHP 8.x) | Evidence | Lab treatment |
|---|---|---|---|---|
| **C1** | **S2 p14: `../../../etc/passwd%00.png` bypasses the extension check** | Fixed in **PHP 5.3.4 (Dec 2010)**. With a NUL in the path, `include` fails and file functions throw `ValueError`. | A.1, A.2 | Lab 06: history only, presented on a timeline |
| **C2** | **S1 p7–8: `data:text/plain,<?php phpinfo();?>` causes code execution** | This works only with **`allow_url_include=On`**, which has been Off by default since PHP 5.2 and is **deprecated since 7.4**. S1 does not mention this condition. | A.3, A.4 | Lab 03: presented as a misconfiguration exercise |
| **C3** | **S1 p13: "`php://filter` … allows attackers to execute arbitrary code"** | The filter only decodes the data. Execution comes from `include` + **`data://`**, so the same `allow_url_include=On` condition applies. With defaults the chain fails. | A.10 | Lab 03: students identify the setting that makes the chain work |
| **C4** | **S1 p9: `?file=%2e%2e%2fconfig.php` bypasses `str_replace('../','',…)` because "the server decodes this input"** | **False for `$_GET`.** PHP decodes the query string **before** the script runs, so the filter sees `../` and strips it. A single encoding only beats filters that run *before* decoding, such as a WAF or a rule on the raw `REQUEST_URI`. | A.11 | Lab 05: a "which layer decodes?" exercise. This is a key teaching point. |
| C5 | S1 p9: double encoding works "if the application decodes inputs twice" | Correct, and the order matters: the app must call `urldecode()` **after** the filter. | A.12 | Lab 05, filter level 3 |
| **C6** | **S1 p7: mcrypt filters "now deprecated"** | **Removed**. The mcrypt extension left core in **PHP 7.2** and its filters do not exist. | A.13 | Corrected in the Lab 02 filter table |
| **C7** | **S1 p7: `string.strip_tags` listed as an available filter, with sample output** | **Removed in PHP 8.0** (deprecated in 7.3). It is absent from `stream_get_filters()`. Of the string filters, only `string.rot13`, `string.toupper` and `string.tolower` remain. | A.13 | Lab 02 filter table updated |
| **C8** | **S2 p7: `if ( is_set( $_COOKIE['TEMPLATE'] ) )`** | `is_set()` does not exist, and the code would stop with a fatal error. The correct function is `isset()`. The slide also uses typographic quotes (`’`), which break PHP parsing. | A.14 | Lab 01: own corrected example |
| C9 | S1 p8: `containsStr($page,'/var/www/html')` treated as a base-directory check | The breakout analysis (`..//`) is correct. A second flaw is that `strpos` checks **contains**, not **starts with**, so the base path can sit anywhere in the input. | A.15 | Lab 05: students find **both** flaws |
| **C10** | **S1 p13: payload base64 `…ID8+Pg==`** | It decodes to `…'Shell done !'; ?>>`, a stray `>` that is printed as text. This is harmless but sloppy. | A.10 | Not reproduced |
| C11 | S1 p12: include `/var/log/apache2/access.log` | On stock Ubuntu, `access.log` is `root:adm 0640`, so `www-data` **cannot read it**. The attack needs a misconfigured log permission. On XAMPP/Windows the path is `C:\xampp\apache\logs\access.log`, and whether it can be read depends on the service account (`WIN-UNVERIFIED`). Apache also escapes `"` and non-printable bytes in logs, which is why payloads avoid double quotes. | Platform docs | Lab 04: students list the preconditions. Logs are simulated only. |
| C12 | S1 p10–11: session file include `/var/lib/php/sessions/sess_<id>` | **Still works on PHP 8** when session data is attacker-controlled and the LFI can reach the save path. The XAMPP default path is `C:\xampp\tmp\sess_<id>`. The S1 sample code also has an **XSS** (`echo $_GET["page"]` without encoding). | A.16 | Lab 04: session variant, simulated |
| C13 | Trailing `/.` and path-truncation extension bypass | Does not work on modern PHP. | A.17 | Lab 06: history only |
| C14 | RFI with `page=http://attacker/…` (S1 p4) | Needs both `allow_url_fopen=On` (the default) and `allow_url_include=On` (not the default). | A.3 | Lab 03: configuration matrix |
| C15 | `/etc/passwd` used as the universal target (S1, S2) | Does not exist on Windows/XAMPP. The S2 Windows variants (`\..\WINDOWS\win.ini`) are real but **must not** be read on the student's own PC. | Platform | Simulated filesystem with fake Linux and Windows trees |
| C16 | `php://filter` needs no special configuration | Correct, and it is the most relevant modern technique. `include` of a filtered resource prints the text and does not execute it. | A.5, A.6 | Lab 02 core |

### Windows behaviour the sources omit
Both sources are Linux-centric. On a Windows target:
- `\` and `/` are both path separators, so a filter for `../` misses `..\`.
- Matching is case-insensitive, so `.PHP` and `.php` are the same file.
- Trailing dots and spaces are stripped (`x.php.` → `x.php`). `WIN-UNVERIFIED`
- Drive-letter and UNC paths (`C:\`, `\\host\share`) count as absolute paths.

---

## 4. Curriculum mapping

The reference index (S3) groups exercises as **Lab #1–#6 + Playground**. NullTack keeps that progression but extends it to 8 modules plus an assessment, and puts theory before every lab.

| NullTack module | Covers sources | Reference-room equivalent | Simulated exercise | Answer |
|---|---|---|---|---|
| **01 Intro to LFI** | S1 p1–4, S2 p3–12 | Lab #1 | A `?page=` viewer on a simulated web root, then a cookie-controlled template include (corrected C8). Black-box vs white-box: find the sink in code. | Flag + vulnerable line number |
| **02 Stream wrappers** | S1 p5–7 | Playground | Disclose `config.php` through simulated `php://filter` (base64, rot13, toupper), decode it, extract a fake DB password. Uses the corrected filter table (C6, C7). | Extracted value |
| **03 RFI and wrapper chains** | S1 p4–5, 7–8, 13–14 | Playground | Toggle `allow_url_fopen` and `allow_url_include` in a simulator and predict the outcome for `http://`, `data://`, and `php://filter`+`data://`. Harden a `php.ini`. | Config matrix + hardening |
| **04 Log and session poisoning** | S1 p10–13 | — | Two parts: (a) a request with a marker in the User-Agent is written to a simulated access log, and the viewer highlights where execution *would* occur; (b) the same for a simulated `sess_<id>` file. Students list the preconditions (C11). Nothing executes. | Vector + preconditions |
| **05 Traversal and filters** | S1 p8–9, S2 p13–14 | Labs #2, #4, #5, #6 | Five filter levels: none → `str_replace` → `../..` + `containsStr` base check → double decode after filter → `realpath` prefix check (the secure one). Linux and Windows modes. Includes a "which layer decodes" exercise (C4). | Payload checked by the simulator |
| **06 Extensions and null bytes** | S2 p14 | Lab #3 | A timeline of NUL bytes and path truncation (C1, C13), then modern flaws in an extension validator: case, trailing dot, double extension. | MCQ + flawed line |
| **07 Playground** | All | Playground | Free input with selectable vulnerability profiles, experiment history, reset. | — |
| **08 Defence** | OWASP, PHP manual (gap) | — | Vulnerable and fixed code side by side: allowlist map, `realpath` + prefix + `false` check, `open_basedir`, `allow_url_include=Off`, least-privilege log permissions, session hardening. | Multi-select + line selection |
| **Final assessment** | All | — | About 30 questions | Score |

---

## 5. Design implication for Phase 2
All exercises run in a **simulation engine** with a virtual filesystem and a configurable vulnerable resolver. It models PHP's decoding order, path normalisation, wrapper prefixes and `ini` flags. Student input never reaches a real `include`, a stream wrapper or the disk. Golden tests compare the simulator against Appendix A on real PHP.

---

## Appendix A — Verification evidence (PHP 8.3.6 CLI, 2026-11-25)
```
A.1  @include "note.txt\0.php"                      → bool(false)            (note.txt exists)
A.2  file_get_contents("note.txt\0.php")            → ValueError: ... must not contain any null bytes
A.3  allow_url_include default                      → Off; include 'data://...' → Failed opening
A.4  php -d allow_url_include=1                     → PHP Deprecated: Directive 'allow_url_include' is deprecated
A.5  file_get_contents('php://filter/convert.base64-encode/resource=target.php') → PD9waHAgZWNobyAiU0VDUkVUX1NSQyI7Cg==
A.6  include 'php://filter/read=string.rot13/resource=target.php'               → <?cuc rpub "FRPERG_FEP";  (not executed)
A.7  str_replace('../','', '....//....//etc/passwd') → ../../etc/passwd
A.8  basename('../../x/../secret.php')               → secret.php
A.9  realpath('missing.txt')                         → bool(false)
A.10 include 'php://filter/convert.base64-decode/resource=data://plain/text,<b64>'
       allow_url_include=Off → bool(false), Failed opening
       allow_url_include=On  → executes ("RCE")
     base64 from S1 p13 decodes to: <?php system($_GET['cmd']);echo 'Shell done !'; ?>>
A.11 parse_str("file=%2e%2e%2fconfig.php"); str_replace('../','',$file)  → "config.php"  (traversal stripped)
A.12 parse_str("file=%252e%252e%252fconfig.php"); filter → "%2e%2e%2fconfig.php"; urldecode → "../config.php"
A.13 extension_loaded('mcrypt') → false; stream_get_filters() → zlib.*, string.rot13, string.toupper,
     string.tolower, convert.*, consumed, dechunk, convert.iconv.*   (no string.strip_tags, no mcrypt.*)
A.14 function_exists('is_set') → false
A.15 strpos("/var/www/html/..//..//..//etc/passwd","../..") → false (filter passes)
     realpath("/tmp/..//..//etc/passwd") → /etc/passwd
     strpos("../../etc/passwd#/var/www/html","/var/www/html") !== false → true (not a prefix check)
A.16 $_SESSION["page"]="<?php echo 7*7; ?>" → sess file: page|s:18:"<?php echo 7*7; ?>";  include → page|s:18:"49";
A.17 file_get_contents("/etc/passwd/.") → false;  include "/etc/hostname/." → false
```
Pending on Windows/XAMPP (Phase 7): `..\` traversal, case-insensitive extensions, trailing-dot normalisation, readability of `C:\xampp\apache\logs\access.log` and `C:\xampp\tmp\sess_*`.

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
