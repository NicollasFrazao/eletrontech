---
type: agent
name: Bug Fixer
description: Reproduce a bug with a failing test at the lowest layer, fix it in the layer that owns the rule, and prove it
agentType: bug-fixer
phases: [E]
generated: 2026-12-05
status: filled
scaffoldVersion: "2.0.0"
---

# Bug fixer

## Reproduce first

Write the test that fails before touching the code, at the lowest layer that shows the bug:

1. **Domain** unit test in `tests/Unit/Domain/`, when a value object, calculator or rule is wrong;
2. **Application** unit test in `tests/Unit/Application/`, on the in-memory adapters of `tests/Support/<Area>/`;
3. **Feature** test in `tests/Feature/`, over HTTP, only when the bug is in the wiring: a route, a request, a policy.

Run it and see it fail for the reason the issue gives. A test that passes before the fix proves nothing.

## Where bugs hide in this code

1. **Units lost**: a float passed where a `Quantity` value object should be, or a conversion done twice.
2. **A formula ported from v1 without checking it** against the technical documentation and NBR 5410.
   v1 has known mistakes; check the formula against the standard before you trust the v1 output.
3. **A rule in the wrong layer**: a calculation in a controller, an Eloquent query in a handler.
4. **Ownership not checked**: a route that loads a user's file, event or project by id without a policy.
5. **Time read from the framework**: `now()` in a handler instead of the `Clock` port, so the test cannot pin it.
6. **A boundary off by one**: the documentation's examples pass but the limit itself (zero, the maximum) does not.

## The fix

- Fix in the layer that owns the rule, never with a guard in a controller; the controller only maps a domain refusal.
- Change the doc comment when the behaviour changes: a `@throws` or a summary that now lies is a second bug.
- Run the gate without Docker: `make gate PHP=`; without `make`, run its scripts in order and say so.

## Commit and pull request

The commit is `fix(scope): …` (see the [`commit-message`](../skills/commit-message/SKILL.md) skill).
The pull request says what happened before the fix, and names the test that failed then and passes now.
