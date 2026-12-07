# 0015. Resource routes for the HTML application: nouns and Laravel's resource actions, a 303 after every form, the agenda export as a download

- Status: Accepted
- Date: 2026-12-07
- Issues: #111

## Context

The .context template now carries a normative [api-conventions.md](../api-conventions.md) that every
repository with HTTP routes follows. EletronTech renders HTML, so its "HTML routes" section applies: a
URL names a resource, never an action; the methods are Laravel's resource actions (`index`, `create`,
`store`, `show`, `edit`, `update`, `destroy`); a form's redirect is a `303 See Other`; a download is a
`GET` of the resource.

Several routes broke those rules: verbs in the path (`/profile/deactivate`, `/agenda/export/{format}`,
`/files/{file}/download`), a `POST` that replaced an image at a known URL, `POST` to a tool's page for a
computation, and an agenda collection named by its area (`/agenda`) rather than its events. Laravel
redirects with `302`, which leaves the method of the next request to the client.

[ADR 0007](0007-events-and-files.md) kept an export of the events in the person's folder "Events", as
2015 did. A `GET` must be safe, so a download of the events cannot also store a file.

## Decision

- **Http, the routes** (`routes/web.php`):

  | Before | After | Route name |
  | --- | --- | --- |
  | `POST /profile/deactivate` | `DELETE /profile` (`@method`) | `profile.destroy` |
  | `POST /profile/images/{kind}` | `PUT /profile/images/{kind}` (`@method`) | `profile.images.update` |
  | `POST /tools/unit-converter` | `POST /tools/unit-converter/conversions`, 200 with the page | `tools.unit-converter.conversions.store` |
  | `POST /tools/calculators/{calculator}` | `POST /tools/calculators/{calculator}/results`, 200 with the page | `tools.calculators.results.store` |
  | `GET /agenda` | `GET /agenda/events`; `/agenda` redirects there with `301` | `agenda.events.index` |
  | `POST /agenda/export/{format}` | `GET /agenda/events?format=pdf\|txt` | `agenda.events.index` |
  | `GET /files/{file}/download` | `GET /files/{file}/content` | `files.content` |
  | `GET /files/folders/{folder}/download` | `GET /files/folders/{folder}/archive` | `files.folders.archive` |

  The old paths are gone: a path nothing answers on is a 404, and a path that still has a `GET` (a tool's
  page, a profile picture) answers a `POST` with 405.
- **Http, post/redirect/get:** `App\Http\Middleware\SeeOtherAfterForm`, last in the `web` group, turns
  the `302` of a redirect that answers a `POST`, `PUT`, `PATCH` or `DELETE` into a `303`, for a form
  accepted or refused alike. A redirect after a `GET` (a guest sent to sign in) and the permanent
  redirect of `/agenda` keep their status. One middleware, rather than a status on every `redirect()`,
  so that a new controller cannot forget it.
- **Application, the export:** `ExportEvents` renders the document and returns a `Download`
  (`events-<date>-<time>.pdf|txt`, the format's media type) that `EventController::index` sends through
  `Attachment`. It stores nothing; the export into the folder "Events" of ADR 0007 is withdrawn, and
  `FileWriter::rootFolder`, which only it used, with it. An unknown `format` answers 404, as an unknown
  month does.
- **Exceptions to api-conventions.md**, kept on purpose:
  - Laravel's authentication routes (`/register`, `/login`, `/logout`, `/forgot-password`,
    `/reset-password/{token}`, `/reset-password`, `/email/verify`, `/email/verify/{id}/{hash}`,
    `/email/verification-notification`) keep the paths and names the framework, its password broker and
    its verification notification expect. Renaming them buys nothing a person sees and costs every
    framework default that points at them.
  - The floor-plan editor's JSON API (`/projects/{project}/...`, [ADR 0013](0013-project-persistence.md))
    is the private back end of one page, on the same origin with the session cookie. It follows the
    resource naming and the methods, but not the `/v1` prefix, problem details, idempotency keys, ETags
    or an OpenAPI contract; those come with a public API, if one is ever offered.
  - `GET /projects/{project}/editor` ([ADR 0014](0014-floor-plan-editor-on-konva.md)) names the page
    that edits a project, the counterpart of Laravel's `edit` action, which this page does not fit: it
    edits the plan on a canvas, not in a form.

## Alternatives considered

- **Keep `POST /agenda/export/{format}` storing the file and redirecting**, or a `GET` that stores it.
  The first keeps a verb in the path; the second is an unsafe `GET`, which a prefetch or a reload would
  repeat. A person who wants the document in the file manager uploads it.
- **A `303` written in each controller** (`redirect()->route(..., status: 303)`). Every new form would
  have to remember it, and Laravel's own redirect of a refused form request would stay a `302`.
- **`Accept` to choose the export format**, as the JSON part of api-conventions.md says. A link in a page
  cannot set `Accept`; the "HTML routes" section names the `format` query parameter for this case.
- **Move the authentication routes under a resource** (`DELETE /session` for sign-out). It departs from
  every Laravel starter kit and from the names the framework's notifications use, for no gain to a
  person.

## Consequences

- A link or bookmark to `/agenda` keeps working through the `301`; links to the other old paths break.
  They were only in the pages, which move with the routes.
- The agenda export is a plain link with `download`; the page no longer shows an error for an export,
  since there is no quota or name to refuse.
- Every new route follows [api-conventions.md](../api-conventions.md) and is added to the route map in
  [architecture.md](../architecture.md#routes); a route that cannot needs an ADR of its own.
