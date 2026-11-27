<!--
© 2026 NullTack — nulltack.com
For authorised use only. See LICENSE.
-->
> **NullTack** · *Hack to Learn. Learn to Defend.*
> © 2026 NullTack — All Rights Reserved · Version 0.1 · November 2026 · nulltack.com

# DESIGN.md
**NullTack File Inclusion Lab — Phase 3 deliverable (UI/UX)**

Screenshots: `docs/screenshots/dashboard.png`, `lab.png`, `lab_challenge.png`
Live mockup: `mockup/dashboard.html`, `mockup/lab.html` (static, brand-accurate; it becomes the Phase 4 view skeleton)

---

## 0. Architecture change this phase is built on (reversing ADR-001)

You asked for the app to be **genuinely vulnerable** and published on GitHub for students to download. That reverses the Phase 2 decision to simulate everything. The new model (the DVWA / bWAPP pattern) splits the app into two zones, and the UI makes the boundary visible.

| Zone | Secure? | What it is | In the UI |
|---|---|---|---|
| **Platform shell** | **Yes, hardened** | Dashboard, navigation, theory, progress, hints, scoring, assessment. PDO, CSRF, output encoding. A student cannot corrupt it by exploiting a lab. | Everything with the navy/white chrome |
| **Vulnerable targets** | **No, deliberately** | Real PHP endpoints under `vuln/` (`include($_GET['page'])`, real `php://filter`, real log/session files). Students aim real payloads at real PHP. | The red-bordered **Live target** console, marked `VULNERABLE` |

Flags (`NT{…}`) bridge the two: you exploit the vulnerable zone to read a planted flag, then submit it to the secure shell for scoring.

**Safety, shown in the UI (standard practice for intentionally-vulnerable apps):**
- A red top banner on every vulnerable page: *run only on an isolated machine or VM*.
- The target is bound to `127.0.0.1`; a runtime check turns the banner darker and louder if it detects a non-loopback bind.
- The README and LICENSE repeat the warning for GitHub visitors.

This supersedes ADR-001 in ARCHITECTURE.md and SR-01 in REQUIREMENTS.md. I will patch those two documents to match (see §9). SR-02 and SR-04 onward (shell hardening, localhost binding, CSRF, escaping) **remain in force** — they protect the shell, not the intentionally vulnerable targets.

---

## 1. Design principles

1. **The hack is the content.** The vulnerable console is the centre of a lab page, not an afterthought. Theory is above it; the challenge is below it.
2. **Make danger obvious.** Vulnerable surfaces are visually quarantined: a red banner, a `VULNERABLE` tag, a dark terminal frame. The student always knows which zone they are in.
3. **Teach why, not just what.** Every lab carries an **Attack trace** (right panel) and a **Then-vs-now** callout tying the technique to real PHP 8 behaviour.
4. **Restraint.** No decorative animation. Orange is a signal colour (progress, actions, the current item), not decoration.
5. **Works for beginners.** One primary action per screen, progressive hints with a visible cost, plain language.
6. **Offline and dependency-free.** System fonts, one CSS file, vanilla JS. Nothing is fetched from a CDN.

---

## 2. Brand system (applied from the NullTack standard)

| Token | Value | Use |
|---|---|---|
| `--nt-navy` | `#0D1B3E` | Sidebar, hero, headings |
| `--nt-orange` | `#FF8C00` | Active item, CTA, progress, H-rules, flag highlight |
| `--nt-bg` | `#F4F6FB` | App background |
| `--nt-surface` | `#FFFFFF` | Cards, sections |
| `--nt-ink` / `--nt-muted` | `#111827` / `#6B7280` | Body / secondary text |
| `--nt-code-bg` | `#1E293B` | Code blocks (orange left border) |
| `--nt-danger` | `#DC2626` | `VULNERABLE` tag, warning banner |
| Fonts | Segoe UI (UI), Courier New (code/console) | Both are local on Windows — no webfont (BR-05, SR-15) |

Contrast was chosen to meet WCAG AA. Orange is used as text **only** on navy or near-black (the logo wordmark, the hero kicker), never as body text on white, where it fails AA. On white it appears as fills, borders and pills instead.

**Logo.** The mockups use an SVG placeholder of the NullTack mark (orange trapezoid over two hexagons on navy). When you send `nulltack.png`, it drops into `public/assets/images/` and replaces the placeholder with no layout change.

---

## 3. Screens

### 3.1 Dashboard (`dashboard.png`)
- **Sidebar (280 px, navy):** logo + wordmark, tagline, grouped nav (Course / Labs / Assess) with per-lab completion ticks (green ● done, orange ◐ in progress, hollow ○ to-do), and a course progress bar pinned to the bottom.
- **Hero:** navy gradient card, orange kicker "NULLTACK TRAINING LAB", the course title, and a one-paragraph pitch that names the `NT{}` flag goal.
- **Module grid:** responsive cards (min 270 px), each with a mono lab number, title, one-line summary, a difficulty pill (green/orange/red), a status badge (Completed / In progress / Available / Locked), and a thin completion bar.

