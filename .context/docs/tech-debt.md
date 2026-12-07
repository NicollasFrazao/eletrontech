---
type: doc
name: tech-debt
description: Known gaps of the foundation, each with its issue or the phase that closes it
category: reference
generated: 2026-11-02
status: filled
scaffoldVersion: "2.0.0"
---

# Technical debt

Every entry names the issue or phase that closes it. Deferred work in code is a `TODO(#N)` that
points here or to the issue.

| Item | Why it is still open | Closes in |
| --- | --- | --- |
| `DatabaseSeeder` seeds nothing | The tools and packages are reference data, inserted by a migration (ADR 0006); there is no demo data yet | when demo data is needed |
| The shop does not show a package's price and days, and nothing is charged | The admin panel sets them (ADR 0010); showing and charging them is payment's work | #20 |
| The Draw package and the floor-plan editor tool are not in the catalogue | A package whose only tool does not exist yet would sell nothing | #9 |
| The home page is a placeholder without Vite assets; the service worker is registered by the static `public/register-sw.js` | The interface is designed in E9 | #12 |
| The floor-plan editor's drawing (`resources/js/project-editor.js`, Konva.js) has no automated test in a browser; the house fixture and the rescaling are checked by hand | CI runs no browser and does not build assets, so the page tests render without Vite (ADR 0014) | to be decided, with the browser test of the service worker |
| The floor-plan editor only draws the saved plan; adding, moving and removing elements and undo are not on the page yet | The editor lands in two sub-issues of #105, in order | #105 |
| The service worker (`public/sw.js`) has no automated test in a browser; installability and an offline reload are checked by hand in the dev tools | CI runs no browser, and adding one is a job of its own | to be decided (raised in the #101 pull request) |
| No mutation testing | The calculators exist (E2) and are what it would protect; adding Infection to CI costs a job of several minutes, so it waits for a decision | to be decided (raised in the E2 pull request) |
| `docker compose up` serves with `php artisan serve` | Enough for development; a production image (FPM or FrankenPHP) is part of the release | #13 |
| `minimatch` is forced to 11 through `overrides` in `package.json` | ESLint 10 and `eslint-plugin-sonarjs` ask for `^10`, and GHSA-g3hv-75wg-m249 is fixed only in 11.0.1 | when both accept `minimatch` 11 |
| Nine quantity methods carry a method-level `@api`: `Quantity::of()`, `rounded()`, `isEqualTo()`; `Unit::isEqualTo()`; `Precision::decimalPlaces()`; `Power::dividedByPowerFactor()`; `Capacitance::timesVoltage()`; `Charge::toCoulombs()`, `dividedByCapacitance()` | No calculator calls them and the dead-code detector does not count test usages; E3 removed the tags of the nine its calculators call. Remove each tag when the interface uses the method, or delete the method | #12 |
| Unit names on the converter page are English, built by the domain (`kilowatt`), and the page has only English strings (`lang/en/unit-converter.php`) | The Portuguese interface and its translations are designed with the rest of the UI | #12 |
| The file manager has no rename or move, and the events no month grid | Not in E7's checklist; the plain list of a month and the folder view are enough until the interface | #12 |
| The email of an account cannot be changed | A new address needs its own confirmation before it replaces the old one; E4 changes the name and the phone only | to be decided (raised in the E4 pull request) |
| The account, shop and licence pages are English only and barely styled (`lang/en/accounts.php`, `lang/en/shop.php`) | The interface and its Portuguese translation are designed with the rest of the UI | #12 |
| An account closed by its deadline is closed only when someone signs in to it or signs up with its email or CPF; until then its data stays | Closing needs no scheduler this way | #11, if the admin panel needs closed accounts listed on time (a scheduled command) |
| Making an account an administrator has no screen: `users.role` is set in the database (ADR 0008) | The user management of #57 edits the personal details only, as its issue asks | #11 |
| A session open when an administrator deactivates or deletes an account is not ended by it; the activity log does not say which administrator acted (ADR 0009) | Ending another person's sessions needs the session store at the domain's reach; the log has one account per entry | #11 |
| The schema of `area-and-perimeter` and `surface-area-and-volume` lists every dimension as optional; which ones a shape reads is in the shape's code, not in the schema | A form that shows only the chosen shape's fields needs that mapping; it is designed with the pages | #12 |
| A calculation on the calculator page answers the POST with the page itself, without a Post/Redirect/Get; refreshing the result sends the form again and records a second tool use | Acceptable for a calculator; redirecting means flashing the result and the typed values to `tools.calculators.show` | to be decided, if the usage counts need it (raised in the #65 pull request) |
| The mobile spirit level (`Nível`, 2015) is not ported: it reads the device's tilt sensor in the browser and computes nothing | It is a client-side page, not a calculator; whether v2 keeps it is decided with the interface | #12 (to be decided) |
| The utilisation factors of `LuminaireTables` are the 2015 table, whose luminaire is not named; its 80/30/10 column is not monotonic (at K = 1.5 it is above 80/50/10) | Kept as the 2015 values until the source table is found or a luminaire's own table replaces it | to be decided (raised in the E2 pull request) |
| `composer audit` reports abandoned packages instead of failing (`config.audit.abandoned: report`) | `symplify/rule-doc-generator-contracts`, abandoned, comes with `tomasvotruba/cognitive-complexity`; vulnerabilities still fail the job | when the extension drops it |
