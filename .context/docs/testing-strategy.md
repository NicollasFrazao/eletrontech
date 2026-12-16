---
type: doc
name: testing-strategy
description: Pest, unit and feature tests, the coverage gate and what each layer is tested with
category: testing
generated: 2026-11-02
status: filled
scaffoldVersion: "2.0.0"
---

# Testing strategy

Pest 4 on PHPUnit 12. `composer test:coverage` (CI job `test`) runs every test with pcov and fails
under **80% line coverage** of `app/`.

## Suites

| Folder | Boots Laravel | For |
| --- | --- | --- |
| `tests/Unit/` | No | Domain and Application code, built with `new`; the local PHP_CodeSniffer sniffs |
| `tests/Feature/` | Yes (`Tests\TestCase`, set in `tests/Pest.php`) | HTTP routes, Artisan commands, Infrastructure against the database |

Most tests belong in `tests/Unit/`: a domain calculation has inputs and outputs and needs no
container. A feature test proves the wiring (route → handler → response), not every case of the rule.

## Database

Feature tests run on **MySQL 8.4**, the image of `docker-compose.yml`, in a database of their own,
`eletrontech_testing` (`phpunit.xml`), so a test run never wipes the app's data; `RefreshDatabase`
where a test writes. MySQL creates that database when its volume is new (`docker/mysql/initdb/`); a
volume from before E4 needs `docker compose down -v` once. In CI the `test` job runs the same image as
a service. Unit tests never touch the database.

## Conventions

- **Files mirror the code**: the tests of `app/<Layer>/<Area>/` sit in `tests/Unit/<Layer>/<Area>/`
  (`app/Domain/Quantity/` → `tests/Unit/Domain/Quantity/`, `app/Application/Feedback/SendFeedback.php`
  → `tests/Unit/Application/Feedback/SendFeedbackTest.php`), with the `Test.php` suffix; feature tests
  sit in `tests/Feature/<Area>/` by the flow they cover (`Accounts/`, `Licensing/`, `Files/`).
- One behaviour per test, named as a sentence about the behaviour, not the method:
  `it('rejects a room with a negative width')`.
- **Arrange, act, assert**: three blocks separated by a blank line, one act per test, and one reason
  to fail.
- **Fakes over mocks.** An in-memory adapter of a domain port is a class in `tests/Support/<Area>/`
  (`InMemoryAccountRepository`, `InMemoryLicenceRepository`, `InMemoryFileStore`,
  `InMemoryFeedbackBox`...), reused by every unit test of that port; its Eloquent or disk adapter is
  exercised by the feature tests of the same area on MySQL. Laravel's own fakes stand in for the
  edges a feature test does not own: `Storage::fake('local')` for the disk, `Notification::fake()` for
  the confirmation and recovery emails. A mock is for an interaction the test is about (a message
  sent, a call not made), not for supplying data; the suite has none today.
- **A catalogue of builders.** Test data comes from named builders in `tests/Support/`, each with valid
  defaults, so a test states only what it is about: `AccountKit` and `LicensingKit` wire the in-memory
  adapters and give an account to start from (`AccountKit::input()` and `registered()`,
  `LicensingKit::signUp()` and `buy()`); `SignedUp::verified()`, `SignedUp::unverified()` and
  `Licensed::golden()` make accounts through the real use cases for feature tests; `Results` reads a calculator's result. There are no Eloquent factories: an account is made the
  way the application makes one.
- **Time is injected**: the domain and the use cases read the `App\Domain\Account\Clock` port, never
  `now()` or Carbon. Tests use `Tests\Support\Account\FixedClock` (2026-11-25 10:00 by default) and
  move it with `advance('+31 days')`; they never sleep.
- **Limits that keep the suite fast and deterministic**: a unit test boots no Laravel and has no
  network, database or storage it does not control (the in-memory adapters stand in; the sniff tests
  read only their fixtures); a feature test reaches only the test
  database `eletrontech_testing` and fake disks, with mail and queues on the `array` and `sync` drivers
  (`phpunit.xml`); a property-based test sets its number of runs (`Property::check(300, ...)`) and
  prints the seed of a failure, so `ERIS_SEED=<seed> composer test` reproduces it.
