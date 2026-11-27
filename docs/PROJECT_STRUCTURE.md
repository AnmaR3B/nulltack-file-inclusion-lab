<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 0.1 · November 2026 · nulltack.com

# PROJECT_STRUCTURE.md
**NullTack File Inclusion Lab — Phase 2 deliverable**

Working copy: `F:\D\Info_sec\Dr_M_B\Jb_Mohammed\14-courses\2-purple team bootcomp (11_july_2025)\2-red_team\wk-6-File Inclusion & Directory Traversal\0-resource and build the labs\app`

---

## 1. Tree

`[web]` = reachable over HTTP. Everything else sits outside the DocumentRoot.

```
app/                                   ← project root (Git repo root)
│
├── public/                        [web] DocumentRoot — the ONLY web-mapped folder
│   ├── index.php                      front controller (the single PHP entry point)
│   ├── .htaccess                      rewrite → index.php, -Indexes, deny dotfiles
│   └── assets/
│       ├── .htaccess                  static types only; PHP engine off
│       ├── css/nulltack.css           design system (brand tokens, components)
│       ├── js/                        app.js · hints.js · terminal.js · codepanel.js · playground.js
│       └── images/                    nulltack.png (logo) · icons.svg
│
├── app/                               application code (PSR-4 namespace NullTack\Lab\)
│   ├── bootstrap.php                  container wiring, error handler, config load
│   ├── Http/                          Kernel · Router · Request · Response
│   ├── Middleware/                    LocalhostOnly · SecurityHeaders · Session · Csrf
│   ├── Controllers/                   Dashboard · Module · Task · Hint · Playground ·
│   │                                  Assessment · Profile · Reset
│   ├── Services/                      ModuleCatalog · ProgressService · HintService ·
│   │                                  AnswerValidator · AssessmentService ·
│   │                                  PlaygroundService · MarkdownRenderer · Translator
│   ├── Repositories/                  Database (PDO factory) · ProfileRepository ·
│   │                                  ProgressRepository · AttemptRepository ·
│   │                                  HintRepository · PlaygroundRepository ·
│   │                                  AssessmentRepository · ContentRepository
│   ├── Simulation/                    ★ pure, no I/O (see ARCHITECTURE §7)
│   │   ├── VirtualFilesystem.php · VfsNode.php
│   │   ├── PathModel/                 PathModel (interface) · LinuxPath · WindowsPath
│   │   ├── DecodePipeline.php
│   │   ├── Filters/                   FilterInterface + one class per filter ID
│   │   ├── Wrappers/                  PhpFilterWrapper · DataWrapper · UrlWrapper · UnavailableWrapper
│   │   ├── IniProfile.php · SimulationProfile.php
│   │   ├── VulnerableResolver.php
│   │   └── SimulationResult.php · TraceStep.php · Outcome.php (enum)
│   ├── Validators/                    InputValidator · ModuleSchemaValidator · ProfileNameValidator
│   ├── Support/                       SafePath · Csrf token store · Flash · Escaper (e(), attr())
│   └── Views/                         layout.php · partials/ · pages/ (fixed templates)
│
├── config/
│   ├── app.php                        env, debug, hint penalties, session settings, paths
│   ├── database.php                   SQLite path (storage/database/lab.sqlite)
│   ├── routes.php                     static route table with typed params
│   └── modules.php                    the catalogue allowlist ['01' … '08']
│
├── modules/                           content as DATA — no executable PHP
│   ├── lab01/ … lab08/
│   │   ├── module.json                metadata, tasks, hints, validation rules
│   │   ├── sim.json                   simulation profiles for this lab
│   │   ├── fixtures/vfs.json          virtual filesystem (fake /etc, fake C:\ …)
│   │   ├── fixtures/remote.json       (lab03/07) fake URL → content map for modelled RFI
│   │   └── content/en/*.md            theory, demo, implications, mitigation
│   └── schema/module.schema.json      JSON Schema every module must satisfy
│
├── assessment/
│   └── bank.json                      final-assessment question bank (≈30)
│
├── lang/
│   └── en.php                         UI strings, prompt/hint keys
│
├── database/
│   ├── schema.sql                     v1 DDL (validated, Phase 2)
│   ├── migrations/                    0001_init.sql, …
│   └── seeds.sql                      default profile + settings
│
├── bin/
│   ├── install.php                    creates storage dirs, applies migrations, runs doctor
│   └── doctor.php                     configuration self-check (C-CFG-1)
│
├── storage/                           runtime state — git-ignored except .gitkeep
│   ├── database/lab.sqlite
│   ├── sessions/
│   └── logs/app.log
│
├── tests/
│   ├── Unit/                          Simulation, Validators, Support, Services
│   ├── Golden/                        simulator vs real PHP (CLI sandbox only)
│   ├── Integration/                   kernel-level request tests, in-memory SQLite
│   ├── Content/                       module schema, keys, solvability, secure-profile blocks
│   ├── Security/                      static sink scan, route fuzz, XSS, CSRF, SQLi corpora
│   └── bootstrap.php
│
├── docs/
│   ├── REFERENCE_ANALYSIS.md · REQUIREMENTS.md            (Phase 1)
│   ├── ARCHITECTURE.md · SECURITY_ARCHITECTURE.md · PROJECT_STRUCTURE.md   (Phase 2)
│   ├── DESIGN.md                                          (Phase 3)
│   ├── INSTALLATION.md · LAB_GUIDE.md · TESTING.md        (Phases 7–8)
│   └── screenshots/
│
├── .htaccess                          "Require all denied" (protects deployment option B)
├── .gitignore                         storage/*, vendor/, .env, *.sqlite, .idea/, .vscode/
├── .editorconfig
├── composer.json                      require: php >=8.1, ext-pdo_sqlite; require-dev: phpunit
├── phpunit.xml
├── LICENSE                            © NullTack, all rights reserved, view-only
├── README.md
└── CHANGELOG.md
```

