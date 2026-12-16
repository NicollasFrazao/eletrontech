# Architecture decision records

One file per decision that shaped the code and would be expensive to reverse. Each says what was
decided, what else was considered, and what it costs. A superseded record stays, marked as such.

New records copy [TEMPLATE.md](TEMPLATE.md), take the next number, carry the date they are written,
and add their row here in the same pull request.

| # | Decision | Status |
| --- | --- | --- |
| [0001](0001-layered-architecture.md) | Layered architecture with Laravel only at the edges, enforced by Deptrac | Accepted |
| [0002](0002-exact-arithmetic-for-quantities.md) | Exact arithmetic for physical quantities with brick/math; amends 0001 so the Domain may use `Brick\Math` | Accepted |
| [0003](0003-calculators-behind-one-contract.md) | Calculators as interchangeable domain services behind one `Calculator` contract, with a catalogue, an input schema and NBR 5410 tables as data | Accepted |
| [0004](0004-arithmetic-expressions-without-eval.md) | Arithmetic expressions evaluated exactly by a recursive-descent parser of our own, never `eval`; a text input kind for the calculator contract | Accepted |
| [0005](0005-accounts.md) | Accounts in the domain (CPF, phone, deactivation for 30 days, closure that erases), Laravel's guard and password broker at the edge | Accepted |
| [0006](0006-packages-and-licences.md) | Packages and licences in the domain (initial seven days, extension of the same running package), one `use-tool` gate for every tool, reference data in migrations | Accepted |
| [0007](0007-events-and-files.md) | Events and files owned by their person (another person's is not found), contents under random keys, an allow-list checked on the content, downloads as attachments, PDF with Dompdf | Accepted; amended by 0015 |
| [0008](0008-admin-panel-and-roles.md) | The admin panel with Filament at `/admin`, open to a confirmed administrator only; the role is an enum column on the account's row, asked through one use case | Accepted |
| [0009](0009-admin-user-management.md) | User management in the admin panel: the Filament resource in Infrastructure, every change through a use case, deletion as closure, no action on one's own account | Accepted |
| [0010](0010-admin-catalogue.md) | The catalogue in the admin panel: ready-made packages with a price and days, the free one without, tools renamed but not created, every write through the licensing domain | Accepted |
| [0011](0011-installable-app-and-offline.md) | An installable app: a manifest, a service worker that keeps only guests' public pages (the server marks them) and shows an offline page; calculations stay on the server | Accepted |
| [0012](0012-project-domain-and-plan-geometry.md) | The electrical project as one immutable aggregate: rooms, frames and points in exact lengths, every change checked against the plan's geometry (inside the plan, no overlap, frames on their wall, points in their room) | Accepted |
| [0013](0013-project-persistence.md) | Projects stored whole through a `ProjectRepository`, one row per room, frame and point with its position, every length an exact fraction of metres; only the owner finds a project | Accepted |
| [0014](0014-floor-plan-editor-on-konva.md) | The floor-plan editor draws with Konva.js from the saved project, redraws it whole after every change, and undoes a change with the opposite API change | Accepted |
| [0015](0015-resource-routes-for-the-html-application.md) | Resource routes for the HTML application: nouns and Laravel's resource actions, a 303 after every form, the agenda export as a download, the authentication routes and the editor's JSON API as recorded exceptions | Accepted |
| [0016](0016-public-demo-on-one-aws-instance.md) | The public demo on one AWS ARM instance with Docker Compose: a production image on FrankenPHP behind Caddy for TLS, no RDS, load balancer or NAT, caches built at start, deployed by hand | Accepted |