- Calculators: test the values of the technical documentation's examples and the NBR 5410 tables
  they rely on, including the boundaries (the smallest and largest valid input, the first invalid one).
- Use Pest datasets for tables of inputs and expected outputs.
- Literals are fine in tests (no magic-number rule there).
- **Property-based tests** for laws that hold for every input (a conversion and its inverse, Ohm's
  law both ways, rounding within half a unit): `Tests\Support\Property::check($runs, $generators,
  $assertion)` runs the assertion with [Eris](https://github.com/giorgiosironi/eris) generators and
  shrinks a failure to a small counterexample. The seed changes on every run; a failure prints
  `ERIS_SEED=...`, and `ERIS_SEED=<seed> composer test` reproduces it.
- A bug fix comes with a test that fails before the fix.

## Current tests

- `tests/Feature/SmokeTest.php` — the home page and `/up` answer 200, and the home page carries its
  phone layout (viewport, the `40rem` breakpoint, 44 px touch targets).
- `tests/Feature/ProductionErrorPageTest.php` — with `app.debug` off, as in the public demo (ADR 0016), a
  failed query on a route registered by the test answers a 500 page and a JSON `{"message": "Server Error"}`
  without the SQL, its bindings, the `SQLSTATE`, a path of the server or a stack trace.
- `tests/Feature/TrustedProxiesTest.php` — behind Caddy (ADR 0016): with the `X-Forwarded-*` headers, the
  guest's redirect and the sign-in form's action are HTTPS URLs on the forwarded host; without them, the
  request's own `http://localhost`.
- `tests/Feature/PhoneLayoutTest.php` — every page of the user area and the shop (sign-up, sign-in,
  profile and preferences, the shop, a package, the custom package, the licence, the agenda, the file
  manager, the feedback form) carries the phone layout of the shared account layout, and the desktop rules stay as they were.
- `tests/Feature/AccessibilityTest.php` — the accessibility pass (E9, #64): every page of the user area,
  the tools and the shop, parsed as HTML5 with an error on every field, has a label for each field, each
  error tied to its field by `aria-describedby` (or an alert of the whole form), unique ids, and no action
  out of the keyboard's reach (no link without `href`, no `onclick`, no positive `tabindex`); a refused
  field over HTTP is marked `aria-invalid`; and each page shell's colours meet WCAG AA (4.5:1 for text,
  3:1 for the focus ring), computed in the test.
- `tests/Feature/RouteConventionsTest.php` — the routes of [api-conventions.md](api-conventions.md)
  (ADR 0015): each route of issue #111 answers at its new address, and its old one answers 404 (405 where
  the path keeps a `GET`); every form's redirect is a 303, accepted or refused, and a redirect after a
  `GET` stays a 302.
- `tests/Feature/ContextCommandsTest.php` — `context:export` and `context:check` on a temporary
  directory: export, drift report, missing surface, missing index.
