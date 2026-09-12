# TODO Improvements

### Bump league/commonmark past its DoS/filter-bypass advisories
- **Category:** Dependency
- **What:** `composer audit` currently exits non-zero (fails) — `league/commonmark` (pulled in transitively via `laravel/framework`) is on a version affected by 4 published advisories: 3 high-severity DoS (duplicate footnote definitions, adjacent inline attribute blocks, quadratic-time parsing — GHSA-jfm3-95jq-q3rf, GHSA-g2gp-3wwq-f4ph, GHSA-2q4p-g7hv-5rgv / CVE-2026-71488) and 1 medium unsafe-link filter bypass (GHSA-29pj-957v-52mc / CVE-2026-71478). All are fixed in `league/commonmark` >=2.9.0.
- **Where:** `composer.lock` (transitive dep of `laravel/framework` v13.19.0); CI's "Dependency audit" step (`.github/workflows/ci.yml`, `composer audit`) is failing on this right now.
- **Why:** Not applied directly — this template's improvement policy excludes dependency upgrades, and `league/commonmark` isn't a direct `composer.json` requirement, so bumping it means either waiting on a `laravel/framework` point release that tightens the constraint or running `composer update league/commonmark --with-all-dependencies` against the current lock file, either of which needs a deliberate decision + CI run rather than a silent template edit.
- **Risk:** Low (patch-level bump of a Markdown rendering library not used in any request/response path of this API-only template — likely only reachable via Laravel's own internals, if at all), but touches `composer.lock` broadly enough to warrant a dedicated PR and a green CI run rather than bundling with unrelated changes.
- **Effort:** Low
