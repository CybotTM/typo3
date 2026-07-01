# SKETCH / SIZING ONLY — forge #106696 "proper" core fix

**This branch is a size-estimation sketch, not a mergeable patch, and would not be
submitted upstream (TYPO3 Core goes through Gerrit, not GitHub PRs).**

It exists to make the *size* of a correct request-time base-variant fix tangible,
as the alternative to:

- the **naive fix** (draft `CybotTM/typo3#1`): 2 files, **+45 / −1** — proven
  non-working (`$GLOBALS['TYPO3_REQUEST']` is null when sites are resolved in the
  `SiteResolver` middleware, so `ip()` silently returns `false`), and
- the **docs PR** (`TYPO3-Documentation/TYPO3CMS-Reference-CoreApi#6651`):
  ~1–2 files, ~30–80 lines of prose, backportable, zero blast radius.

## Verdict (from the design review): NO-GO on a core code fix

A correct fix requires moving base-variant resolution out of the request-less
`Site` constructor and making the base **request-scoped** at read time — changing
the lifecycle of `Site` and `SiteLanguage`, the two most-depended-on site value
objects (≈37 `getBase()` call sites across ≈24 files, several of them
routing-critical). The ecosystem already solves request/host-dependent bases via
a custom `ExpressionLanguageProvider` (`b13/host-variants`), which is what the
docs PR recommends. This capability belongs in **ecosystem + docs**, not core —
unless the maintainers explicitly mandate it.

## What this skeleton actually contains (the "new plumbing" tier — real, compiling)

| File | Status | LOC |
|------|--------|-----|
| `typo3/sysext/core/Classes/Http/CurrentRequestHolder.php` | **NEW, implemented** | ~50 |
| `typo3/sysext/core/Configuration/Services.yaml` | **implemented** (register, public) | ~5 |
| `typo3/sysext/frontend/Classes/Middleware/SiteResolver.php` | **implemented** (populate holder, save/restore) | ~15 |

These compile (`php -l` clean) but do **nothing on their own**: the holder is
populated and never read, because the consuming surgery below is deliberately
**not** applied (it is the large, risky part being sized).

## What a correct fix additionally needs (NOT applied here — the sized surgery)

| File | Change | Est. LOC |
|------|--------|---------|
| `core/Classes/Site/Entity/Site.php` | Stop eager base resolve in ctor (L130-134) and eager language-base build (L137-169); store raw base + `baseVariants`; resolve lazily in `getBase()` against `CurrentRequestHolder`; `resolveBaseWithVariants(?ServerRequestInterface)` | ~100–150 |
| `core/Classes/Site/Entity/SiteLanguage.php` | `getBase()` becomes lazy; ctor stores raw base + variants (per-language variants are request-dependent too, and language base derives from the resolved site base) | ~40–70 |
| `core/Classes/Routing/SiteMatcher.php` | Route collection must build from the **canonical** (construction-time) base so site *identification* stays request-independent while *presentation* becomes request-aware | ~0–15 |
| `backend/Classes/Middleware/SiteResolver.php` | Populate the holder for the BE request | ~10 |
| `adminpanel/Classes/Controller/MainController.php` | Mirror its existing `$GLOBALS['TYPO3_REQUEST']` swap (L88/L149) on the holder for preview/sub-requests | ~5 |
| `core/Tests/{Unit,Functional}/Site/...` | Real FE-request functional test (ip()-based variant reaching link generation), holder save/restore, no-request fallback, X-Forwarded-For, `devIP` special case | ~200–320 |
| `core/Documentation/Changelog/main/*.rst` | Document request-scoped presentation base; identification stays canonical | ~30 |

## Size bands

| Option | Files | LOC | Backport | Risk |
|--------|-------|-----|----------|------|
| Naive fix (`#1`) | 2 | +45/−1 | — | broken (silent no-op) |
| Docs PR (`#6651`) | 1–2 | ~30–80 prose | 13.4 ✓ | none |
| **Correct fix (A+C hybrid)** | **~10–11** | **~450–700** (prod ~250–380, tests ~200–320) | main-only | Site/SiteLanguage lifecycle, identification-vs-presentation split, serialization, cache coherence |
| Reduced (site base only, drop per-language) | ~5–6 | ~250 | main-only | partial fix |

≈ **10–15× the naive fix's LOC**, main-only, with real BC/identity/cache-coherence
risk across site identification, TypoLink, redirects, hreflang and CSP — for a
capability the ecosystem already covers. Hence: document (PR #6651), delegate to a
custom provider, and only escalate to this if core mandates the feature.
