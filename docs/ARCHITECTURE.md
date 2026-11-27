<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 0.1 · November 2026 · nulltack.com

# ARCHITECTURE.md
**NullTack File Inclusion Lab — Phase 2 deliverable**

Related: [SECURITY_ARCHITECTURE.md](SECURITY_ARCHITECTURE.md) · [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md) · [REQUIREMENTS.md](REQUIREMENTS.md)

---

## 1. Architectural drivers

| Driver | Source | Consequence |
|---|---|---|
| The lab teaches file inclusion but must never *be* vulnerable to it | SR-01, prompt §7 | Vulnerable behaviour is **modelled** in a simulation engine. It is never performed with real `include`, stream wrappers or the real filesystem. |
| Plain XAMPP, offline, no framework | NFR-01/02, SR-15 | A small hand-built MVC on PHP 8.1+. Zero runtime dependencies. PHPUnit is a dev-only dependency. |
| Each module is independently testable | NFR-05 | Modules are **data** (JSON + Markdown + fixtures), loaded by one engine. They contain no executable PHP. |
| Teach *why*, not only *what* | CO-03, corrections C1–C16 | Every simulation returns a **step-by-step trace**: decode → filter → build path → wrapper → ini gate → normalise → lookup. The trace is the main teaching device. |
| Windows/XAMPP host with Linux-centric sources | C15, NFR-02 | The simulator has a switchable **OS path model** (Linux / Windows). It is independent of the host OS. |

---

## 2. Decisions made with defaults (from REQUIREMENTS §6)

| Q | Decision | Reversible? |
|---|---|---|
| Q2 Users | Local **profiles** (name only, no password). One default profile, `student`, is created at install. | Yes. Profiles are one table. |
| Q3 Language | English. Every UI string goes through `lang/en.php` → `t('key')`, so other languages can be added later. Theory content is per language under `modules/labNN/content/en/`. | Yes |
| Q4 Flags | `NT{lowercase_words_and_digits}` | Yes |
| Q5 Logo | `public/assets/images/nulltack.png`. Until you send the file, a text placeholder fills the slot. | — |
| Q6 Tests | PHPUnit 11 via Composer, `require-dev` only. The runtime never loads `vendor/`. | Yes |
| Q7 Licence | Public repo, **all rights reserved, view-only** `LICENSE` | Yes, before release |
| Q8 Delivery | A Git-ready folder, zipped at the end of each phase | — |

---

## 3. System context

```mermaid
flowchart LR
    S[Student browser<br/>127.0.0.1 only] -->|HTTP| A[Apache · XAMPP<br/>DocumentRoot = public/]
    A --> FC[public/index.php<br/>front controller]
    FC --> APP[Application layer<br/>app/]
    APP --> DB[(SQLite<br/>storage/database/lab.sqlite)]
    APP --> MOD[Module content<br/>modules/labNN/ read-only]
    APP --> SIM[Simulation engine<br/>app/Simulation/]
    SIM --> VFS[Virtual filesystem<br/>fixtures in memory]
```

The simulation engine has **no outbound edges** to the real filesystem, network or interpreter. Only `ContentRepository` reads real files, and only module files on an allowlist (see §6.3).

---

## 4. Layered architecture

```
┌──────────────────────────────────────────────────────────────────┐
│ public/index.php  (front controller — the only PHP entry point)  │
├──────────────────────────────────────────────────────────────────┤
│ Http       Kernel · Router · Request · Response                  │
│ Middleware LocalhostOnly → SecurityHeaders → Session → Csrf      │
├──────────────────────────────────────────────────────────────────┤
│ Controllers  Dashboard · Module · Task · Hint · Playground ·      │
│              Assessment · Profile · Reset                        │
├──────────────────────────────────────────────────────────────────┤
│ Services     ModuleCatalog · ProgressService · HintService ·     │
│              AnswerValidator · AssessmentService ·               │
│              PlaygroundService · MarkdownRenderer                │
├───────────────────────────────┬──────────────────────────────────┤
│ Repositories (PDO, prepared)  │ Simulation engine (pure PHP,     │
│ Profile · Progress · Attempt  │ no I/O):                         │
│ Hint · Playground · Assessment│ VirtualFilesystem · PathModel ·  │
│ ContentRepository (allowlist) │ DecodePipeline · FilterChain ·   │
│                               │ WrapperEngine · IniProfile ·     │
│                               │ VulnerableResolver · Trace       │
├───────────────────────────────┴──────────────────────────────────┤
│ Views (fixed PHP templates, auto-escaping helpers e()/attr())    │
└──────────────────────────────────────────────────────────────────┘
```

