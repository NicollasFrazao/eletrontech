---
type: doc
name: architecture
description: The four layers, their dependency rules, where each kind of class goes, and why
category: architecture
generated: 2026-11-02
status: filled
scaffoldVersion: "2.0.0"
---

# Architecture

Laravel only at the edges. The calculations, the licence rules and the floor-plan geometry are plain
PHP objects that a test can build with `new`; the framework delivers requests to them and stores
what they return. The decision and its alternatives are in
[ADR 0001](/.context/docs/adr/0001-layered-architecture.md).

## Layers

| Layer | Folder | Holds | May depend on |
| --- | --- | --- | --- |
| Domain | `app/Domain/` | Entities, value objects, domain services, repository interfaces, domain errors | Itself, PHP and brick/math |
| Application | `app/Application/` | Use cases (one handler per command or query), input and output DTOs | Domain, brick/math |
| Infrastructure | `app/Infrastructure/` | Eloquent models and repositories, file storage, mail, queues, PDF export | Domain, Application, vendor packages |
| Http | `app/Http/` | Controllers, form requests, API resources, middleware | Domain, Application, vendor packages |
| Console | `app/Console/` | Artisan commands | Domain, Application, vendor packages |
| Providers | `app/Providers/` | The composition root: binds each domain interface to its implementation | Everything |

