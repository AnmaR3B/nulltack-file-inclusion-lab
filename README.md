<!-- © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. -->
<div align="center">

<img src="public/assets/images/logo.svg" alt="NullTack" width="72">

# NullTack — File Inclusion Lab

**Hack to Learn. Learn to Defend.**

An intentionally vulnerable, self-hosted training platform for **File Inclusion
& Directory Traversal**, built on PHP 8 + XAMPP. Eight hands-on labs against real
vulnerable endpoints, a capture-the-flag flow, progressive hints, and a final
assessment — then learn to shut every bug down.

</div>

> [!WARNING]
> ### This application is INTENTIONALLY VULNERABLE.
> It contains real, exploitable file-inclusion bugs — including ones that can read
> files on the host and achieve code execution. **Run it only on an isolated local
> machine or a disposable virtual machine.** Never deploy it on a public server, a
> shared host, or any machine that holds real data. It binds to `127.0.0.1` by
> default and refuses non-localhost clients, but that is a convenience, not a
> guarantee. You run it at your own risk.

---

## What you learn

Eight progressive modules, each with theory, a live vulnerable target, a flag to
capture, three graded hints, and the fix:

| # | Module | Technique |
|---|---|---|
| 01 | Intro to LFI | user-controlled `include`, directory traversal |
| 02 | Stream Wrappers | `php://filter` source disclosure |
| 03 | Remote File Inclusion | payload inclusion, `allow_url_include` |
| 04 | Log & Session Poisoning | inclusion → code execution |
| 05 | Traversal & Filters | five filter levels, encoding bypasses |
| 06 | Extensions & Null Bytes | the dead `%00` trick, extension allowlists |
| 07 | Playground | free experimentation |
| 08 | Defense & Mitigation | allowlisting, canonicalisation, hardening |

Every lab teaches **current PHP 8 behaviour**, with "Then vs now" notes where the
classic technique no longer works (null byte fixed in 5.3.4, RFI gated by
`allow_url_include`, single URL-encoding that doesn't beat a `$_GET` filter).

## Screenshots

| Dashboard | Lab page |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Lab](docs/screenshots/lab.png) |

## Architecture

Two zones with a hard boundary between them:

```
Browser (127.0.0.1)
      │
      ▼
┌─────────────────────────────┐     ┌──────────────────────────────┐
│  PLATFORM SHELL (hardened)   │     │  VULNERABLE TARGETS (by design)│
│  public/index.php            │     │  public/vuln/labNN.php         │
│  router · middleware ·       │ ✗   │  real include($_GET[...])      │
│  CSRF · PDO · escaping       │ no  │  planted flags in _labfs/      │
│  progress · hints · scoring  │share│  NO session / DB / middleware  │
└─────────────────────────────┘     └──────────────────────────────┘
```

The shell is securely coded and holds your progress; the `vuln/` endpoints are
deliberately insecure and share nothing with it, so exploiting a lab can never
corrupt the platform. Full detail in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and
[docs/SECURITY_ARCHITECTURE.md](docs/SECURITY_ARCHITECTURE.md).

## Tech stack

- **PHP 8.1+** — custom micro-MVC, **zero runtime dependencies**
- **SQLite** via PDO (prepared statements only)
- **Vanilla HTML/CSS/JS** — no framework, no build step, works offline
- **XAMPP** (Apache) on Windows 10/11; runs equally on the PHP built-in server

## Quick start

```bash
# 1. Put the project somewhere with a short path, e.g. C:\nulltack\file-inclusion-lab
# 2. Create the database and storage
php bin/install.php
# 3. Check your configuration
php bin/doctor.php
# 4a. Fast path — PHP built-in server
php -S 127.0.0.1:8099 -t public
#     open http://127.0.0.1:8099/
# 4b. XAMPP — see docs/INSTALLATION.md for the vhost setup
```

Full Windows + XAMPP walkthrough: **[docs/INSTALLATION.md](docs/INSTALLATION.md)**.

## Testing

Dependency-free, offline:

```bash
php tests/offline.php                               # unit + static security + content
php -S 127.0.0.1:8099 -t public &                   # then, against the running app:
NT_BASE=http://127.0.0.1:8099 php tests/dynamic.php # security + exploit solvability
```

79 automated checks. Latest run and the Windows/XAMPP checklist:
**[docs/TESTING.md](docs/TESTING.md)**.

## Documentation

| Doc | Contents |
|---|---|
| [INSTALLATION.md](docs/INSTALLATION.md) | XAMPP setup, configuration, troubleshooting |
| [LAB_GUIDE.md](docs/LAB_GUIDE.md) | Per-lab walkthroughs, instructor notes, further reading |
| [ARCHITECTURE.md](docs/ARCHITECTURE.md) | Layers, routing, data model, decisions |
| [SECURITY_ARCHITECTURE.md](docs/SECURITY_ARCHITECTURE.md) | Trust boundaries, threats, controls |
| [TESTING.md](docs/TESTING.md) | Test strategy and latest results |
| [REFERENCE_ANALYSIS.md](docs/REFERENCE_ANALYSIS.md) | Source analysis and technical corrections |

## Educational objectives

Understand how file inclusion arises, exploit LFI/RFI, stream wrappers, log and
session poisoning, traversal and filter bypasses; distinguish historical from
current PHP behaviour; and apply reliable fixes — allowlisting, canonicalise-then-
compare, and configuration hardening.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). To report an issue in the **platform
shell** (not in the intentionally vulnerable labs), see [SECURITY.md](SECURITY.md).

## License

© 2026 NullTack. All rights reserved. View-only; redistribution or reuse requires
written permission. See [LICENSE](LICENSE).

<div align="center"><sub>— NullTack | nulltack.com</sub></div>