**Dependency rule.** Each layer depends only on the layers below it. `Simulation` depends on **nothing** except its own value objects. It never touches PDO, globals or the filesystem. This makes it pure and deterministic, so it can be tested exhaustively.

**Wiring.** `app/bootstrap.php` builds a small service container (a plain array of closures, without a library). Constructors receive their dependencies, so nothing pulls from globals.

---

## 5. Request lifecycle

```mermaid
sequenceDiagram
    participant B as Browser
    participant K as Kernel
    participant M as Middleware
    participant R as Router
    participant C as Controller
    participant S as Service/Simulation
    participant V as View
    B->>K: POST /labs/05/tasks/t2/submit
    K->>M: LocalhostOnly, SecurityHeaders, Session, Csrf
    M-->>K: pass (or 403)
    K->>R: match(method, path)
    R->>C: TaskController::submit(lab=05, task=t2)
    C->>S: AnswerValidator.validate(task, input)
    S-->>C: Verdict{correct, score, feedback, trace?}
    C->>S: ProgressService.record(...)
    C-->>B: 303 See Other → /labs/05#t2 (PRG)
```

- **PRG (Post/Redirect/Get)** on every form, with flash messages in the session.
- With JavaScript enabled, `fetch()` sends the same POST with header `X-Requested-With: fetch` and the CSRF token. The controller then returns JSON instead of a redirect. Every feature works without JS except the live playground trace.

---

## 6. Components

### 6.1 Http layer
| Component | Responsibility |
|---|---|
| `Kernel` | Builds a `Request` from superglobals once, runs the middleware pipeline and the router, emits the `Response`, and catches everything (generic 500 page; detail goes to `storage/logs/app.log`). |
| `Router` | A static route table (`config/routes.php`). Path parameters are validated by regex in the route itself (`{lab:0[1-8]}`, `{task:t[0-9]{1,2}}`), so controllers never see unvalidated IDs. |
| `Request` | An immutable value object. It exposes typed getters (`string()`, `int()`) with length caps (SR-10). |
| `Response` | HTML / JSON / Redirect. Security headers are added by middleware. |

### 6.2 Routes

| Method | Path | Controller | State change |
|---|---|---|---|
| GET | `/` | Dashboard::index | — |
| GET | `/labs/{lab}` | Module::show | — |
| POST | `/labs/{lab}/tasks/{task}/submit` | Task::submit | ✔ CSRF |
| POST | `/labs/{lab}/tasks/{task}/hint` | Hint::reveal | ✔ CSRF |
| POST | `/labs/{lab}/simulate` | Module::simulate (lab demo console) | ✔ CSRF (writes nothing, but uses POST to keep input out of URLs/logs) |
| POST | `/labs/{lab}/reset` | Reset::module | ✔ CSRF |
| GET | `/playground` | Playground::index | — |
| POST | `/playground/run` | Playground::run | ✔ CSRF |
| POST | `/playground/reset` | Playground::reset | ✔ CSRF |
| GET | `/assessment` | Assessment::index | — |
| POST | `/assessment/start` · `/assessment/answer` · `/assessment/finish` | Assessment::* | ✔ CSRF |
| GET | `/assessment/result/{attempt:\d+}` | Assessment::result | — |
| GET | `/profile` · POST `/profile/select` · POST `/profile/create` | Profile::* | ✔ CSRF |
| POST | `/progress/reset` | Reset::all | ✔ CSRF + typed confirmation |
| GET | `/progress/export` | Profile::export (JSON) | — |

Any other path returns 404. **No route ever takes a file name or path** from the client. Content is addressed only by catalogue ID.

### 6.3 Content system (modules as data)

```
modules/lab05/
├── module.json          # metadata, objectives, tasks, hints, validation rules
├── content/en/
│   ├── 01-introduction.md
│   ├── 02-theory.md
│   ├── 03-demo.md
│   ├── 08-implications.md
│   └── 09-mitigation.md
├── fixtures/vfs.json    # virtual filesystem tree for this lab
└── sim.json             # simulation profiles (filter levels, OS model, ini flags)
```