"PHP" means the language and its bundled classes (`DateTimeImmutable`, `RuntimeException`,
`Stringable`): they belong to no layer, so every layer may use them. `Brick\Math` (exact numbers)
is the `Math` layer, open to every layer for the same reason
([ADR 0002](/.context/docs/adr/0002-exact-arithmetic-for-quantities.md)). Everything else outside `App\`
(Laravel, Symfony, Carbon, any other Composer package) is the `Vendor` layer of `deptrac.yaml`.

The rules are checked by **Deptrac** (`composer deptrac`, CI job `deptrac`). A violation is fixed by
moving the code or adding an interface in the domain, never by widening the rule; widening it needs a
new ADR.

## Where things go

- **A calculation** (breaker sizing, lighting, outlet count): a class implementing
  `App\Domain\Calculator\Calculator` in `app/Domain/Calculator/<Area>/`, registered in the catalogue,
  taking and returning value objects (`Power`, `Current`, `Length`), never floats with a unit in the
  variable name. Its validation errors are `InvalidInput`. See "Calculators" below.
- **A rule that needs stored data** (is this tool in the user's licence?): the domain defines the
  repository interface; Infrastructure implements it with Eloquent; a provider binds them.
- **A user action** (acquire a package, save a room): an Application handler with an input DTO. The
  controller builds the DTO from a form request, calls the handler, maps the result to a view or a
  resource. Controllers hold no rules.
- **Eloquent models** live in `app/Infrastructure/Persistence/Eloquent/` and never leave it: a
  repository maps them to domain entities. `User` is the row of an account, which the framework's
  guard, password broker and email verification read; `EloquentAccountRepository` maps it to the
  domain's `Account` (see "Accounts" below).
- **Framework glue** (middleware, jobs, mailables, notifications): Infrastructure or Http, by who
  calls it.

## Physical quantities

`app/Domain/Quantity/` is the kernel every calculator builds on
([ADR 0002](/.context/docs/adr/0002-exact-arithmetic-for-quantities.md)):

- **Value objects**, one final class per quantity, all extending the abstract `Quantity`: `Voltage`,
  `Current`, `Power`, `ApparentPower`, `ReactivePower`, `Resistance`, `Conductance`, `Capacitance`,
  `Inductance`, `MagneticFlux`, `Charge`, `Energy`, `Frequency`, `Duration`, `Length`, `Area`,
  `LuminousFlux`, `Illuminance`, `Volume`, `Pressure`, `Velocity`, `Density`, `Resistivity`, plus the
  dimensionless `PowerFactor` (E2 added six that its calculators needed, E3 the last five). Each stores an exact
  `BigRational` in the coherent SI unit and has a named constructor and reader in it
  (`Power::fromWatts()`, `->toWatts()`); `Quantity::of($value, $unit)` and `->in($unit)` take any unit
  of the dimension.
- **Arithmetic** within a kind (`plus`, `minus`, `multipliedBy` a number, `dividedBy` a number,
  `ratioTo`, comparisons) is on `Quantity`, with `static` parameters so PHPStan refuses a voltage plus a
  current. Arithmetic **between** kinds exists only where it means something and lives on the
  subclasses: `Voltage::timesCurrent(): Power`, `Power::dividedByVoltage(): Current`, Ohm's law,
  `Resistance::reciprocal(): Conductance`, `Current::dividedByVoltage(): Conductance`,
  `Capacitance::timesVoltage(): Charge`, `Length::timesLength(): Area`,
  `ApparentPower::timesPowerFactor(): Power`, `Power::timesDuration(): Energy`,
  `Illuminance::timesArea(): LuminousFlux`, `MagneticFlux::dividedByCurrent(): Inductance` (flux
  linkage over current), `Area::timesLength(): Volume`, `Density::dynamicPressureAt(Velocity)` and
  `Density::hydrostaticPressureAt(Length)` (½ρv² and ρg₀h, with standard gravity),
  `Resistivity::resistanceOf(Length, Area)` (Ohm's second law), and their inverses.
- **Units**: `BaseUnit` (SI and the other units the 2015 converter offered, each with its exact size),
  `Prefix` (pico to giga), `Unit` (a base unit with a prefix it is offered with) and `UnitCatalogue`
  (every unit by identifier, such as `kilowatt`, or by `Dimension`).
- **Display**: `Precision` rounds half up to significant digits or decimal places; it is the only
  place that rounds. `NumberParser` reads a typed number with a digit limit.
- Quantities accept negative values; whether a negative input is valid is the calculator's rule.

The unit converter is the first tool on top of it: `App\Application\UnitConversion\ConvertQuantity`
(input DTO in, result DTO of strings out), `ListConvertibleUnits`, and
`App\Http\Controllers\Tools\UnitConverterController` (the form at `GET /tools/unit-converter`, a conversion
at `POST /tools/unit-converter/conversions`, answered with the page, or JSON for a client that asks for it).

## Calculators

`app/Domain/Calculator/` is the contract every tool implements
([ADR 0003](/.context/docs/adr/0003-calculators-behind-one-contract.md)):

- `Calculator` (Strategy): `id()`, `inputs()` (the input schema, a list of `InputField`: a quantity
  with its default unit, a pure number, a choice among an enum's cases, or a text the calculator reads
  itself; required or optional) and `calculate(Inputs): Result`. `CalculatorCatalog` finds one by
  identifier; the provider registers them in the order they are offered.
- `Inputs` hands each value out typed and validated (`positiveQuantity()`, `wholeNumber()`,
  `choice()`, `text()`, `missing()` for the tools that solve for the values left empty) and throws
  `InvalidInput` with the field and an `InputProblem` (`NoSolution` when the values admit no answer). `Result` holds the answers and the intermediate
  values as `ResultValue`s, exact, each with the unit it is shown in.
- `RealNumbers` gives π and square roots to 32 significant digits; `FixedUnit` names a unit in code.
- `Electrical/` holds the twelve tools of E2, one class each, with their value objects
  (`RoomDimensions`, `TurnCount`, `Efficiency`, `EnergyTariff`, `ResistorBands`) and enums
  (`SupplySystem`, `CircuitPurpose`, `RoomType`, `LightingSystem`, ...). Tables are data in their own
  classes: `Electrical/Nbr5410/` (`LightingLoad`, `OutletRequirements`, `ConductorTable`,
  `BreakerRatings`) and `LuminaireTables` (lumen-method factors). E3 added `OhmsLaw`,
  `ConductorResistance` and `SeriesParallelResistance` there (the rest of the 2015 resistor tool).
- E3's general tools ([ADR 0004](/.context/docs/adr/0004-arithmetic-expressions-without-eval.md) for the
  expressions): `Geometry/` (`AreaAndPerimeter` and `SurfaceAreaAndVolume`, one small value object per
  shape behind `PlaneFigure` and `SolidFigure`), `Mathematics/` (`BasicCalculator` on `Expression`, a
  recursive-descent parser over exact fractions; `BinaryConverter`; `RuleOfThree`), `Physics/`
  (`BernoulliEquation` with `FlowPoint`) and `Construction/` (`FloorAndWallTiles` and `BlockCount`
  sharing `MaterialCount` and `WasteAllowance`; `BtuSizing`).

`App\Application\Calculation\Calculate` runs any of them: `handle()` reads the typed values by the schema, calls
the calculator and rounds each number to 12 significant digits with `ResultLine::of()`; `result()` is the
entry point for values already read (exact `Length`s, an option's identifier), which runs the calculator
through the `CalculatorCatalog` and returns its exact `Result`, so another use case (the project's
`MeasureRooms`, #134) can run a calculator without copying its rule and round as the calculator pages do;
`DescribeCalculator` describes one schema
and `ListCalculators` all of them, each with the `CalculatorGroup` its calculator declares.
`App\Http\Controllers\Tools\CalculatorController` serves them as pages (E9, #65: the list by group at
`GET /tools/calculators`, a form built from the schema at `GET /tools/calculators/{id}`, the result lines
after `POST /tools/calculators/{id}/results`) and as JSON to a client that asks for it, mapping `InvalidInput` to a
validation error on its field. The labels are in `lang/en/calculators.php`: the calculator names, the groups,
one `fields` vocabulary shared by inputs and result values, and the options of every choice.

## Accounts

`app/Domain/Account/` holds the account of E4 (#7), decided in
[ADR 0005](/.context/docs/adr/0005-accounts.md):

- `Account` (an id, then `PersonalDetails`, `Access` and `Profile`, immutable value objects it
  replaces), the value objects of a sign-up (`Cpf`, `PhoneNumber`, `ContactPhone`, `EmailAddress`,
  `PersonName`, `PlainPassword`, `HashedPassword`) and `InvalidAccountData`, which names the
  `AccountField` it refused. Deactivation is a reactivation deadline 30 days ahead; `signIn()` says
  whether a sign-in reactivates the account or finds it expired.
- Ports: `AccountRepository` (only open accounts are found; `close()` erases the CPF, email, phone,
  password and pictures and keeps the name), `ActivityLog`, `PasswordHasher`, `Clock`, `ImageStore`.
- `app/Application/Account/`: one handler per action (`RegisterAccount`, `SignIn`, `SignOut`,
  `VerifyEmail`, `ResetPassword`, `ChangePassword`, `UpdateProfile`, `UpdatePreferences`,
  `ReplaceProfileImage`, `ShowProfileImage`, `DeactivateAccount`, `ViewProfile`), with the services
  they share: `AccountCloser`, `PasswordWriter`, `ActivityRecorder`.
- `app/Infrastructure/`: `Persistence/EloquentAccountRepository` and `EloquentActivityLog`
  (`activities`), `Account/FrameworkPasswordHasher` (bcrypt), `SystemClock` and `GdImageStore`
  (pictures re-encoded with GD on the private `local` disk).
- `app/Http/Controllers/Account/`: sign-up, session, email verification, password reset, profile
  and profile pictures, with their form requests in `app/Http/Requests/Account/`. The framework's
  guard, password broker and signed links stay at this edge; the controllers take the account id
  from the session only. `AccountServiceProvider` binds the ports.

## Packages and licences

`app/Domain/Licensing/` holds the packages and licences of E5 (#8), decided in
[ADR 0006](/.context/docs/adr/0006-packages-and-licences.md):

- `Package` (free, ready-made or custom, with its `ToolId`s), `Licence` (a holder, a package, a
  period: `initial()`, `renewedWith()`, `remainingDaysAt()`, and `allows()`, the one access rule),
  `UsageDays` (7 to 365), `Tool`; for the admin panel's writes, `CatalogueName`, `Price`,
  `PackageTerms` (a price for some days) and `PackageDefinition` (a name and tools, the essentials
  added). Ports: `PackageRepository`, `ToolRepository`, `LicenceRepository`,
  `ToolUseLog`.
- `app/Application/Licensing/`: `GrantInitialLicence`, `BuyPackage` (with `PasswordConfirmation`),
  `AuthoriseToolUse`, `RecordToolUse`, `ShowLicence`, `ShowShop`. `Application/Account/SignUp`
  registers the account and grants its initial licence.
- `app/Infrastructure/Persistence/`: `EloquentPackageRepository`, `EloquentToolRepository`,
  `EloquentLicenceRepository`, `EloquentToolUseLog` (`tools`, `packages`, `package_tool`, `licences`,
  `tool_uses`; the tools and packages are inserted by a migration).
- `app/Http/Controllers/Shop/`: the shop, the purchase and the licence page. The tool routes require
  `can:use-tool,…`; `LicensingServiceProvider` binds the ports and defines the gate.

## Events and files

`app/Domain/Agenda/` and `app/Domain/Files/` hold the events and the file manager of E7 (#10),
decided in [ADR 0007](/.context/docs/adr/0007-events-and-files.md):

- Agenda: `Event`, `EventDetails`, the `EventRepository` and `EventDocument` ports. Use cases in
  `app/Application/Agenda/`: `RecordEvent` (add, update, delete), `ShowAgenda` (a month, a search, one
  event), `ExportEvents` (every event as a PDF or TXT `Download`; it stores nothing,
  [ADR 0015](/.context/docs/adr/0015-resource-routes-for-the-html-application.md)).
- Files: `Folder`, `StoredFile`, `EntryName`, `FileType` (the allow-list), `StorageLimit`, and the
  ports `FileIndex`, `FileStore`, `Archiver`. Use cases in `app/Application/Files/`: `UploadFile`,
  `CreateFolder`, `ShowFolder`, `DownloadFile`, `DownloadFolder`, `DeleteEntry`, with `FileWriter`,
  which every stored file goes through.
- Infrastructure: `EloquentEventRepository`, `EloquentFileIndex` (`events`, `folders`, `files`),
  `Files/DiskFileStore` (private disk, random keys), `Files/ZipArchiver`,
  `Agenda/DompdfEventDocument`, which renders its PDF with `Reports/PdfRenderer`. `FilesServiceProvider` binds them.
- Http: `Controllers/Agenda/EventController`, `Controllers/Files/FolderController` and
  `FileController`. Every download goes out through `Attachment`.

## Admin panel

E8 (#11) starts with the Filament panel at `/admin`, decided in
[ADR 0008](/.context/docs/adr/0008-admin-panel-and-roles.md):

- `App\Domain\Account\Role` (`Member`, `Administrator`), stored in `users.role` and read with
  `AccountRepository::roleOf()`; `Role::mayAdminister()` allows a confirmed administrator only.
- `App\Application\Administration\AuthoriseAdministration` is the one check; the `User` model
  implements Filament's `FilamentUser`, and `canAccessPanel()` calls it, so anyone else gets 403.
- `App\Providers\Filament\AdminPanelProvider` configures the panel (the dashboard and the
  resources) with no sign-in page of its own: a guest is sent to the application's `/login`.
- User management ([ADR 0009](/.context/docs/adr/0009-admin-user-management.md)): the Filament resource
  `App\Infrastructure\Filament\Accounts\AccountResource` lists and searches the open accounts (id,
  name, email, CPF) and changes them only through use cases: `Account\UpdateProfile` for the name and
  the phone, and `App\Application\Administration\DeactivateAccount`, `ReactivateAccount` and
  `CloseAccount` (delete = close, as ADR 0005 closes an expired account). An administrator cannot
  deactivate or delete their own account (`OwnAccountRefused`).
- The catalogue ([ADR 0010](/.context/docs/adr/0010-admin-catalogue.md)): `Infrastructure\Filament\Packages\PackageResource`
  lists the free and ready-made packages and creates and changes them through
  `Administration\CreatePackage` and `ChangePackage` (a `PackageInput` read into the domain's
  `PackageDefinition` and `PackageTerms`: name, tools with the essentials added, price, 7 to 365 days);
  `Infrastructure\Filament\Tools\ToolResource` renames tools through `Administration\RenameTool`.
- Feedback (E9, #63): `Infrastructure\Filament\Feedback\FeedbackResource` lists the messages of the
  feedback form, newest first, with their author, date and subject, searched by author or text and
  filtered by subject; it only reads them (see "Feedback" below).
- Reports (#59): `Infrastructure\Filament\Activity\ActivityResource` lists the activity log (the
  `activities` rows, with the account each belongs to, closed accounts included) newest first, filtered
  by person, type and a period of days (`ActivityPeriod`); it only reads it. The activity log and the
  account list each have an "Export PDF" header action (`Infrastructure\Filament\Reports\PdfExport`)
  that downloads the rows the table shows, with its filters, search and order, at most
  `PdfExport::ROW_LIMIT` (2,000) of them, rendered from `resources/views/exports/activity-log` and
  `accounts` by `Infrastructure\Reports\PdfRenderer`, the one place Dompdf's options are set, shared
  with the agenda export.
- The dashboard (#60): the widgets of `Infrastructure\Filament\Dashboard\`, all on Filament's own chart
  and stats widgets (the 2015 RGraph licence forbids commercial use). `UsageOverview` shows the
  accounts online now and today's accesses, calculations and downloads; `AccessesChart`,
  `CalculationsChart` and `DownloadsChart` (on the abstract `DailyChart`) draw each day of the last 30;
  `ActivityChart` counts the actions of the period by type. `UsageFigures` counts them all from what
  the application records: an access is a `SignedIn` activity, a calculation a row of `tool_uses`, a
  download a `FileDownloaded` or `FolderDownloaded` activity (written by `Files\DownloadFile` and
  `DownloadFolder`), and an account is online when one of its database sessions made a request in the
  last five minutes.
- Filament resources live in `app/Infrastructure/Filament/`, since they are built on the Eloquent
  models; they read rows directly and write through Application use cases.

## Feedback

`app/Domain/Feedback/` holds the feedback form of E9 (#63). The 2015 form posted to a remote URL; v2
keeps each message in the application, with its author and the moment it was sent:

- `Feedback` (a `FeedbackSubject`, the seven subjects of 2015, and a message of 1 to 500 characters),
  `InvalidFeedback`, which names the `FeedbackField` it refused, and the port `FeedbackBox`.
- `App\Application\Feedback\SendFeedback` reads a `FeedbackInput` into a `Feedback` and keeps it with
  the author and the `Clock`'s now.
- `Infrastructure/Persistence/EloquentFeedbackBox` writes `feedback` (`FeedbackRecord`, which belongs to
  its author's `User`); `FeedbackServiceProvider` binds the port.
- `Http/Controllers/Feedback/FeedbackController` serves the form at `GET /feedback` and sends it with
  `POST /feedback` (signed in, email confirmed, six a minute), linked from the profile. The
  administrators read the messages in the admin panel (see "Admin panel" above).

## Installable app

E9 (#101) makes the site an app a phone can install, with the pages it opened before available offline
([ADR 0011](/.context/docs/adr/0011-installable-app-and-offline.md)). It is all at the edge; the
domain is not involved, and calculations stay on the server.

- `Http/Controllers/InstallableApp/ManifestController` serves `GET /manifest.webmanifest`;
  `GET /offline` is a route view (`resources/views/offline.blade.php`).
- `resources/views/components/app-head.blade.php` links the manifest and the icons (`public/icons/`) and
  loads the static `public/register-sw.js`, which registers the service worker `public/sw.js`; neither
  goes through Vite, so a page renders without a build of the assets.
- `Http/Middleware/MarkOfflineCacheable`, first in the `web` group (`bootstrap/app.php`), adds
  `X-Offline-Cache: store` to the public pages a guest reads; the worker keeps nothing else.

## About page

E9 (#113) ports the 2015 mobile site's `Sobre.html`. `GET /about` (`about`) is a route view,
`resources/views/about.blade.php` in the account layout, with no domain code: its text is in
`lang/en/about.php`, the version is `config('app.version')` (`APP_VERSION`, default `2.0.0`) and the
copyright span runs from `config('app.first_year')` to the current year. Every page shell (the home
page, the unit converter and the account layout) ends with `<x-site-footer />`
(`resources/views/components/site-footer.blade.php`), which links to it. It is one of the public pages
`MarkOfflineCacheable` lets the service worker keep for a guest.

## Projects

`app/Domain/Project/` is the model of the floor-plan editor of E6 (#9), decided in
[ADR 0012](/.context/docs/adr/0012-project-domain-and-plan-geometry.md):

- `Project`, the aggregate: a name, the owner's `AccountId`, a `PlanSize` and its `Room`s. Every change
  (`withRoom`, `withRoomPlacedOn`, `withRoomRenamed`, `withRoomTyped`, `withoutRoom`, `withFrame`, `withPoint`,
  `resized`, `renamed`) returns a new project after checking the geometry.
- `Room` (a name, a `RoomType`, a `Footprint`, its `Frame`s and `ElectricalPoint`s), `Frame` (a `FrameKind` on a
  `Wall`, an offset and a width), `ElectricalPoint` (an `ElectricalPointKind` measured from its room's
  corner). Every measure is a `Length`. A room's type reuses `App\Domain\Calculator\Electrical\RoomType`,
  the NBR 5410 list the outlet count already knows, rather than a copy of it (#133), so the count of a room
  can be run on the project's rooms.
- Refusals are `ProjectError`s: `RoomOutsidePlan`, `RoomsOverlap`, `FrameDoesNotFit`,
  `PointOutsideRoom`, `RoomNameTaken`, `RoomNotFound` and `InvalidProjectData` with its `ProjectField`.
- Each frame and point is addressed by its position in its room: `withFrameMoved`, `withoutFrame`,
  `withPointMoved` and `withoutPoint` refuse an empty position with `FrameNotFound` or `PointNotFound`.
- `app/Application/Project/` holds the use cases of [ADR 0013](/.context/docs/adr/0013-project-persistence.md):
  `ManageProjects` (create, rename, delete), `ShowProjects` (list, open), and `EditRooms`, `EditFrames` and
  `EditPoints` (add, move, remove; `EditRooms` also retypes, and adds from a `RoomInput`). Measures arrive in centimetres as text and `Centimetres` reads them
  exactly. Each change loads the owner's project, applies one change of the aggregate and stores it.
  `MeasureRooms` (#134) runs `Calculate::result()` on each room, its footprint's width as the length and its depth
  as the width: `area-and-perimeter` as a rectangle, `outlet-count` with the room's type, and `lighting-power`;
  it answers one `RoomResults` per room (area, perimeter, minimum outlets, their load and the lighting load as
  `ResultLine`s). Its `total()` (#135) adds the exact results of a project's rooms value by value
  (`ResultValue::plus`) and rounds only the sums, into one `RoomResults`, or null for a project without rooms;
  `ShowProjects::list` answers one `ProjectOverview` per project, its `ProjectSummary` and these totals.
  `AppServiceProvider` builds it with `Calculate`, and `ProjectServiceProvider` gives it to `ShowProjects`.
- The port `ProjectRepository` (with `ProjectId`, `ProjectSummary` and `ProjectNotFound`; a summary carries its
  project's rooms, read with eager loading in one query per table, #135) is implemented by
  `Infrastructure/Persistence/EloquentProjectRepository` over `projects`, `project_rooms`, `project_frames` and
  `project_points`; lengths are stored as exact fractions of metres, and a project is read back through the
  aggregate. Another person's project is not found. `ProjectServiceProvider` binds it.
- The editor's JSON API (#104), behind `auth` and `verified`, in `Http/Controllers/Project/`:
  `GET /projects/{project}` (`ProjectController`) answers the project with every element, each frame and point
  with its position, every measure in centimetres as text and a `results` block per room from `MeasureRooms`
  (`ProjectDocument`; each result its value, its unit's symbol and whether rounding changed it); `RoomController`,
  `FrameController` and `PointController` take one change each under `/projects/{project}/rooms/{room}`
  (`POST` adds, `PUT` moves, or retypes a room when it carries `room_type` alone, `DELETE` removes; frames and
  points by `/{position}`), each calling one use case
  with a `RoomRequest`, `FrameRequest` or `PointRequest` that checks only the shape. `ProjectRefusal` maps a
  `ProjectError`: a broken rule is a 422 with its words from `lang/en/projects.php` on the field it concerns
  (`room`, `frame`, `point` or the `ProjectField`), a project, room, frame or point not found a 404, and a
  refusal it does not list throws a `LogicException`. A room is addressed by its name, so `Room` refuses a
  name with a `/`, or `.` or `..` alone, that no `{room}` segment could carry.
- The editor's pages (#119, [ADR 0014](/.context/docs/adr/0014-floor-plan-editor-on-konva.md)), behind `auth`
  and `verified`, in `ProjectPageController`: `GET /projects` (`projects.index`) lists the person's projects
  (`ShowProjects::list`), each with the totals of its rooms' results or "No rooms yet" (#135), with a link to each editor and the form that creates one; `POST /projects`
  (`projects.store`) takes a `ProjectRequest` (name, plan width and depth in centimetres, shape only), calls
  `ManageProjects::create` and opens the new project's editor, a refused field mapped by `ProjectRefusal`;
  `GET /projects/{project}/editor` (`projects.editor`) renders `projects/editor` from the `ProjectDocument`,
  404 for a project that is not the person's. The page loads `resources/js/project-editor.js` with `@vite`,
  which reads the project from the JSON API, draws it with Konva.js and edits it (#120). Its modules live in
  `resources/js/project-editor/`: `api.js` (one call per API change, with the CSRF token of the layout's
  `csrf-token` meta tag, measures as strings in centimetres, a refusal thrown as an `ApiError`),
  `drawing.js` (the plan as draggable groups: a room carries its doors, windows and points, and a drop hands
  the move to the editor), `elements.js` (the elements in keyboard order, their words, the arrow-key move),
  `changes.js` (a change as data, its opposite, and the position of a frame or point found again by what it
  is), `history.js` (undo and redo), `keyboard.js` and `results.js` (the selected room's results in the panel
  beside the plan, and each room's in one line under its name). Every change, undo and redo is sent to the API, then
  the project is read and drawn again with its rooms' results, and the text outline (which gives each room's
  results too) is replaced with the server's; a 422 shows its
  rule in the alert region. The forms beside the canvas add a room, a door or window, or a point; the canvas is
  a focusable `application` region whose selection is announced, and a legend, the shortcuts and the text
  outline describe it. The account layout takes an optional `wide` flag for a page that draws, and carries
  the `csrf-token` meta tag. The strings are in `lang/en/projects.php`.

## Routes

Every route follows [api-conventions.md](api-conventions.md); the exceptions are recorded in
[ADR 0015](/.context/docs/adr/0015-resource-routes-for-the-html-application.md). `routes/web.php` holds
them all. A form's redirect is a `303 See Other`: `Http/Middleware/SeeOtherAfterForm`, last in the `web`
group, turns the `302` that answers a `POST`, `PUT`, `PATCH` or `DELETE` into one.

| Area | Routes |
| --- | --- |
| Public pages | `GET /` (`home`), `GET /about`, `GET /offline`, `GET /manifest.webmanifest`, `GET /up` |
| Tools | `GET /tools/unit-converter`, `POST /tools/unit-converter/conversions`; `GET /tools/calculators`, `GET /tools/calculators/{calculator}`, `POST /tools/calculators/{calculator}/results`. A computation stores nothing and answers 200 with the page (or JSON) |
| Authentication (framework paths, ADR 0015) | `GET`/`POST /register`, `GET`/`POST /login`, `POST /logout`, `GET`/`POST /forgot-password`, `GET /reset-password/{token}`, `POST /reset-password`, `GET /email/verify`, `GET /email/verify/{id}/{hash}`, `POST /email/verification-notification` |
| Profile | `GET /profile`, `PUT /profile/details`, `PUT /profile/password`, `PUT /profile/preferences`, `DELETE /profile` (deactivation), `GET`/`PUT /profile/images/{kind}` |
| Shop and licence | `GET /licence`, `GET /shop`, `GET /shop/packages/{package}`, `GET /shop/custom`, `POST /shop/purchases` |
| Agenda | `GET /agenda/events` (a month or a search; `?format=pdf\|txt` downloads every event), `POST /agenda/events`, `GET /agenda/events/{event}/edit`, `PUT`/`DELETE /agenda/events/{event}`; `GET /agenda` redirects to `/agenda/events` with `301` |
| Files | `GET /files`, `POST /files`, `GET /files/{file}` (properties), `GET /files/{file}/content`, `DELETE /files/{file}`; `POST /files/folders`, `GET /files/folders/{folder}`, `GET /files/folders/{folder}/archive` (zip), `DELETE /files/folders/{folder}` |
| Feedback | `GET /feedback`, `POST /feedback` |
| Projects, pages | `GET /projects`, `POST /projects`, `GET /projects/{project}/editor` |
| Projects, JSON API | `GET /projects/{project}`; `POST /projects/{project}/rooms`, `PUT`/`DELETE /projects/{project}/rooms/{room}`; `POST /projects/{project}/rooms/{room}/frames` and `/points`, `PUT`/`DELETE` on `/frames/{position}` and `/points/{position}` |
| Admin panel | Filament's own routes under `/admin` |

## Errors

Domain and Application code throws its own exception classes, one per failure the caller can act
on (`InvalidDimension`, `LicenceExpired`). PHPStan treats every exception in `App\` as **checked**
(`phpstan.neon`, `exceptions.checkedExceptionRegexes`): a method that throws one, or lets one escape,
declares it with `@throws`, so the caller sees it in the signature. Http maps them to responses.

## Current state

E0 laid the foundation: the folders, the rules, the gate. E1 (#4) added the physical quantities
(`app/Domain/Quantity/`) and the unit converter, the first use case (`app/Application/UnitConversion/`)
and the first controller (`app/Http/Controllers/Tools/`). E2 (#5) added the calculator contract and
the twelve electrical calculators (`app/Domain/Calculator/`), the use case that runs any of them
(`app/Application/Calculation/`) and their JSON endpoint. E3 (#6) added twelve general calculators on
the same contract, so every 2015 calculation tool, web or mobile, is in the catalogue (the mobile
spirit level reads a sensor and is not a calculation; see [tech-debt.md](tech-debt.md)). E4 (#7) added
the accounts (see "Accounts" above), the first repository and the first pages behind sign-in. E5 (#8)
added the packages, the licences and the shop (see "Packages and licences" above): every tool is now
behind the `use-tool` gate. E8 (#11) started with the admin panel, its user management, the catalogue of tools and packages and the dashboard (see "Admin panel" above). E9 (#12) added the calculator pages, the accessibility pass, the feedback form (see "Feedback" above), the installable app (see "Installable app" above) and the About page (see "About page" above). E6 (#9) started with the project domain and its geometry rules, then its use cases and storage, the editor's JSON API, and the project list, the editor page that draws a saved plan, and editing it on the canvas with undo and redo (see "Projects" above). The rest
is the context-base tooling in `app/Console/` (`context:export`, `context:check`) and the framework
defaults.
