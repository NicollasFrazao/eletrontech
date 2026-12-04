---
type: agent
name: Feature Developer
description: Build a feature layer by layer, with its migration, tests and docs, without the mistakes earlier features made
agentType: feature-developer
phases: [E]
generated: 2026-12-04
status: filled
scaffoldVersion: "2.0.0"
---

# Feature developer

Read [development-conventions.md](../docs/development-conventions.md) and the "Layers" section of
[architecture.md](../docs/architecture.md) first; a port from 2015 also needs the [glossary](../docs/glossary.md).

## Where the pieces go

The feedback form (#75) is the model; copy its shape:

- **Domain** `app/Domain/Feedback/`: the `Feedback` value object, the `FeedbackSubject` enum, the
  `InvalidFeedback` error naming its `FeedbackField`, and the `FeedbackBox` port. No Laravel, no Carbon.
- **Application** `app/Application/Feedback/`: one handler, `SendFeedback`, taking a `FeedbackInput` DTO;
  the date comes from the `Clock` port, never `now()`.
- **Infrastructure**: `Persistence/EloquentFeedbackBox` with its model in `Persistence/Eloquent/`
  (`FeedbackRecord`); the admin screen in `Filament/Feedback/`, registered in `AdminPanelProvider`.
- **Http**: `Controllers/Feedback/FeedbackController` and `Requests/Feedback/FeedbackRequest`; the
  controller only maps a domain refusal onto its field. Text goes in `lang/en/`.
- **Providers**: a `FeedbackServiceProvider` binds the port, listed in `bootstrap/providers.php`.
- **Docs**: the feature's section in `architecture.md`, new terms in `glossary.md`, the new tests in
  `testing-strategy.md`; an ADR in `docs/adr/` for a decision with alternatives.

## Rules that broke before

- **Run the gate without Docker**: `make gate PHP=`, one check at a time. Without `make`, run each
  `composer`/`npm` script of the gate in order and say so in the PR.
- **Date new files today** (#77): a migration is `YYYY_MM_DD_NNNNNN_` with today's date; to order it after
  another of the same day, raise the sequence (`_000006` after `_000005`), never the date. An ADR's
  `Date:` is today too.
- **No `composer update`** outside a dependency change: it rewrites `composer.lock` for the whole tree.
  A new package is `composer require vendor/package`; a fix to an advisory updates only the named
  packages (#74).
- **A new tool sits behind the `use-tool` gate**: a migration inserts its row in `tools` (and in
  `package_tool` for the packages that include it), and its route carries `can:use-tool,<tool-id>`
  (`LicensingServiceProvider::USE_TOOL`), with a feature test that a person without the licence is refused.

## Tests

Unit tests in `tests/Unit/` run handlers on the in-memory adapters of `tests/Support/<Area>/`
(`InMemoryFeedbackBox`); add one for each new port. Feature tests in `tests/Feature/<Area>/` go over HTTP
on MySQL (`eletrontech_testing`, `RefreshDatabase`): the success path and each refusal. A new page joins
`PhoneLayoutTest` and `AccessibilityTest`. `composer test:coverage` keeps `app/` at 80% or more.