- `tests/Unit/CodingStandardTest.php` — the local sniffs on the fixtures in `phpcs/tests/fixtures/`.
- `tests/Unit/Domain/Quantity/` — units and the catalogue, exact conversions (every kind of unit,
  against known values), arithmetic within and between quantities, `Precision`, `NumberParser`, and
  `ConversionPropertiesTest.php`, the property-based round trips and laws, and
  `FluidAndMaterialLawsTest.php` for the quantities E3 added (volume, dynamic and hydrostatic pressure,
  Ohm's second law).
- `tests/Unit/Application/UnitConversion/` — the converter use cases.
- `tests/Feature/UnitConverterTest.php` — the converter page, its phone layout and its JSON answer,
  and each validation error on its field.
- `tests/Unit/Domain/Calculator/` — the contract (`CalculatorContractTest.php` runs every calculator
  through the same checks: distinct input names, a unit for each quantity, options for each choice,
  refusal of empty inputs), `Inputs`, `RealNumbers`, and `Electrical/`, one file per calculator with
  worked examples whose source (NBR 5410 section, IEC standard or textbook) is cited at the top. The
  2015 bugs each have a case named after them. E3 added `Electrical/` files for Ohm's law, conductor
  resistance and series/parallel resistance, and `Geometry/`, `Mathematics/`, `Physics/` and
  `Construction/`, one file per tool, with the formula at the top. `Mathematics/ExpressionTest.php`
  covers the grammar, every refused text and a property-based check against exact arithmetic.
- `tests/Unit/Application/Calculation/` — reading typed values and units by the schema, rounding,
  and the schema listing.
- `tests/Feature/CalculatorsTest.php` — the catalogue as registered, the JSON endpoints (an expression
  with a decimal comma, a number in hexadecimal, units on a construction tool) and each kind of refused
  value on its field, including a value longer than 255 characters.
- `tests/Feature/CalculatorPagesTest.php` — the pages (E9, #65): the list by group, one calculator of
  each group rendered from its schema and calculated, a band colour and a rounded value in the result, a
  tool the licence does not cover, a refused value shown on its field with what was typed, every name
  translated, and the phone layout.
- `tests/Unit/Domain/Account/` — every value object of a sign-up (valid CPFs and each way to get one
  wrong, phones, emails, names, the 72-byte password limit) and the account's rules (deactivation,
  reactivation and expiry at the deadline). `tests/Unit/Application/Account/` — every use case on the
  in-memory adapters of `tests/Support/Account/` (`AccountKit` wires them), including the closure of
  an expired account by a sign-in or by a sign-up with its email.
- `tests/Feature/Accounts/` — every account flow over HTTP on MySQL: sign-up (each refused field,
  a taken email or CPF), sign-in (same answer for a wrong password and an unknown email, the limit
  of five attempts, remember-me, reactivation and closure), email confirmation (signed link, forged
  link), password recovery, the profile (details, password with remember-token rotation,
  preferences, deactivation, a session whose account was closed) and the pictures (sizes, formats
  refused, the replaced file deleted). `tests/Support/Account/SignedUp.php` makes accounts through the
  real use cases.
- `tests/Unit/Domain/Licensing/` — the licence's rules: the initial seven days, extension of the same
  running package, replacement by another package or after the end, a custom package with other
  tools, the days left (a part of a day counts), the access rule at the edges of the period, the
  7-to-365 days. `tests/Unit/Application/Licensing/` — the use cases on the in-memory adapters of
  `tests/Support/Licensing/` (`LicensingKit` wires them): every refused purchase leaves the licence
  as it was.
- `tests/Feature/Licensing/` — the `use-tool` gate over HTTP (the free package's tools open and are
  recorded, other tools and an ended licence refused, an unknown tool not found, guests and
  unconfirmed accounts sent away) and the shop (the packages, a purchase with the password, an
  extension, a custom package, each refused purchase on its field, someone else's custom package and
  a forged buyer id). The tool tests sign in with `tests/Support/Licensing/Licensed.php`.
- `tests/Unit/Domain/Files/`, `tests/Unit/Domain/Agenda/` — every name that could be read as a path,
  every refused type (including a script named `.pdf` and a page named `.txt`), the limits, the event's
  fields. `tests/Unit/Application/Files/` and `Agenda/` — the use cases on the in-memory adapters of
  `tests/Support/Files/` and `Agenda/`: another person's file or folder is not found, a refused file
  leaves no content behind, a zip holds the tree, an export is a download that stores nothing, a file or folder
  download is recorded in the activity log.
- `tests/Feature/Files/`, `tests/Feature/Agenda/` — over HTTP on MySQL with a fake disk: uploads under
  random keys, downloads as attachments with `nosniff`, every refused type, a path sent as a file name,
  every route on another person's file, folder or event answering 404, nested folders zipped and
  deleted with their contents, the quota, and the PDF and TXT downloads of the events (`GET /agenda/events?format=`).
- `tests/Unit/Application/Administration/` — the panel's access rule and the administrator's actions
  on an account (deactivate without the password, keep the deadline of one deactivated already,
  reactivate, close with its pictures deleted, refuse one's own account, a closed or unknown account
  not found), on the in-memory adapters; the catalogue use cases (a package created with the
  essentials, its price and days, each refused value storing nothing, 7 and 365 days accepted, the free
  package changed without terms, a custom or unknown package not found, a tool renamed, a taken or
  blank name refused). `tests/Unit/Domain/Licensing/CatalogueTest.php` — names, prices at their edges,
  and package definitions with the essentials added.
- `tests/Feature/Administration/` — `/admin` over HTTP (an administrator, a member, an unconfirmed
  account, a guest, a closed account) and the account pages over Livewire on MySQL: a member refused,
  closed accounts not listed, the search by name, email, CPF with or without punctuation and id, the
  edit through `UpdateProfile` (CPF and email fixed, a refused phone on its field), deactivate and
  reactivate, delete as closure, from the list and from the edit page, and no deactivate or delete on
  one's own row. `CatalogueManagementTest.php`: the package and tool pages refused to a member, the
  packages listed without custom ones, a package created and edited with its tools, price and days,
  each refused value (6 and 366 days, a negative price, no tool, a long name) on its field with nothing
  stored, the free package edited without price or days, a custom package not found, a tool renamed,
  a taken or blank name refused, and no page to create a tool. `ReportsTest.php` (#59): the activity
  log refused to a member and a guest, listed newest first with the person and the type, closed
  accounts' entries kept, no create page, the filters by person, type and date (each end of the period
  included, either end left open); the PDF exports of the activity log (with its filters) and of the
  account list (with its search, closed accounts left out), each checked on the file name, the
  `%PDF-` bytes and the rows handed to the Blade page; the account list's role, status and no CPF; the
  2,000-row limit and the note the PDF prints when it applies. `DashboardTest.php` (#60): the
  dashboard's figures on MySQL at a fixed date: the accounts online (a session in the last five
  minutes, each account once, guests left out), the sign-ins, tool uses and downloads of each of the
  last 30 days with their edges, the downloads recorded by the file manager over HTTP, the actions by
  type, and what each widget shows over Livewire.
- `tests/Unit/Domain/Feedback/`, `tests/Unit/Application/Feedback/` — the feedback message (the seven
  subjects, 1 and 500 characters accepted, an unknown subject and an empty, blank or 501-character
  message refused on their field) and `SendFeedback` on `tests/Support/Feedback/InMemoryFeedbackBox.php`
  with a fixed clock: kept with its author and moment, nothing kept when refused.
- `tests/Feature/Feedback/FeedbackTest.php` — the form (E9, #63) over HTTP on MySQL: the subjects shown,
  a guest and an unconfirmed account sent away, a message kept with the account and the date, each
  refused value on its field with nothing kept; and the panel's list: newest first with author, date and
  subject, searched by text and filtered by subject over Livewire, refused to a member, a guest sent to
  sign in, and no page to write a message.
- `tests/Feature/About/AboutPageTest.php` — the About page (E9, #113): its text for a guest and for a
  signed-in person, the version read from the configuration (a test changes it and sees the page change),
  the copyright span ending at the current year, the footer link on every page shell with its 44 px
  touch target, the headings in order, and the `X-Offline-Cache` mark for a guest only.
- `tests/Feature/InstallableApp/InstallableAppTest.php` — the installable app (E9, #101): the manifest
  (its fields, `application/manifest+json`, each icon a PNG of the size it states), the manifest, icons
  and service-worker script linked from the home page, the converter and the account layout, the
  offline page, and the `X-Offline-Cache` mark: present on each public page a guest reads, absent for a
  signed-in person, a page behind `auth`, a form post, a redirect, a page not found, the sign-in page
  and a page that sets a cookie of its own. The pages load no Vite asset,
  so they render without a build, as on a fresh clone.
- `tests/Unit/Domain/Project/ProjectTest.php` — the project aggregate (E6, #102): a small house of five
  rooms sharing walls, with doors, windows and every kind of point, accepted; each geometry rule at its
  edges (a room filling the plan, rooms sharing a wall or a corner, a frame from end to end of its wall
  and a point on a wall or in a corner accepted; 1 cm beyond refused), moving, resizing, renaming and
  removing a room, a smaller plan, and each value refused on its field.
  Moving a frame to another wall and a point inside its room, keeping their kind; removing either, the
  later ones moving up; a move out of the room and a position nothing is at refused (#103).
- `tests/Unit/Application/Project/ProjectUseCasesTest.php` — the project use cases (E6, #103) on
  `tests/Support/Project/InMemoryProjectRepository.php`: a house created in centimetres and opened with what
  was added; the list by name; renaming and deleting; adding, moving and removing rooms, frames and points;
  each refusal storing nothing; a measure that is not a number refused on its field; and every use case
  refusing another person's project with `ProjectNotFound`, the project left as it was.
  `tests/Support/Project/ProjectKit.php` builds the house through the use cases and describes a project as
  plain values, so two projects compare element by element.
- `tests/Unit/Application/Project/MeasureRoomsTest.php` — `MeasureRooms` (#134): a 3.5 m by 4 m kitchen gives what
  `Calculate::handle` gives for the same values typed into `area-and-perimeter`, `outlet-count` and
  `lighting-power`; the room type read for the outlets; a room of fractional metres computed exactly, and a third
  of a metre kept exact until the display rounding; every room in order; a calculator missing from the catalogue a
  `LogicException`. A project's totals (#135): the sum of each room's calculator results, three rooms of a third
  of a metre adding up to exactly 1 m² before the rounding, and no totals without rooms.
- `tests/Unit/Domain/Calculator/ResultValueTest.php` — `ResultValue::plus` (#135): two values of the same name and
  unit added exactly; a text, another name or another unit refused with a `LogicException`.
- `tests/Feature/Project/ProjectRepositoryTest.php` — `EloquentProjectRepository` on MySQL (#103): a project
  with a length of a third of a metre saved and reopened element by element unchanged; every change of the use
  cases saved and reopened; the list by name; the list carrying each of the owner's projects with its rooms whole,
  none of another person's, in four queries however many projects (#135); another person's project neither read, updated nor deleted;
  deletion taking the rooms, frames and points with it; rows the rules refuse not read back.
- `tests/Feature/Project/ProjectApiTest.php` — the floor-plan editor's JSON API (#104) on MySQL: the house
  opened with every element in centimetres and each room's `results` (#134), following a change of type, a third of a metre rounded to four places; each of the nine change
  routes accepted and seen in the project; a change the domain refuses on each route that can refuse one
  answering 422 with the rule on its field and changing nothing; a change of the wrong shape refused by its
  request; a room, frame or point the project lacks, and the id 0, answering 404; another account's project
  answering 404 on every route and left as it was; a guest sent to the login on every route.
- `tests/Feature/Project/ProjectPagesTest.php` — the project list and the editor page (#119) on MySQL: a guest
  sent to sign in and an unverified account to verification on both pages; only the owner's projects listed,
  each linked to its editor, or a line saying there are none; each project's line with the totals of its rooms'
  results, or "No rooms yet" (#135); the list linked from the home page; a project
  created with its dimensions and its editor opened; a refused name or dimension shown on its field with the
  typed values kept and nothing stored; the editor of the house with the API's address, its legend and its
  text outline in order; the editing controls (#120) with the CSRF meta tag, the focusable canvas with its
  label, the alert and selection regions, the undo, redo and remove buttons, the three forms with every field
  labelled, the room lists, the keyboard shortcuts and the script's strings; each room's results in the outline with the
  empty results panel (#134), a rounded one marked `≈`; another person's project, a missing one and the id 0 answering 404. The pages are
  rendered with `withoutVite()`, since CI does not build the editor's script; `AccessibilityTest` and
  `PhoneLayoutTest` include both pages the same way. The drawing itself is checked by hand in a browser.
- `tests/Support/Results.php` reads a calculator's result by name: `exact()` (the fraction),
  `shown()` (12 significant digits), `unit()`.

## Coverage

Line coverage of `app/` only. Mutation testing (Infection) is not in CI yet; see
[tech-debt.md](tech-debt.md).