### 3.2 Lab page (`lab.png`, `lab_challenge.png`)
Three columns: sidebar / content / info panel. Top to bottom in the content column:
1. **Red safety banner** (vulnerable pages only).
2. **Header:** breadcrumb, difficulty pill, estimated time, title, one-line summary.
3. **Learning objectives** card.
4. **Theory** card: prose + a code block showing the actual vulnerable line, plus a Then-vs-now callout.
5. **Live target** card — the console (see §4), tagged `VULNERABLE`.
6. **Challenge** card: the task, the flag input, Submit / Reset, and a success/again feedback strip.
7. **Hints** card: three stacked `<details>` accordions, each showing its score cost (−10 / −20 / −30 %).

**Right info panel (300 px):** current task status and score, the **Attack trace** (the payload broken into steps), and related-concept links that point forward (e.g. to Lab 03 and Lab 08).

### 3.3 Playground (Lab 07) — design
Same shell. The console gets an editable URL/payload field, a **vulnerability-profile** selector (which filter the target applies) and a **Linux / Windows** path toggle. A history strip lists the last runs (input → outcome). No flag; it is free exploration with a Reset.

### 3.4 Assessment — design
The shell with a single centred card: progress (Q 7 / 30), the question (with a code or log exhibit for scenario items), options, Previous / Next, and a Finish button. The result screen shows the total, a per-module bar breakdown, and expandable review with explanations.

---

## 4. The vulnerable console (signature component)

```
┌───────────────────────────────────────────────── VULNERABLE ┐
│ ● ● ●   http://127.0.0.1:8088/vuln/lab02.php?page=php://filter… │  ← URL bar, payload in orange
├──────────────────────────────────────────────────────────────┤
│ PD9waHAK...base64...Cj8+                                       │  ← real target response
└──────────────────────────────────────────────────────────────┘
```
- A dark terminal frame (traffic-light dots) that reads as "this is the exploit surface", clearly distinct from the white theory cards.
- The **URL bar shows the real request**, with the payload portion highlighted in orange, so students read the exact syntax.
- The **output pane shows the real server response**. Captured flags render in amber.
- In labs and the playground, the payload field is editable and submits via POST (keeping payloads out of the browser history and server logs of the shell); the shell then displays the target's response. Everything the console shows is escaped with `textContent` before display, so a payload containing `<script>` cannot run inside the shell chrome (the lesson is in the *target*, not the shell).

---

## 5. Component inventory (all in `assets/nulltack.css`)
Sidebar + nav (with ticks), progress bar/ring, hero, module card, difficulty pill, status badge, section card with orange rule, code block, **vulnerable console**, attack-trace list, hint accordion with cost, answer form (input + primary/ghost buttons), feedback strip (ok/again), Then-vs-now and warning callouts, right-panel blocks, footer. One stylesheet, custom properties for every brand token, BEM-ish `nt-` naming.

---

## 6. Responsive behaviour
| Width | Layout |
|---|---|
| ≥ 1280 px | Full 3-column lab view |
| 1024–1279 | Right panel moves under the content |
| 768–1023 | Sidebar collapses to a top drawer (hamburger); cards go two-up |
| < 768 | Single column; console scrolls horizontally; cards one-up |

The console and code blocks scroll horizontally rather than wrapping, so payloads stay readable.

---

## 7. Accessibility
Semantic landmarks (`<aside>`, `<nav>`, `<main>`); orange focus ring on every interactive element; status conveyed by icon + text + colour, never colour alone; `aria-live` on the feedback strip; AA contrast throughout. Hints are real `<details>` so they work without JS and are keyboard-operable.

---

## 8. Front-end implementation notes (for Phase 4)
- The mockup HTML is the view skeleton. Static markup becomes `app/Views/` templates with `e()` escaping on every dynamic value.
- JS stays under 100 KB, no framework, ES modules: `app.js` (fetch + CSRF), `console.js` (submits payloads to the vulnerable target and renders the response + trace), `hints.js`, `codepanel.js`, `playground.js`. **No inline scripts** (CSP `script-src 'self'`).
- The vulnerable target pages under `vuln/` are plain PHP and share only the CSS, not the shell's security middleware — that is the point.

---

## 9. Follow-up to Phase 2 (will patch after your OK on the design)
| Doc | Change |
|---|---|
| ARCHITECTURE.md | ADR-001 reversed: real vulnerable `vuln/` zone replaces the simulation engine; the simulator is demoted to an optional "safe demo" mode for Lab 07. Routes gain the `vuln/*` target pages. |
| SECURITY_ARCHITECTURE.md | New trust boundary: the `vuln/` zone is **untrusted by design**. Add the isolation story (localhost bind, VM-only warning, shell/target separation) and the GitHub-release warnings. Shell controls (SR-02, 04, 06–15) unchanged. |
| REQUIREMENTS.md | SR-01 reframed: the *shell* never executes student input; the *targets* intentionally do. Add FR for the live console and the safety banner. |

---
This document is intended for authorised NullTack students and instructors only.
Redistribution without written permission is prohibited.
© 2026 NullTack. All rights reserved. nulltack.com
