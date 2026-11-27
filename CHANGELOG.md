<!-- © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. -->
# Changelog

All notable changes to the NullTack File Inclusion Lab. Format based on
Keep a Changelog; this project uses a simple phased history.

## [1.0.0] — 2026-11-25
First complete release: eight working labs, scoring, assessment, tests, docs.

### Added
- **Platform shell** — front controller, typed router, middleware
  (localhost-only, security headers, hardened sessions, CSRF), PDO/SQLite,
  escape-first views, service container; `bin/install.php` and `bin/doctor.php`.
- **Eight vulnerable labs** under `public/vuln/` (LFI, stream wrappers, RFI, log
  & session poisoning, traversal/filters, extensions/null-byte, playground,
  defense), with planted `NT{...}` flags and a self-seeding lab filesystem.
- **Live console** that sends payloads to the real targets and shows responses.
- **Scoring** — flag/text/multi/line answer validation (never by execution),
  three progressive hints with score penalties, per-profile progress, per-lab
  and full reset.
- **Final assessment** — 30 questions across all modules, graded with a
  per-module breakdown and review.
- **Lab 08** — interactive vulnerable-vs-fixed remediation task.
- **Original content** — theory for all eight modules with "Then vs now"
  corrections for PHP 8.
- **Tests** — dependency-free offline suite (58 checks) and dynamic HTTP suite
  (21 checks): unit, static security scan, content integrity, shell hardening,
  and exploit solvability.
- **Docs** — README, INSTALLATION, LAB_GUIDE, ARCHITECTURE,
  SECURITY_ARCHITECTURE, PROJECT_STRUCTURE, DESIGN, TESTING, REFERENCE_ANALYSIS,
  REQUIREMENTS; LICENSE, SECURITY, CONTRIBUTING.

### Security notes
- The shell and the `vuln/` targets share no session, database handle, or
  middleware. Exploiting a lab cannot reach shell internals.
- Verified corrections vs common course material: null byte fixed in PHP 5.3.4;
  RFI/`data://` gated by `allow_url_include` (off by default, deprecated);
  `string.strip_tags`/mcrypt filters removed; single URL-encoding does not beat a
  `$_GET` filter; `realpath()` returns false for missing files.

### Known / accepted
- Labs 01, 04 and 07 can read real host files and Lab 04 yields real code
  execution — intended, contained by the localhost bind and VM-only guidance.
- Windows/XAMPP verification matrix is pending on the target (see TESTING.md §6).

## Development phases
- Phase 1 — reference analysis & requirements
- Phase 2 — architecture, security architecture, DB schema
- Phase 3 — UI/UX design & brand system
- Phase 4 — secure platform core
- Phase 5 — eight vulnerable labs, console, scoring
- Phase 6 — assessment, Lab 08, playground, reset
- Phase 7 — test suite & security QA
- Phase 8 — documentation & release