**`module.json` (abridged):**
```json
{
  "id": "05",
  "slug": "traversal-and-filters",
  "title": "Path Traversal and Filter Validation",
  "difficulty": "intermediate",
  "minutes": 40,
  "objectives": ["Explain why ../ escapes a base directory", "..."],
  "sections": ["01-introduction", "02-theory", "03-demo", "08-implications", "09-mitigation"],
  "tasks": [
    {
      "id": "t2",
      "type": "simulator",
      "prompt_key": "lab05.t2.prompt",
      "profile": "level2_str_replace",
      "goal": { "vfs_path": "/etc/nulltack/flag05.txt" },
      "points": 100,
      "hints": ["lab05.t2.h1", "lab05.t2.h2", "lab05.t2.h3"]
    },
    {
      "id": "t5",
      "type": "flag",
      "answer_sha256": "4f1c…",
      "points": 50,
      "hints": ["…", "…", "…"]
    }
  ]
}
```

- `ContentRepository` loads `modules/{id}/module.json` and section files **only** for IDs in the fixed catalogue (`config/modules.php` → `['01',…,'08']`). It joins paths from constants plus catalogue values, never from request data, and asserts `realpath()` stays under `MODULES_DIR`. This is the same canonicalisation pattern Lab 08 teaches; the platform eats its own cooking.
- A JSON Schema check (`ModuleSchemaValidator`) runs in tests and at boot in debug mode. A malformed module fails loudly instead of rendering half a lab.
- `MarkdownRenderer` is a **small whitelist renderer**: headings, paragraphs, lists, bold/italic, inline code, fenced code, tables, links (`http(s)` and relative only), plus custom callouts `:::then-vs-now`, `:::note` and `:::warning`. It **escapes first, then formats**, so even authored content cannot inject HTML. This avoids a Markdown library dependency.

### 6.4 Answer validation (`AnswerValidator`)

| Type | Rule | Storage of expected answer |
|---|---|---|
| `flag` | Trimmed exact match | `answer_sha256` (stops casual peeking) |
| `text` | Normalised (trim, case-fold, collapse whitespace) exact match | `answer_sha256` of the normalised form |
| `regex` | `preg_match` against an authored, anchored pattern (`/^…$/u`), with input ≤ 512 chars | Plain (patterns are reviewed in tests for ReDoS-safe shapes) |
| `mcq` / `multi` | Set equality of option IDs | Plain option IDs |
| `line` | The student selects line numbers in a code panel; set equality | Plain |
| `simulator` | Runs the student payload through `VulnerableResolver` with the task's profile. Correct when `trace.resolved == goal.vfs_path` (or `goal.outcome`, e.g. `would_execute`). | Goal in `module.json` |
| `config` | The student's ini choices are evaluated by `IniProfile` against the expected secure state | Plain |

Never `eval`, `include`, `exec` or any interpreter on student input (SR-01). The static security test in §10 enforces this.

The answers are on local disk, so a student with file access can read them. That is acceptable for a self-paced lab, and the instructor guide notes it. The hashes prevent accidental spoilers in the UI and in Git diffs.

### 6.5 Progress, hints, scoring
- `ProgressService` owns the state machine per task: `locked → available → attempted → completed`. A module counts as completed when all its tasks are complete. Overall % = completed tasks / total tasks.
- `HintService` reveals hints strictly in order (h1 → h2 → h3) and records each reveal **before** returning its text. The default penalty is −10 % / −20 % / −30 % of the task's points (`config/app.php`). The score has a floor of 10 % of the points once the task is solved.
- Reset (one module or all) deletes only the current profile's rows, inside a transaction.

### 6.6 Assessment
- About 30 questions in a bank under `assessment/bank.json`, 3–5 per module. Types: `mcq`, `multi`, `line`, `scenario` (an MCQ with a code or log exhibit).
- `AssessmentService` draws a seeded random order and shuffles the options. Answers are stored per attempt. Results show the total, a per-module breakdown, and review with explanations after finishing.
- Unlock rule: the assessment unlocks after Labs 01–06 are completed. Labs 07 (playground) and 08 are recommended but not required. This is configurable.

---

## 7. Simulation engine (the core design)

### 7.1 Purpose
The engine reproduces **what a vulnerable PHP application would do** with a given input under a given configuration, on a virtual filesystem, and explains each step. It does not execute PHP, open files or make requests.

