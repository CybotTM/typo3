# Where it leads — forge #106696 request-aware base variants (buildout)

**Still a sketch on a fork (TYPO3 Core goes through Gerrit), but now an actually
working, test-backed implementation of the site-level fix** — built out from the
earlier plumbing-only skeleton to show where the "proper" approach leads.

## The design that emerged (refinement of the A+C hybrid)

The design review sized this at L→XL (~450–700 LOC) assuming base resolution had
to be ripped out of the `Site` constructor. Building it out revealed a **smaller,
safer** shape:

- **Keep canonical resolution eager** in the constructor, but resolve it with a
  `RequestWrapper(null)` context. Environment-based variants (`applicationContext`,
  `getenv`, …) still apply; request-dependent ones (`ip()`) evaluate to `false`
  **instead of throwing**. This alone removes the `#1686745105` crash and is
  request-agnostic / cache-safe. `getCanonicalBase()` exposes it.
- **Layer request-awareness lazily on top.** `getBase()` resolves against the
  request published by the `SiteResolver` middleware through `CurrentRequestHolder`
  (memoized per request), so `ip()` takes effect for **presentation**.
- **Identification stays canonical.** `SiteMatcher` builds its route collection
  from `getCanonicalBase()`, so which site/base matches a request never depends on
  the request itself (no chicken-and-egg).

## What is implemented (working, `php -l` + tests green)

| File | Change | LOC |
|------|--------|-----|
| `core/Classes/Http/CurrentRequestHolder.php` | NEW — request holder + per-request memo + save/restore | ~89 |
| `core/Classes/Site/Entity/Site.php` | store rawBase + baseVariants; eager canonical (RequestWrapper(null)); lazy request-aware `getBase()`; `getCanonicalBase()`; `resolveBaseWithVariants(?request)` | ~+84/−10 |
| `core/Classes/Site/Entity/SiteInterface.php` | add `getCanonicalBase()` | ~+11 |
| `core/Classes/Site/Entity/NullSite.php` | `getCanonicalBase()` → `getBase()` | ~+5 |
| `core/Classes/Routing/SiteMatcher.php` | identification uses `getCanonicalBase()` | ~+5/−1 |
| `core/Configuration/Services.yaml` | register holder (public) | ~+5 |
| `frontend/Classes/Middleware/SiteResolver.php` | publish request into holder (try/finally) | ~+17 |
| `core/Tests/Functional/Site/Entity/SiteTest.php` | 4 tests: ip() match / no-match / no-request / canonical-ignores-request | ~+71 |

**Total ≈ 8 files, +277 / −10** (production +206/−10, tests +71). That is the
**reduced "site base only" scope** the review identified — landing at ~M, not XL,
because canonical resolution is kept rather than removed.

## Deliberately out of scope (and why) — the remaining surgery

- **Per-language (`SiteLanguage`) request-aware variants.** `SiteLanguage` still
  holds a construction-time base (resolved canonically). Making per-language `ip()`
  variants request-aware requires `SiteLanguage` to resolve lazily and derive from
  the request-aware *site* base — the "XL pull". The flagship bug (#106696) is a
  **site** base variant, which is covered.
- **Backend / CLI holder population — intentionally NOT done.** Publishing the BE
  request into the holder would resolve FE `ip()` variants against the **admin's
  IP**, which is wrong. BE/CLI therefore keep the canonical base. This is a real
  scoping decision, not an omission.
- **`getCanonicalBase()` is a new `SiteInterface` method** → BC break for
  third-party `SiteInterface` implementers; a real patch needs a compat path
  (default method / interface versioning).
- **Memoization** lives in the holder (keyed per request), never on the serialized
  `Site` — but a real patch should also cover sub-request save/restore for the
  admin-panel preview path.

## Size bands (updated with the real number)

| Option | Files | LOC | Status |
|--------|-------|-----|--------|
| Naive fix (`#1`) | 2 | +45/−1 | broken (silent no-op) |
| Docs PR (`#6651`) | 1–2 | ~30–80 prose | recommended, shipped |
| **This buildout (site-level, working)** | **8** | **+277/−10** | **green** (see tests below) |
| Full (adds per-language + BE + compat) | ~11 | ~450–700 | not built (XL) |

## Tests

- `core/Tests/Functional/Site/Entity/SiteTest`: **OK (6 tests, 8 assertions)** —
  ip() variant resolves via `getBase()` when a request is published; default base
  when it does not match; no throw when no request; `getCanonicalBase()` ignores
  the request.
- `core/Tests/Unit/Site` + `core/Tests/Unit/Routing`: **OK (129 tests, 239
  assertions)** — no regression.
- `frontend/Tests/Functional/SiteHandling`: **2510 tests, 3256 assertions,
  SUCCESS** (26 skipped) — the full routing/site-identification integration suite
  is unaffected by switching identification to `getCanonicalBase()`.

## Verdict (unchanged)

The buildout shows the site-level fix is **more tractable than feared (~M, ~277
LOC)** once canonical resolution is kept and request-awareness is layered on. But
it still adds a request-scoped concept and a new interface method to the two most
central site value objects, for a capability the ecosystem already covers
(`b13/host-variants`). **Recommendation remains: ship the docs PR (#6651); pursue
this only if maintainers mandate request-dependent base variants in core** — at
which point this branch is a realistic starting point for the site-level tier.
