<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 0.1 · November 2026 · nulltack.com

# SECURITY_ARCHITECTURE.md
**NullTack File Inclusion Lab — Phase 2 deliverable**

This document defines how a platform that **teaches** file inclusion stays **free** of it. It covers assets, trust boundaries, data flow, attack surface, threats, controls (mapped to SR-xx in REQUIREMENTS.md) and residual risk.

---

## 1. Security objectives

1. **No host exposure.** No student input can make the platform read, include, list or write a real file outside its own controlled content.
2. **No code execution.** No student input is ever interpreted as PHP, shell or SQL.
3. **No network side effects.** The platform makes no outbound connections, and it serves only `127.0.0.1`.
4. **Integrity of learning state.** Progress changes happen only through intended, CSRF-protected actions of the current profile.
5. **Safe failure.** Errors reveal nothing about the host (paths, versions, stack traces).

---

## 2. Assets

| Asset | Location | Why it matters |
|---|---|---|
| Host filesystem (`C:\`, user profile, `C:\xampp\php\php.ini`, `C:\Windows\win.ini`, Apache logs) | Student PC | The real-world target that file inclusion threatens. It must be unreachable. |
| Application code and config | `app/`, `config/` | Disclosure helps attacks. Modification means compromise. |
| SQLite DB | `storage/database/lab.sqlite` | Progress and scores (integrity) |
| Module content and answer data | `modules/`, `assessment/` | Answer integrity (low confidentiality, see ADR-006) |
| Session ID and CSRF token | Cookie / session store `storage/sessions/` | Binds actions to the user |
| Logs | `storage/logs/` | May contain error detail. Must never be web-reachable or includable. |

---

## 3. Trust boundaries

```mermaid
flowchart TB
    subgraph TB0["TB-0 · Untrusted: browser / any local process"]
        U[Student input:<br/>query, form fields, cookies, headers]
    end
    subgraph TB1["TB-1 · Web edge: Apache + public/"]
        AP[Apache 127.0.0.1:8088<br/>DocumentRoot = public/]
        IX[public/index.php]
        AS[public/assets/ static only]
    end
    subgraph TB2["TB-2 · Application (trusted code)"]
        MW[Middleware: LocalhostOnly · Headers · Session · CSRF]
        RT[Router: regex-typed params]
        CT[Controllers / Services]
        RP[Repositories: PDO prepared]
        CR[ContentRepository:<br/>catalogue ID → realpath prefix check]
    end
    subgraph TB3["TB-3 · Simulation sandbox (pure functions, no I/O)"]
        SE[VulnerableResolver · WrapperEngine · VFS]
    end
    subgraph TB4["TB-4 · Protected storage (outside DocumentRoot)"]
        DB[(SQLite)]
        MD[modules/ · assessment/]
        LG[storage/logs · sessions]
    end
    U --> AP --> IX --> MW --> RT --> CT
    CT --> RP --> DB
    CT --> CR --> MD
    CT -- "untrusted string + profile" --> SE
    SE -- "SimulationResult (text)" --> CT
    CT --> LG
```

| Boundary | What crosses it | Enforcement |
|---|---|---|
| TB-0 → TB-1 | HTTP requests | Apache `Listen 127.0.0.1`, `Require local`; only `public/` mapped; `Options -Indexes`; `.htaccess` blocks dotfiles and non-asset extensions under `assets/`. |
| TB-1 → TB-2 | One entry point | All routes go through `index.php`. No other `.php` file exists under `public/`. |
| TB-2 ingress | Request data | `LocalhostOnly` (rejects non-loopback `REMOTE_ADDR`), regex-typed route params, `Request` typed getters with length caps, UTF-8 validation, NUL rejection, CSRF on all POST. |
| **TB-2 → TB-3** | **The deliberately "dangerous" string** | It is passed **as data only** to pure functions. TB-3 has **no capability** to do I/O: no filesystem, network, `include`, or DB handle is injected, and the static scan forbids them in `app/Simulation/`. Output is a value object containing text. |
| TB-2 → TB-4 | Reads/writes of own storage | Paths come from constants (`__DIR__`-based) + catalogue IDs only, with a `realpath` prefix assert. DB access goes through prepared statements only. |
| TB-2 → TB-0 | HTML/JSON responses | Context-aware escaping in views; JSON via `json_encode(JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP)`; CSP. |

**The key property:** the only component that "understands" traversal, wrappers and poisoning (TB-3) is the one component that **cannot touch anything real**. The components that *can* touch real things (TB-2 → TB-4) **never receive paths from users**.

---

## 4. Data flow: the dangerous path, traced

Example: a student submits `....//....//etc/passwd` in Lab 05.

| # | Component | Data | Control |
|---|---|---|---|
| 1 | Browser → Apache | `POST /labs/05/simulate` body `payload=....//....//etc/passwd&_csrf=…` | Loopback only |
| 2 | `Kernel` → `Request` | `payload` string, 23 bytes | ≤ 512 bytes, valid UTF-8, no raw NUL (a literal `%00` stays as the 3-char text the simulator models) |
| 3 | `Csrf` middleware | token | `hash_equals(session_token, posted)` |
| 4 | Router | `lab=05` | `{lab:0[1-8]}` regex; otherwise 404 |
| 5 | `ModuleController::simulate` | profile `level2_str_replace` from **`sim.json`**, never from the request | Profile chosen by task ID on the allowlist |
| 6 | `VulnerableResolver` | string → modelled `str_replace` → `../../etc/passwd` → normalise → VFS node `/etc/passwd` (fake) | Pure, in memory |
| 7 | Controller → View | `SimulationResult{outcome: read, display: "root:x:0:0:… (NullTack training data)", trace[6]}` | `textContent` / `e()` on every field |
| 8 | Response | HTML/JSON | CSP, `nosniff`, `X-Frame-Options: DENY` |

At no step does the string become an argument to a filesystem, include, network or SQL function. It appears in SQL only as a **bound parameter** when the playground history saves it.

---

## 5. Attack surface

| # | Entry point | Input | Risk if mishandled | Controls |
|---|---|---|---|---|
| AS-1 | Route path params (`lab`, `task`, `attempt`) | URL path | Content traversal (`/labs/../config`) | Regex-typed routes; catalogue allowlist; `realpath` prefix (SR-03) |
| AS-2 | Simulator payload (labs, playground) | Free text ≤ 512 | **Real** LFI/RFI/RCE if ever passed to a real sink | TB-3 isolation (SR-01); static scan; golden tests run real PHP only in a CLI sandbox, never over HTTP |
| AS-3 | Answer submissions | Free text ≤ 512 | XSS on review pages; ReDoS in regex validation | Escape on output (SR-08); anchored authored regexes, input cap, `pcre.backtrack_limit` default |
| AS-4 | Simulated header channel (Lab 04 User-Agent "request builder") | Free text | Stored XSS in the simulated log viewer | The value is stored as text in a **simulated** log (session/DB), rendered with `textContent`. The real Apache log is never read or included (SR-02, prompt §7.6). |
| AS-5 | Profile name | Text ≤ 40 | Stored XSS | Allowlist `[\p{L}\p{N} _.-]{1,40}` + escaping |
| AS-6 | State-changing POSTs | Form | CSRF | Per-session token, `SameSite=Strict` (SR-07, SR-14) |
| AS-7 | Session cookie | Cookie | Fixation / theft | `HttpOnly`, `SameSite=Strict`, `use_strict_mode=1`, regenerate on profile switch; sessions under `storage/sessions` (not `C:\xampp\tmp`) |
| AS-8 | Direct HTTP to non-public dirs | URL | Source/config/DB/log disclosure | Option A: not mapped at all. Option B: root `.htaccess` deny + boot self-check (SR-02) |
| AS-9 | Static assets | URL | Serving unintended files | `public/assets/.htaccess`: allow only `css js png svg woff2 ico`; no PHP execution under `assets/` (`php_flag engine off` / `RemoveHandler .php`) |
| AS-10 | Progress export | GET | Info leak to other local users | Current profile only. It contains nothing sensitive. |
| AS-11 | Error pages | — | Path/version disclosure | Generic pages; `display_errors=Off`; `expose_php=Off`; details only in `storage/logs` |

---

## 6. Threat analysis (STRIDE, platform-level)

| ID | Threat | STRIDE | Likelihood | Impact | Mitigations | Residual |
|---|---|---|---|---|---|---|
| T1 | Student payload reaches a real `include`/file function → reads host files | I, E | Low (by design) | **Critical** | SR-01 isolation; static sink scan; code review checklist; security tests fuzz every input with traversal and wrapper payloads and assert no real file access (`open_basedir` set to the project in test runs, so violations raise errors) | Very low |
| T2 | Student payload executed as PHP (eval, include of `data://`, log/session include) | E | Low | **Critical** | No interpreter sinks in `app/`; `allow_url_include=Off` documented and checked at boot (warns if On); simulated logs/sessions are not files | Very low |
| T3 | Platform's own content loader is traversable | I | Low | High | IDs from the allowlist only; `realpath` + prefix + `false` check; tests with `../`, `..\`, `%2e`, absolute, UNC and drive-letter inputs on every route param | Very low |
| T4 | XSS via payload echo, answers, profile name, simulated logs | T, I | Medium (payloads contain `<?php`, `<script>`) | Medium | Escape-by-default views; `textContent` in JS; strict CSP without `unsafe-inline`; XSS test corpus | Low |
| T5 | CSRF resets someone's progress | T | Low (localhost) | Low | Tokens + `SameSite=Strict` | Very low |
| T6 | SQL injection | T, I | Low | Medium | PDO prepared, `EMULATE_PREPARES=false`, no dynamic identifiers | Very low |
| T7 | Exposure to the LAN or the internet | I | Medium (XAMPP default listens on 0.0.0.0:80) | High | Dedicated `127.0.0.1` vhost; `LocalhostOnly` middleware as a second layer; boot warning if `SERVER_ADDR` is not loopback | Low |
| T8 | ReDoS in validation or the Markdown renderer | D | Low | Low | Linear-time renderer (line-based); anchored regexes; input caps | Very low |
| T9 | Students mistake simulated output for real PHP behaviour | — (pedagogical integrity) | Medium | Medium | Golden tests; "simulated" badge on every output; Then-vs-now callouts | Low |
| T10 | Supply chain | T | Low | Medium | No runtime dependencies; PHPUnit dev-only, `composer.lock` committed; `vendor/` excluded from the web root and the release | Very low |
| T11 | Fake training data mistaken for real secrets, or real secrets committed | I | Low | Medium | All fixtures clearly fictional (`NT{…}`, `nulltack_lab_pw`); `.gitignore` for DB, logs, sessions, `.env`; secret scan in the release checklist | Very low |

---

## 7. Security controls catalogue

| Control | Implements | Where | Verified by |
|---|---|---|---|
| C-ISO-1 Simulation has no I/O capability | SR-01 | `app/Simulation/*` | Static scan (allowed-function list for that namespace); unit tests |
| C-ISO-2 Golden-test sandbox is CLI-only | SR-01 | `tests/Golden` | Not under `public/`; Composer `autoload-dev` only |
| C-WEB-1 Only `public/` web-mapped, `Require local` | SR-02, SR-04 | Apache vhost, `.htaccess` | Phase 7 HTTP probe of every non-public directory |
| C-WEB-2 Single front controller; no other PHP in `public/` | SR-02 | `public/` | Static check: `public/**/*.php == [index.php]` |
| C-IN-1 Typed routes + catalogue allowlist | SR-03, SR-11 | Router, `config/modules.php` | Route fuzz tests |
| C-IN-2 Input caps, UTF-8, NUL handling | SR-10 | `Request` | Unit tests |
| C-FS-1 `SafePath::within(base, rel)` (realpath + `false` + separator-aware prefix) | SR-03, SR-15 | `app/Support/SafePath.php` | Unit tests with Linux and Windows path cases |
| C-DB-1 PDO prepared only | SR-06 | Repositories | Static scan: no string-concatenated SQL with variables; SQLi corpus |
| C-CSRF-1 Synchroniser token + SameSite | SR-07 | Middleware | Integration tests (missing, wrong and replayed-after-rotate tokens) |
| C-OUT-1 Escape helpers, `textContent` | SR-08 | Views, JS | XSS corpus tests |
| C-HDR-1 CSP, nosniff, frame DENY, Referrer-Policy, `Cache-Control: no-store` on POST responses | SR-09 | Middleware | Header assertions in integration tests |
| C-CFG-1 Boot self-check (warns on `allow_url_include=On`, `display_errors=On`, non-loopback bind, option-B layout without deny rules, missing `pdo_sqlite`) | SR-05, SR-04 | `bin/doctor.php` + dashboard banner in debug mode | Unit tests over a mocked ini |
| C-ERR-1 Generic errors; logs outside the web root | SR-13 | Kernel | Integration test: forced exception → generic page, no path in the body |
| C-SES-1 Hardened session config | SR-14 | `config/app.php` | Integration test |
| C-RST-1 Scoped, transactional reset | SR-12 | ProgressService | Integration test (profile A's reset leaves B intact) |

---

## 8. Recommended PHP / Apache configuration

```ini
; php.ini (XAMPP: C:\xampp\php\php.ini)
allow_url_fopen   = On    ; not needed by the app; leave default
allow_url_include = Off   ; REQUIRED (app warns if On)
display_errors    = Off
log_errors        = On
expose_php        = Off
session.use_strict_mode = 1
session.cookie_httponly = 1
session.cookie_samesite = Strict
extension=pdo_sqlite
extension=sqlite3        ; optional, used only for CLI inspection
; optional extra wall:
; open_basedir = "C:\nulltack\file-inclusion-lab"
```

```apache
# httpd-vhosts.conf (Option A)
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

**Note on your current working folder.** The project is being authored in `F:\D\Info_sec\…\0-resource and build the labs\app`. That path contains spaces, `&` and parentheses. Apache accepts it in quoted directives, but it is error-prone. INSTALLATION.md will recommend copying or cloning the release to a short path (such as `C:\nulltack\file-inclusion-lab`) for running, while authoring stays where it is.

---

## 9. Residual risks and accepted trade-offs

| Risk | Accepted because |
|---|---|
| Students with filesystem access can read answer files | Self-paced local lab. Hashes deter casual spoilers (ADR-006). An instructor-hosted mode is out of scope. |
| The simulator could drift from real PHP in an untested edge case | Mitigated by golden tests. New edge cases become new golden tests. |
| Another local user on the same PC can reach `127.0.0.1:8088` | A shared single-machine lab. No sensitive data is held. |
| Windows-specific path behaviour is unverified until Phase 7 | It is tracked as `WIN-UNVERIFIED` in REFERENCE_ANALYSIS and must pass before release. |

---

## 10. Security review gates

| Gate | When | Exit criteria |
|---|---|---|
| G1 Design review | End of Phase 2 (this document) | Your approval |
| G2 Core review | End of Phase 4 | Static scan + CSRF + headers + SafePath tests green |
| G3 Module review | Each module in Phase 5 | Content tests green, including the secure-profile-blocks-exploit check |
| G4 Release review | Phase 7 | All security tests run and passing; Apache probe done on real XAMPP; no open Critical/High |

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