### 7.2 Value objects
| Object | Contents |
|---|---|
| `VirtualFilesystem` | An immutable tree loaded from `fixtures/vfs.json`. Each node has a type (`file`/`dir`), `kind` (`text`, `php`, `log`, `session`, `binary`), `content` (text), `rendered_output` for `php` nodes (what executing it *would* print, authored by hand), and `readable_by_webserver` (bool, used for the log-permission lesson, C11). |
| `PathModel` | `LinuxPath` or `WindowsPath`. Separators, case sensitivity, trailing-dot/space stripping, drive and UNC roots, `..` resolution clamped at the root (as real OSes do: `/../..` = `/`). |
| `IniProfile` | `allow_url_fopen`, `allow_url_include`, `open_basedir`, `php_version` (`5.2`, `5.3.3`, `8.3`). The PHP version matters only for the history toggles (NUL byte, path truncation) in Lab 06. |
| `FilterChain` | An ordered list of filter steps taken from `sim.json`, each one a named, pure function (see 7.4). |
| `SimulationRequest` | `raw_input` (as typed), `input_channel` (`query`, `cookie`, `user_agent`, `session`), `profile` |
| `SimulationResult` | `outcome` (`read`, `would_execute`, `blocked_by_filter`, `blocked_by_ini`, `not_found`, `permission_denied`, `php_error`), `display` (text shown to the student, always escaped at render), `resolved_path`, `trace[]` |

### 7.3 Pipeline (`VulnerableResolver::resolve`)

```mermaid
flowchart TD
    I[raw input as typed] --> D1["1 · Transport decode<br/>(models PHP: $_GET is URL-decoded ONCE)"]
    D1 --> NUL{"contains NUL?"}
    NUL -- "php ≥ 5.3.4" --> E1[php_error: include fails / ValueError]
    NUL -- "php < 5.3.4 (history mode)" --> TR[truncate at NUL]
    NUL -- no --> F
    TR --> F["2 · App filter chain<br/>(str_replace, contains-check, keyword block, …)"]
    F -- rejected --> X1[blocked_by_filter]
    F --> D2["3 · Optional app-level urldecode<br/>(double-decode lesson, C5)"]
    D2 --> P["4 · Path construction<br/>prefix + input + suffix (e.g. 'includes/' . $x . '.php')"]
    P --> W{"5 · Wrapper?"}
    W -- "php://filter/…/resource=X" --> WF[apply modelled filters to X after lookup]
    W -- "data:" --> G1{"allow_url_include?"}
    W -- "http(s)://, ftp://" --> G2{"allow_url_fopen AND allow_url_include?"}
    W -- "file:// or none" --> N
    G1 -- off --> X2[blocked_by_ini: 'Failed opening …']
    G2 -- off --> X2
    G1 -- on --> EX[would_execute: decoded inline data]
    G2 -- on --> RFI[would_execute: fixture 'remote' resource]
    N["6 · Normalise with PathModel<br/>(.., //, \\, case, trailing dots)"] --> OB{"open_basedir?"}
    OB -- outside --> X3[php_error: open_basedir restriction]
    OB --> L[7 · VFS lookup]
    L -- missing --> X4[not_found]
    L -- unreadable --> X5[permission_denied]
    L --> K{"8 · sink = include or read?"}
    K -- read --> R[read: raw content]
    K -- "include + kind php/log/session" --> EX2["would_execute: show rendered_output<br/>and highlight &lt;?php … ?&gt; segments"]
    K -- "include + plain text" --> R
    WF --> R
```

Each numbered step appends a `TraceStep{stage, input, output, note_key}` to the trace. The UI renders the trace as a terminal-style panel.

### 7.4 Filter library (models of vulnerable code found in the sources)
| Filter ID | Models | Used in |
|---|---|---|
| `none` | `include($_GET['page'])` | 01, 07 |
| `prefix_dir` | `include('includes/' . $x)` | 01, 05 |
| `suffix_ext` | `include($x . '.php')` | 06 |
| `str_replace_dotdot` | single-pass `str_replace('../','',$x)` (S1 p9) | 05 |
| `contains_base_no_dotdot` | `!contains('../..') && contains('/var/www/html')` (S1 p8, C9) | 05 |
| `keyword_block` | reject if the input contains e.g. `/etc/passwd` | 05 |
| `urldecode_after_filter` | the filter runs, then `urldecode()` (C5) | 05 |
| `ext_allowlist_naive` | `str_ends_with($x, '.txt')` (case/trailing-dot lessons) | 06 |
| `basename_only` | `basename($x)` (partial fix, C8) | 08 |
| `realpath_prefix` | **secure reference**: `realpath` + `false` check + `str_starts_with(base . DIRECTORY_SEPARATOR)` | 05, 08 |
| `allowlist_map` | **secure reference**: an ID-to-file map | 08 |

