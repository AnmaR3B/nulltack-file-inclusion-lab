<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 0.2 · November 2026 · nulltack.com

# REQUIREMENTS.md
**NullTack File Inclusion Lab — Phase 1 deliverable**
Status: **DRAFT (v0.2)**, awaiting approval · Revised against S1, S2 and S3 (see REFERENCE_ANALYSIS.md) · Date: 2026-11-25

IDs: `FR-` functional, `SR-` security, `NFR-` non-functional. Priority: **M** = must, **S** = should, **C** = could.

---

## 1. Initial technical assessment

| Area | Assessment |
|---|---|
| Feasibility | High. The stack (PHP 8 + SQLite + vanilla JS on XAMPP) is enough. No framework is needed. |
| Main risk | Building a "vulnerable lab" that is itself exploitable. **Mitigation:** a simulation engine that never touches real includes, wrappers, or the host filesystem with student input (REFERENCE_ANALYSIS §5). |
| Second risk | Teaching outdated techniques as current (null byte, RFI defaults). **Mitigation:** corrections C1–C12, plus golden tests against real PHP. |
| Third risk | Windows path semantics (`\`, case, trailing dots) differ from Linux-centric material. **Mitigation:** the simulator gets an OS mode (Linux/Windows), and XAMPP verification happens in Phase 7. |
| Dependency question | PHPUnit needs Composer. Options: (a) Composer dev-only dependency, which does not affect runtime; or (b) a small bundled test runner. **Recommendation: (a)**, because it is the industry standard and keeps the runtime dependency-free. |
| Scope estimate | About 8 modules + LMS + assessment + docs. Roughly 60–80 source files. The phases in the master prompt are appropriate. |

---

## 2. Functional requirements

### 2.1 Platform and navigation
| ID | Requirement | P |
|---|---|---|
| FR-01 | A left sidebar with the NullTack logo, course overview, 8 labs with completion indicators, progress %, Playground, and Final Assessment. | M |
| FR-02 | A main area with title, difficulty, estimated time, objectives, theory, instructions, interactive demo, tasks, hints, answer box, and feedback. | M |
| FR-03 | A right info panel (exercise info, status, hints used, related concepts) that collapses on narrow screens. | S |
| FR-04 | A responsive layout (≥1280 desktop, tablet, ≥375 mobile, read-only demos acceptable on mobile). | M |
| FR-05 | Theory is shown before the task, and the task unlocks after the theory is scrolled through or acknowledged. | S |

### 2.2 Modules (each one has the 10 sections required by prompt §6)
| ID | Requirement | P |
|---|---|---|
| FR-10 | Lab 01: a vulnerable page viewer over a simulated web root. The flag is in an unintended file. | M |
| FR-11 | Lab 02: simulated `php://filter` (base64, rot13) source disclosure of designated files, an in-page decoder, and a remediation question. | M |
| FR-12 | Lab 03: an RFI and wrapper-chain config simulator (`allow_url_fopen`/`allow_url_include` × `http://`, `data://`, `php://filter`+`data://`), a result-prediction task, and a `php.ini` hardening task. **No network requests.** | M |
| FR-13 | Lab 04: log **and session** poisoning. A simulated access log and a simulated `sess_<id>` file store the student's marker as inert text. The viewer shows where execution *would* occur. Students list the preconditions (log permissions, `allow_url_include` not needed, session save path). Nothing executes. | M |
| FR-14 | Lab 05: 5 filter levels (none, `str_replace`, `../..` + contains-check, double-decode-after-filter, secure `realpath` prefix). Linux/Windows path modes. A "which layer decodes?" exercise that shows single URL-encoding does **not** beat a filter on `$_GET`. | M |
| FR-15 | Lab 06: a NUL-byte history timeline (PHP 5.3.4), plus a modern extension-validator flaw exercise (case, trailing dot, double extension). | M |
| FR-16 | Lab 07: a playground with selectable vulnerability profiles, predefined resources, experiment history (last 50), and reset. | M |
| FR-17 | Lab 08: vulnerable and fixed code side by side, line-level weakness identification, and multi-select remediation scoring. | M |

### 2.3 Learning management
| ID | Requirement | P |
|---|---|---|
| FR-20 | Progress tracking: total, completed, incomplete, %, and per-exercise score. | M |
| FR-21 | 3-level progressive hints (conceptual → technical → directional). Each hint is revealed in turn and the reveal is recorded. | M |
| FR-22 | Score penalty per hint (default −10 / −20 / −30 % of the task score; configurable). | S |
| FR-23 | Answer validation from predefined rules: exact, case-insensitive, regex, set-match, or a simulator-resolved payload. Never by execution. | M |
| FR-24 | Per-exercise reset, plus full progress reset with confirmation. | M |
| FR-25 | Completed exercises can be reviewed, with the solution walkthrough unlocked after completion. | S |
| FR-26 | A final assessment of about 30 questions across all modules (MCQ, identification, scenarios), with a result summary and per-module breakdown. | M |
| FR-27 | Progress export (JSON) for an instructor. | C |

---

## 3. Security requirements (platform itself)

| ID | Requirement | Maps to prompt §7 | P |
|---|---|---|---|
| SR-01 | Student input is never passed to `include`/`require`, a stream wrapper, or a real filesystem function. All "vulnerable" behaviour runs in the simulation engine's virtual FS. | 1, 3, 5, 15 | M |
| SR-02 | Only `public/` is web-exposed (Apache `DocumentRoot` or an alias pointing at `public/`). `app/`, `config/`, `database/`, `modules/`, `assessment/`, `storage/` are outside it. As defence in depth, `.htaccess` adds `Require all denied`. | 2, 6, 15 | M |
| SR-03 | Real files used by the platform (module content only; training files and logs are virtual fixtures) are loaded only through a resolver that combines an ID allowlist with a `realpath` prefix check. | 2, 3, 15 | M |
| SR-04 | Apache binds to `127.0.0.1` only (documented `httpd.conf` `Listen` change), and the app rejects non-loopback `REMOTE_ADDR` by default. | 9 | M |
| SR-05 | No dangerous PHP settings are required. The app runs with `allow_url_include=Off`, `display_errors=Off`, and `open_basedir` set to the project root (documented). | 7 | M |
| SR-06 | All SQL goes through PDO prepared statements, with `PDO::ATTR_EMULATE_PREPARES=false`. | 12 | M |
| SR-07 | CSRF tokens (per session, `hash_equals`) on every POST. GET never changes state. | 13 | M |
| SR-08 | Context-aware output encoding (`htmlspecialchars(ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8')`). Simulator output is always rendered as text, never as HTML. | 14 | M |
| SR-09 | Strict CSP (`default-src 'self'`, no inline script), `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`. | 14 | S |
| SR-10 | Input limits: length caps (path ≤ 512 chars), UTF-8 validation, and NUL bytes rejected at the boundary. The simulator receives its own representation of NUL (`%00` text). | 11 | M |
| SR-11 | Fake data only: simulated credentials are clearly fictional (`NT{...}` flags, `nulltack_lab_pw`). No real host data appears anywhere. | 4 | M |
| SR-12 | Reset operations are scoped to the student's own rows and protected by CSRF. | 10 | M |
| SR-13 | Errors are logged to `storage/logs` (outside the web root). Users see generic error pages, never stack traces. | — | M |
| SR-14 | Sessions use `HttpOnly`, `SameSite=Strict`, and ID regeneration on progress reset or login. | — | S |
| SR-15 | No external CDN, fonts, or analytics. All assets are local, so the app works offline. | 8 | M |

---

## 3a. Brand and copyright requirements (NullTack brand standard)

| ID | Requirement | P |
|---|---|---|
| BR-01 | Every source file (PHP, JS, CSS, SQL, `.htaccess`, scripts) starts with the NullTack header in that language's comment syntax: `© 2026 NullTack — nulltack.com` / `For authorised use only. See LICENSE.` | M |
| BR-02 | Every HTML page includes `<meta name="author" content="NullTack — nulltack.com">` and the footer `© 2026 NullTack — nulltack.com · For authorised use only`. | M |
| BR-03 | Every Markdown doc carries the cover line (copyright, version, date, nulltack.com) at the top and the legal block at the end. | M |
| BR-04 | UI palette: NullTack Orange `#FF8C00` (headings, highlights, CTAs, progress), Navy `#0D1B3E` (sidebar/header). Code panels `#1E293B` with an orange left border. Orange never sits on orange, and navy never on navy. All pairs must meet WCAG AA. | M |
| BR-05 | Typography: Segoe UI for the interface, Courier New for code and terminal panels. Both are local system fonts on Windows, so no webfont download is needed (fits SR-15). | M |
| BR-06 | Logo `nulltack.png` sits top-left in the sidebar on navy, at least 48 px high, with clear space of one hexagon height, and `alt="NullTack"`. It is never recoloured, stretched or given effects. | M |
| BR-07 | All lab text uses the NullTack voice: active and imperative, addresses "you", no filler words, acronyms defined on first use. | M |
| BR-08 | Tagline in the UI and README: *Hack to Learn. Learn to Defend.* | S |

## 3b. Design and content-originality requirements

| ID | Requirement | P |
|---|---|---|
| DS-01 | **The NullTack brand standard (BR-01…08) is the only source for the visual design.** The reference screenshot (S3) informs information architecture only: a lab list, a Playground entry, a landing banner. Its colours, fonts, layout styling and banner image are not reused. | M |
| DS-02 | The landing page keeps the reference room's structure (labs list + Playground + hero banner) in NullTack form: a navy sidebar listing Labs 01–08, Playground and Final Assessment with completion ticks, and an original hero built from the NullTack logo and tagline. No stock "LFI" artwork. | M |
| CO-01 | Lab text, code samples, diagrams, flags and graphics are **original NullTack work**. No text, code sample or image is copied from S1 (TryHackMe-derived notes) or S2 (Rana Khalil slides). Attacks are described from the techniques themselves, in NullTack voice. | M |
| CO-02 | Third-party sources are cited in `LAB_GUIDE.md` → *Further reading* (title, author, URL). | M |
| CO-03 | Every technical correction (C1–C16) appears in the lab as a "Then vs now" callout so students know why a source technique fails on PHP 8. | M |
| CO-04 | Lab 08 (defence) is built from OWASP and PHP-manual guidance, because neither source covers remediation. | M |

## 4. Non-functional requirements

| ID | Requirement | P |
|---|---|---|
| NFR-01 | PHP 8.1–8.3 compatible (XAMPP's current range). No deprecated functions. `declare(strict_types=1)`. | M |
| NFR-02 | Windows 10/11 + XAMPP. All paths built with `DIRECTORY_SEPARATOR`/`__DIR__`, never hard-coded `C:\`. | M |
| NFR-03 | Required extensions: `pdo_sqlite`, `mbstring`, `sodium` (or `random_bytes`, which is core). These are documented in INSTALLATION.md. | M |
| NFR-04 | Accessibility: WCAG 2.1 AA contrast, keyboard navigation, visible focus. | S |
| NFR-05 | Each module is self-contained (`modules/labNN/` holds content, rules, and fixtures) and independently testable. | M |
| NFR-06 | Simulator golden tests check it against real PHP behaviour (REFERENCE_ANALYSIS App. A). | M |
| NFR-07 | Page load under 300 ms locally, and total JS under 100 KB without a framework. | C |

---

## 5. Proposed implementation plan (for approval)

| Phase | Output | Gate |
|---|---|---|
| 2 Architecture | ARCHITECTURE.md, SECURITY_ARCHITECTURE.md (trust boundaries, data flow, attack surface), PROJECT_STRUCTURE.md, DB schema, simulator spec | Your approval |
| 3 UI/UX | Static HTML/CSS shell + design doc + screenshots | Your approval of look and feel |
| 4 Core | Front controller, router, layout, config, PDO/SQLite, CSRF, validators, error handling | Unit tests green |
| 5 Modules | Simulation engine first (with golden tests), then labs 01–08, each verified on its own | Per-module tests green |
| 6 LMS | Progress, hints, validation, final assessment | Integration tests green |
| 7 QA | Security tests (traversal against the app itself, XSS, CSRF, SQLi), XAMPP/Windows run, test report with real results only | No open Critical/High |
| 8 Release | README with diagram and screenshots, INSTALLATION, LAB_GUIDE, TESTING, CHANGELOG, release checklist | — |

**One structural change to the suggested tree:** add `app/Simulation/` (VirtualFilesystem, VulnerableResolver, WrapperSimulator, ConfigProfile) as its own layer, separate from `Services/`. This is the security boundary in code form. Also, `modules/` holds content and rules only (JSON/Markdown + fixtures), not executable PHP, so a module cannot weaken the platform.

---

## 6. Outstanding questions and assumptions

| # | Question | Assumption if unanswered |
|---|---|---|
| Q1 | ~~PDFs and screenshots~~. **Received** (S1, S2, one index screenshot). Do you have more screenshots of the reference room's individual lab pages? | The lab-page layout is designed from the brand standard + prompt §5.1. |
| Q2 | Single local student, or multiple student profiles on one install (classroom PC)? | Simple local profiles (name only, no passwords). |
| Q3 | Interface language: English only, or also Arabic (RTL) / Russian? | English, with strings in a translation file so others can be added later. |
| Q4 | Flag format? | `NT{...}`. |
| Q5 | Colours, fonts and voice are fixed by the NullTack brand standard (BR-01…08). Can you attach the logo file `nulltack.png`? | A placeholder slot in the sidebar until the file arrives. |
| Q6 | Testing: PHPUnit via Composer (dev-only), or zero-dependency bundled runner? | PHPUnit via Composer. |
| Q7 | **Licence conflict.** The NullTack copyright standard says "All rights reserved, redistribution without written permission is prohibited". The prompt also asks for public GitHub publication with a licence recommendation. Which do you want: (a) a public repo with an "all rights reserved, view-only" LICENSE; (b) a private repo for authorised students only; or (c) an open-source licence for the code while course content stays all-rights-reserved? | (a), because it matches the brand standard. The public repo is visible but not reusable without permission. |
| Q8 | Should the project live in a folder on your Windows PC (I can connect one and write there directly), or be delivered as a zip/Git repo? | A Git-ready folder, delivered as a zip per phase. |

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
