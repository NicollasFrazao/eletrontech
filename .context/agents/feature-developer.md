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

## Where the pieces go

The feedback form (#75) is the model; copy its shape:

- **Domain** `app/Domain/Feedback/`: the `Feedback` value object, `FeedbackSubject`, the `InvalidFeedback`
  error and the `FeedbackBox` port. No Laravel, no Carbon.
- **Application** `app/Application/Feedback/`: one handler, `SendFeedback`, taking a `FeedbackInput` DTO;
  the date comes from the `Clock` port, never `now()`.
- **Infrastructure**: `Persistence/EloquentFeedbackBox` with its model `Persistence/Eloquent/FeedbackRecord`;
  the admin screen in `Filament/Feedback/`, registered in `AdminPanelProvider`.
- **Http**: `FeedbackController` and `FeedbackRequest`; the controller only maps a domain refusal onto its field.
- **Providers**: a `FeedbackServiceProvider` binds the port, listed in `bootstrap/providers.php`.
- **Docs**: what [development-conventions.md](../docs/development-conventions.md) asks of a feature.

## Rules that broke before

- **Run the gate without Docker**: `make gate PHP=`; without `make`, run its scripts in order and say so.
- **Date new files today** (#77): migrations and ADRs carry today's date; to order a file after another
  of the same day, raise the sequence (`_000006` after `_000005`), never the date.
- **No `composer update`** outside a dependency change; an advisory fix updates only the named packages (#74).
- **A new tool sits behind `can:use-tool,<tool-id>`**, its row seeded in `tools` and `package_tool` by a migration.

## Tests

Unit tests run handlers on the in-memory adapters of `tests/Support/<Area>/`; feature tests go over HTTP
on MySQL (`RefreshDatabase`), success path and each refusal. `composer test:coverage` keeps `app/` at 80%.