### 7.5 Wrapper models
| Wrapper | Model |
|---|---|
| `php://filter` | Parses `read=`/chain/`resource=`. Supported filters: `convert.base64-encode`/`-decode`, `string.rot13`, `string.toupper`, `string.tolower`. `string.strip_tags` and `mcrypt.*` return a modelled *"unable to locate filter"* warning (C6, C7). |
| `data:` / `data://` | Parses the MIME type and optional `;base64`. It is gated by `allow_url_include` (C2). When the gate is on, the decoded body is shown as *"would execute"* with PHP segments highlighted. It is never run. |
| `http(s)://`, `ftp://` | Gated by both ini flags (C14). When allowed, the URL is looked up in `fixtures/remote.json`, a fixed map of fake URLs to fake content. **The engine never opens a socket.** |
| chain `php://filter/convert.base64-decode/resource=data://…` | Composes the two models above (C3). |
| `expect://`, `phar://`, `zip://` | Modelled as *"wrapper not available"*, with history notes (C10, C11 of v0.1). |

### 7.6 Fidelity guarantee: golden tests
`tests/Golden/` holds about 40 cases (all Appendix A items plus each filter level). For each case, the test:
1. Builds a **throw-away sandbox** in the system temp directory that mirrors the case's fixture files.
2. Runs **real PHP** (`PHP_BINARY -n -d … script.php`) with the same input and ini flags, from the sandbox, with `open_basedir` set to it.
3. Runs the **simulator** on the same case.
4. Asserts equal outcome class and equal output text.

This runs in the test suite only and is never reachable over HTTP. When PHP behaviour and the model diverge, the build fails. That is how the lab stays technically honest (CO-03).

---

## 8. Data model (SQLite)

```mermaid
erDiagram
    profiles ||--o{ task_progress : has
    profiles ||--o{ attempts : makes
    profiles ||--o{ hint_reveals : reveals
    profiles ||--o{ playground_runs : runs
    profiles ||--o{ assessment_attempts : takes
    assessment_attempts ||--o{ assessment_answers : contains
```

Full DDL: `database/schema.sql`, validated in Phase 2. Key choices:
- Module and task IDs are **strings from content**, not foreign keys. The content catalogue is the source of truth, and the DB stores only state.
- `attempts.submitted` keeps the student's text (≤ 512 chars) for self-review. It is always rendered escaped.
- `playground_runs` keeps the last 50 runs per profile, pruned on insert.
- `PRAGMA foreign_keys = ON`, `journal_mode = WAL`, `busy_timeout = 3000`, set on connect.
- Migrations: `schema_version` table + numbered files in `database/migrations/`. `bin/install.php` applies them.

---

## 9. Frontend

| Concern | Decision |
|---|---|
| Styling | One CSS design system, `assets/css/nulltack.css`. Custom properties for brand tokens (`--nt-orange:#FF8C00`, `--nt-navy:#0D1B3E`, `--nt-code-bg:#1E293B`, …). Segoe UI system stack, Courier New for code. No CSS framework. |
| Layout | CSS Grid: sidebar (280 px, navy) / main / optional right panel (300 px). Below 1024 px the right panel moves under the content. Below 768 px the sidebar becomes a drawer. |
| Components | Sidebar nav with completion ticks, progress ring, lab header (difficulty pill, time), objectives card, theory article, **terminal panel** (simulation trace), code panel with line numbers and selectable lines (`line` tasks), hint accordion (sequential), answer form with feedback toast, "Then vs now" callout. |
| JS | Vanilla ES modules, no build step, < 100 KB total: `app.js` (fetch + CSRF), `hints.js`, `terminal.js` (renders the trace), `codepanel.js`, `playground.js`. **No inline scripts or `on*` attributes** (CSP `script-src 'self'`). All DOM writes use `textContent`, never `innerHTML` with data. |
| Accessibility | Semantic landmarks, focus rings in orange, `aria-live` for feedback, contrast checked against WCAG AA (orange text is used only on navy/near-black, never as body text on white). |
| Brand | Logo top-left in the navy sidebar. Footer and author meta on every page (BR-01…08). |

