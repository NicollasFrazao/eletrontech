# 0011. An installable app whose service worker keeps guests' public pages, while calculations stay on the server

- Status: Accepted
- Date: 2026-12-05
- Issues: #101 (E9, part of #12)

## Context

The 2015 original had a separate mobile site and nothing that worked without a network. E9 makes one
responsive interface (#12); its optional item is an app a phone can install, whose pages open offline
once they were opened.

Every rule of a calculation lives in the PHP domain (ADR 0003), computed exactly with `Brick\Math`
(ADR 0002), and a calculation needs a licence that covers the tool (ADR 0006), checked by the
`use-tool` gate on the POST route. The public pages (home, unit converter, the calculator list and each
calculator page) are open to everyone, and they are rendered differently for a signed-in person (the
CSRF token of their session, links to their profile, night mode).

A service worker cannot read `Set-Cookie`: the browser hides it from `fetch` responses. Whether a
response belongs to someone has to be decided on the server.

## Decision

- **The manifest.** `GET /manifest.webmanifest` (`Http\Controllers\InstallableApp\ManifestController`)
  answers `application/manifest+json`: the name from `lang/en/installable-app.php`, `display:
  standalone`, start URL and scope `/`, the theme and background colour `#0f172a`, and three PNG icons
  in `public/icons/` (192 and 512 pixels, and a 512-pixel maskable one), plus an Apple touch icon.
  `resources/views/components/app-head.blade.php` links them, and loads the static `public/register-sw.js` with a plain
  `<script defer>`, from the head of the home page, the unit converter and the account layout.
- **The service worker** is the static `public/sw.js`, outside Vite's build so its scope is the whole
  site, registered by `public/register-sw.js` on load:
  - at install it keeps the offline page, fetched without cookies, and every file Vite's
    `/build/manifest.json` lists; built assets are then read cache-first, since their names carry a hash;
  - pages (navigations) are read network-first; offline, the page kept before is shown, or the offline
    page when none was kept;
  - a form post goes to the network and is never kept; offline, it shows the offline page;
  - a new version renames its caches (`eletrontech-assets-v1`, `eletrontech-pages-v1`), and activation
    deletes the others.
- **The server decides what may be kept.** `Http\Middleware\MarkOfflineCacheable`, first in the `web`
  group so it sees every cookie the response sets, adds `X-Offline-Cache: store` to a response only
  when it is a GET of one of the public pages (`home`, `about` since #113, `offline`, `tools.unit-converter`,
  `tools.calculators`, `tools.calculators.show`), read by a guest, answered 200, and setting no cookie
  but the session and `XSRF-TOKEN` ones every web response sets. The worker keeps a page only with that
  header and never a redirected one. A page rendered for a signed-in person, a page behind `auth`, a
  form post, a redirect, an error and a response that sets a cookie of its own are never kept, so one
  account's data is never served from the cache.
- **The offline page.** `GET /offline` (`resources/views/offline.blade.php`, in the account layout)
  says in plain words that the page needs a connection and that a calculation needs one too. It holds
  nothing of an account.
- **Calculations stay on the server.** Offline, a calculator page that was opened before opens, and its
  form posts to the network; without one, the offline page answers. No rule is copied to JavaScript.

## Alternatives considered

- **Calculating in the browser when offline.** Every rule would exist twice, in PHP and in JavaScript,
  and the two would drift; exact arithmetic would need a JavaScript library of its own; and the
  licence check and the record of each use (ADR 0006) would be skipped offline.
- **Caching every page a signed-in person opens, and emptying the cache on sign-out.** A session can end
  without a sign-out (it expires, or the account is closed), and the cache would then show one
  person's page to whoever uses the device next.
- **Deciding in the worker by the URL alone.** The same URL is a guest's page or a person's page, and
  the worker cannot see the cookies that tell them apart.
- **A worker built by Vite (a plugin such as `vite-plugin-pwa`).** A dependency and its generated code
  for a worker of some 150 lines; a built file would also sit under `/build/`, outside the root scope
  without a `Service-Worker-Allowed` header.

- **Registering the worker from `resources/js/app.js` with `@vite`.** Every page that loads it would
  need `public/build/manifest.json` or a running `npm run dev`; nothing in `make setup` or `docker
  compose up` builds the assets, so a fresh clone would answer every page with a 500 while `/up` still
  reports healthy. A static script of ten lines needs no build.

## Consequences

- A guest's public pages open offline once opened. A signed-in person gets the offline page for a page
  they have not opened as a guest, a trade made for the rule above.
- A new public page that should open offline is added to `MarkOfflineCacheable::PAGES`; a page that
  shows anything of an account must never be.
- A change to `public/sw.js` that changes what is cached raises `VERSION`, so the old caches are
  dropped.
- The pages need no build of the assets. Without one, `/build/manifest.json` is missing and the worker
  keeps only the pages and the offline page; once the assets are built (`npm run build`, which a
  production release must run when the pages load Vite assets), it keeps them too.
- A page kept offline carries the CSRF token of the guest session that was active when it was kept. If
  the person later signs in or that session expires, opens the page offline and submits its form once
  the network is back, the post fails with 419 (Page Expired); reloading the page fixes it.
- The service worker has no automated browser test; CI does not run a browser
  ([tech-debt.md](../tech-debt.md)).