---

## 2. Changes from the suggested structure (prompt §8), with justification

| Change | Why |
|---|---|
| **Added** `app/Simulation/` as its own layer | It is the security boundary in code form (SECURITY_ARCHITECTURE TB-3). Keeping it apart from `Services/` lets the static scan apply a stricter rule set to it. |
| `modules/labNN/` holds **JSON + Markdown**, not PHP | Content cannot execute, can be schema-validated, and can be edited without touching code (ADR-003). |
| **Removed** `resources/training_files`, `simulated_logs`, `examples` | They are replaced by per-module `fixtures/vfs.json`. Training files are virtual, so no real "fake secrets" sit on disk next to the app. |
| **Added** `app/Views/`, `app/Support/`, `lang/`, `assessment/`, `bin/` | Required for templates, the escaping and path helpers, i18n (Q3), the question bank, and install/doctor scripts. |
| `storage/` split into `database/`, `sessions/`, `logs/` | Each is git-ignored. Sessions are kept out of `C:\xampp\tmp`, which is a known LFI target (C12). |
| **Added** `tests/Golden/` and `tests/Content/` | Fidelity to real PHP (CO-03) and solvability of every lab. |
| **Added** `REQUIREMENTS.md`, `PROJECT_STRUCTURE.md`, `DESIGN.md` to `docs/` | Phase deliverables named in prompt §13. |
| `SECURITY.md` → `SECURITY_ARCHITECTURE.md` | Uses the name prompt §7 asks for. A short root `SECURITY.md` (how to report issues) is added at release for GitHub convention. |

---

## 3. Naming conventions

| Item | Convention | Example |
|---|---|---|
| PHP classes | PascalCase, one class per file, PSR-4 `NullTack\Lab\…` | `NullTack\Lab\Simulation\VulnerableResolver` |
| Methods / variables | camelCase | `resolvePath()` |
| Constants / enum cases | UPPER_SNAKE / PascalCase | `MAX_INPUT_BYTES`, `Outcome::WouldExecute` |
| DB tables / columns | snake_case, plural tables | `task_progress.hints_used` |
| Module IDs | two digits | `05` |
| Task IDs | `t` + number | `t2` |
| Translation keys | `lab05.t2.h1`, `ui.sidebar.progress` | — |
| CSS | `nt-` prefixed BEM | `.nt-sidebar__item--done` |
| JS files | kebab/lower, ES modules | `terminal.js` |
| Flags | `NT{lowercase_words}` | `NT{filters_are_not_allowlists}` |

**Every source file** starts with the NullTack header (BR-01) in its own comment syntax, and **every page** carries the author meta and the footer (BR-02).

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