---

## 10. Testing strategy (summary; detail in TESTING.md, Phase 7)

| Suite | Scope | Examples |
|---|---|---|
| **Unit** | Simulation (each filter, wrapper, path model), validators, Markdown renderer, hint scoring | `....//` under `str_replace_dotdot` resolves to `../`; Windows model strips the trailing dot |
| **Golden** | Simulator vs real PHP (§7.6) | All Appendix A cases |
| **Integration** | Kernel-level requests against an in-memory SQLite, using a fake `Request` (no web server needed) | Submit → progress updated; hint order enforced; reset scoped to the profile |
| **Content** | Every `module.json` matches the schema; every hint and prompt key exists; every `simulator` task is solvable (a stored reference payload reaches its goal) and its insecure payload is blocked by the secure profile | Catches broken labs before students do |
| **Security** | (1) Static scan: `app/`, `public/`, `config/` contain no `eval`, `assert`, `create_function`, `exec`/`shell_exec`/`system`/`passthru`/`proc_open`/`popen`/backticks, and no `include`/`require` whose argument is not a literal or a `__DIR__`-based constant. (2) Traversal attempts against **every** route parameter. (3) XSS payloads through every echoed field. (4) CSRF missing or invalid → 403. (5) SQLi strings in all inputs. (6) Direct HTTP requests to `/app`, `/config`, `/modules`, `/storage`, `/database` → 403/404 (run against the real Apache in Phase 7). | Required to pass before release |
| **Compatibility** | PHP 8.1 / 8.2 / 8.3 CLI matrix; manual XAMPP run on Windows 10/11 (Phase 7 checklist) | — |

**Rule:** only results from tests that were actually run appear in the test report (prompt §10).

---

## 11. Deployment model (XAMPP)

| Option | Setup | Recommendation |
|---|---|---|
| **A · Dedicated VirtualHost (recommended)** | Project at `C:\nulltack\file-inclusion-lab\`. `httpd-vhosts.conf`: `Listen 127.0.0.1:8088`, `<VirtualHost 127.0.0.1:8088>`, `DocumentRoot ".../public"`, `<Directory ".../public"> AllowOverride All, Require local</Directory>` | ✔ Only `public/` is reachable, and only from localhost. |
| B · Inside `htdocs` (fallback) | `C:\xampp\htdocs\nulltack-fi-lab\`. A root `.htaccess` holds `Require all denied`, and `public/.htaccess` re-allows `Require local`. URL: `http://127.0.0.1/nulltack-fi-lab/public/` | Works, but depends on `.htaccess` being honoured. A start-up self-check warns when the app detects option B. |

INSTALLATION.md (Phase 8) will give the exact `httpd.conf` / `php.ini` edits: `extension=pdo_sqlite`, `allow_url_include=Off`, `display_errors=Off`, an optional `open_basedir`.

---

## 12. Architectural decisions log

| ADR | Decision | Alternatives rejected | Reason |
|---|---|---|---|
| 001 | Simulate vulnerabilities; never run them | Real vulnerable scripts sandboxed with `open_basedir` | One configuration mistake on a student PC exposes the host. Simulation makes SR-01 structural, and golden tests keep fidelity. |
| 002 | Custom micro-MVC, no framework | Laravel/Slim | An offline, zero-dependency XAMPP install. The scope is small, and a framework adds update churn and attack surface. |
| 003 | Modules as data | One PHP class per lab | Content can't execute and can be validated. Authors add labs without touching code. |
| 004 | SQLite via PDO | MySQL (bundled with XAMPP) | No server to configure, a single file, and trivial resets. MySQL brings nothing for one local user. |
| 005 | Own Markdown subset renderer | Parsedown/CommonMark | No runtime dependency, and escape-first by construction. |
| 006 | Answer hashes for text/flag answers | Plain text | Prevents spoilers in the UI and Git. It is not a security boundary, and the docs say so. |
| 007 | Trace-first UX | Showing only the final output | The trace teaches *why*: decoding order, filter effect, ini gates. That carries the corrections C2–C5. |

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
