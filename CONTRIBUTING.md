<!-- © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. -->
# Contributing to NullTack File Inclusion Lab

Thanks for your interest. This is a NullTack educational project under an
all-rights-reserved license (see [LICENSE](LICENSE)); contributions are accepted
at the maintainers' discretion and are assigned to NullTack.

## Ground rules

- **Keep the two zones separate.** The platform shell (`app/`, `config/`,
  `public/index.php`) must stay securely coded — no `eval`/`exec`/`system`, no
  `include` of user input, prepared statements only, escape on output. The
  intentionally vulnerable code lives **only** under `public/vuln/`.
- **No runtime dependencies.** The app must run on plain PHP 8.1+ with XAMPP,
  offline. Composer is dev-only (tests).
- **Every source file** starts with the NullTack copyright header; every page
  carries the author meta and footer.
- **Content is original.** Do not paste text, code, or images from third-party
  courses. Credit sources under "Further reading" in `docs/LAB_GUIDE.md`.

## Before you open a PR

1. `php tests/offline.php` — must pass (unit + static security + content).
2. Start the app and run `NT_BASE=... php tests/dynamic.php` — must pass.
3. New or changed labs: add the solvability check to `tests/dynamic.php` and the
   content check in `tests/offline.php`.
4. Update the relevant doc in `docs/` and add a `CHANGELOG.md` entry.

## Adding a lab

A lab is **data**, not code: create `modules/labNN/` with `module.json`
(metadata, task, flag hash, 3 hints), `content/en/02-theory.md`, and — if it
needs a target — a new `public/vuln/labNN.php` plus planted files seeded in
`public/vuln/_lab.php`. Register the id in `config/modules.php`.

— NullTack | nulltack.com
