# 0013. Projects stored whole, one row per element, with every length as an exact fraction of metres

- Status: Accepted
- Date: 2026-12-05
- Issues: #103 (E6, part of #9)

## Context

ADR 0012 made the electrical project one immutable aggregate: a plan, its rooms, the doors and windows
on their walls and the electrical points inside them, every measure a `Length` held as an exact
`BigRational` (ADR 0002). The 2015 original kept the plan in `tb_projeto`, `tb_comodo`, `tb_esquadria`
and `tb_ponto_eletrico`, and stored whatever the page sent, in floats.

The use cases of #103 create, change, save and reopen a project, and saving then reopening must give back
the same project, element by element. Only the owner reads or changes a project (ADR 0007 set the same
rule for events and files: another person's is not found).

## Decision

- **Domain.** `ProjectRepository` is the port: `add`, `get(owner, id)`, `update(id, project)` (the row must
  be the project owner's), `delete(owner, id)` and `summaries(owner)`, a list of `ProjectSummary` (id and
  name) by name. `ProjectId` is positive; an id below 1, another person's project and a missing one all throw
  `ProjectNotFound`. A frame or point is addressed by its position in its room (from 0), so `Room` and
  `Project` gain `withFrameMoved`, `withoutFrame`, `withPointMoved` and `withoutPoint`, refusing a position
  with `FrameNotFound` or `PointNotFound`.
- **Application.** `ManageProjects` (create, rename, delete), `ShowProjects` (list, open), `EditRooms`,
  `EditFrames` and `EditPoints` (add, move, remove). Each change reads the owner's project, applies one
  change of the aggregate and stores the result, so a refused change stores nothing. Measures arrive as
  text in centimetres and `Centimetres` reads them exactly, refusing a text that is not a number on its
  `ProjectField`.
- **Infrastructure.** `EloquentProjectRepository` over `projects`, `project_rooms`, `project_frames` and
  `project_points`, each element with its `position`, deleted with its parent (`ON DELETE CASCADE`). A length
  is stored as the reduced fraction of metres (`"5/2"`, `"1/3"`) in a text column. `update` rewrites the
  project's row and replaces its rooms, frames and points in one transaction. Reading back rebuilds the
  project through `Project::start`, `withRoom`, `withFrame` and `withPoint`, so stored rows obey the same
  rules as a new change; rows the rules refuse throw `UnexpectedValueException`.
- **Providers.** `ProjectServiceProvider` binds the port and builds the use cases.

## Alternatives considered

- **`DECIMAL` columns in centimetres.** A third of a metre, or any length a later operation divides, would be
  rounded on save, and the project would not read back unchanged.
- **The whole project as one JSON column.** One write and one read, but the elements could not be counted or
  queried by the admin panel and the reports, and the database would not check them at all.
- **Diffing the rooms, frames and points on save instead of replacing them.** Rooms are found by name and
  elements by position, so there is no stable row identity to diff against; a project holds tens of rows, so
  rewriting them costs little.
- **Identifying frames and points by a generated id.** The aggregate would carry storage ids, and every new
  element would need one before it is saved; a position is what the editor shows.

## Consequences

- A project reads back exactly as it was saved, whatever lengths it holds.
- The row ids of rooms, frames and points change on every save; nothing may refer to them from outside the
  project. A later feature that needs a lasting reference to an element (a circuit naming its outlets) adds an
  identity to the aggregate first.
- Two saves of the same project at once: the last one wins whole. There is no optimistic locking yet; the
  editor of E6 sends one change at a time.
- Removing a frame or a point moves the ones after it one position up, so the editor reads positions again
  after a removal.
