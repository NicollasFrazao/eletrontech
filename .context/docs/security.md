---
type: doc
name: security
description: What the 2015 original got wrong, the rules v2 follows, the automated checks and how to report a vulnerability
category: security
generated: 2026-11-02
status: filled
scaffoldVersion: "2.0.0"
---

# Security

## Lessons from the original

The 2015 code (tag `v1`) is kept for reference only. Never copy these patterns:

| In v1 | In v2 |
| --- | --- |
| Passwords stored Base64-encoded | Laravel's `hashed` cast (bcrypt); never store or log a password |
| SQL built by string concatenation, `mysql_escape_string` in places | Eloquent and the query builder with bindings only; no raw SQL with interpolated input |
| Session checks repeated by hand in each page | Auth middleware on route groups; policies for ownership (a user's files, events, projects) |
| Connection credentials in seven `Conexao.php` files | `.env` only; `.env` is git-ignored, `.env.example` holds no secret |
| File downloads blocked by extension (`.php`, `.html`) | Files stored outside `public/` on a private disk, served through a controller that checks ownership, with a forced download content type |
| No CSRF protection | Laravel's CSRF middleware on every web form |
| Login lockout planned (NF 1.4) but weak; a fixed `sleep(3)` | Five failed sign-ins per email and address a minute; sign-up, recovery, verification and uploads throttled |
| Recovery emailed the password itself; the confirmation link carried a Base64 id that anyone could forge | The framework's password broker (hashed, expiring tokens) and signed verification links |
| "Keep me signed in" cookie held the email and the Base64 password | The framework's remember-me token, replaced whenever the password changes |
| Changing the password did not ask for the current one; deactivation and profile edits took the user id from the request | The current password is asked for; every account action works on the session's account only |
| The basic calculator ran the typed text with JavaScript's `eval` | A parser of our own that accepts only numbers, four operators and brackets ([ADR 0004](/.context/docs/adr/0004-arithmetic-expressions-without-eval.md)); no `eval` anywhere |

## Rules

- Every route that touches a user's data is behind `auth` and checks ownership with a policy.
- Validation in form requests; the domain validates its own invariants again.
- Never `eval` or `create_function` anything a person typed; text a tool must interpret goes through a
  grammar of its own with a length limit (the basic calculator's `Expression`).
- Uploaded files: size and MIME limits, random stored names, never executed, never under `public/`.
- Output in Blade with `{{ }}`; `{!! !!}` only for HTML the application generated itself.
- Secrets never in code, tests, logs or fixtures. The `APP_KEY` in `phpunit.xml` is test-only.
- A sign-in answers the same for an unknown email and a wrong password, and spends one hash check
  either way; the recovery form answers the same whether or not the email has an account.
- Closing an account erases its CPF, email, phone, password and pictures; the name and the activity
  log stay ([ADR 0005](/.context/docs/adr/0005-accounts.md)).
- Every tool route checks the `use-tool` gate: the person's licence runs and covers the tool. The
  pages that list tools are not the check ([ADR 0006](/.context/docs/adr/0006-packages-and-licences.md)).
- A purchase is confirmed by checking the password's hash on the server; the buyer is the session's.
- Uploads ([ADR 0007](/.context/docs/adr/0007-events-and-files.md)):
  - an allow-list of types, checked on both the extension and the media type libmagic reads from the
    bytes;
  - 10 MiB a file and 100 MiB a person;
  - stored on the private disk under random keys, so a name never reaches a path;
  - sent back as attachments with `nosniff`;
  - another person's event, folder or file is not found.
- Projects ([ADR 0013](/.context/docs/adr/0013-project-persistence.md)): every use case reads the project
  through `ProjectRepository::get(owner, id)`, limited to the owner's rows, and stores it only over a row of
  the same owner; another person's project is not found, so no one learns which ids exist.
  The editor's JSON API (#104) and its pages (#119, the project list and the editor) are behind `auth` and
  `verified`: a guest is sent to the sign-in page, and another person's project answers 404, as a missing one
  does. The list shows only the person's own projects, and the editor's script reads and changes the project
  only through the API, with the session's cookie and the CSRF token of the page's `csrf-token` meta tag, so it
  sees and does nothing the API would refuse. The script writes the API's words with `textContent`, never as
  HTML.
- PDFs are made by `Infrastructure\Reports\PdfRenderer` only, with Dompdf's remote files and inline
  PHP turned off, so a name or a title typed by a person cannot make it fetch a URL or run code.
- The admin panel's PDF reports (#59) leave out the CPF and the phone: a file that leaves the panel
  carries only the name, the email, the role and the status, or the activity entries.
- The service worker keeps only what the server marks with `X-Offline-Cache: store`: a GET of a public
  page read by a guest, answered 200, setting no cookie but the session and XSRF ones. A page for a
  signed-in person, a page behind `auth`, a form post, a redirect and a response with a cookie of its
  own are never kept, so one account's data is never served from the cache; a new public page joins
  `MarkOfflineCacheable::PAGES` only if it shows nothing of an account
  ([ADR 0011](/.context/docs/adr/0011-installable-app-and-offline.md)).
- Personal data (CPF, birth date, phone in the original data dictionary) is collected only when a
  feature needs it. The sign-up (E4) takes the CPF and one phone; it does not take the sex or the
  birth date the original asked for.

## Automated checks

- `composer audit` (CI job `composer-audit`) and `npm audit --omit=dev --audit-level=high`
  (`npm-audit`) on every pull request.
- Dependabot for Composer, npm, GitHub Actions and the Docker images, weekly.
- CodeQL for the JavaScript (`.github/workflows/codeql.yml`). CodeQL has no PHP analyser; PHP is
  covered by Larastan at max level with `phpstan-strict-rules`.
- GitHub secret scanning and push protection on the repository.

## Reporting a vulnerability

See [SECURITY.md](/SECURITY.md): private vulnerability reporting on GitHub, not a public issue.
