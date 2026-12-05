# 0011. The electrical project as one immutable aggregate that checks the floor plan's geometry on every change

- Status: Accepted
- Date: 2026-12-05
- Issues: #102 (E6, the floor-plan editor, #9)

## Context

2015's project diagramming (screen F17) kept a project (`tb_projeto`) with its rooms (`tb_comodo`),
door and window frames (`tb_esquadria`) and electrical points (`tb_ponto_eletrico`, with `tb_tug`,
`tb_tue` and `tb_interruptor`). The canvas drew them, but nothing on the server checked that a room lay
inside the plan, that two rooms did not overlap, or that a door fitted its wall: whatever the page sent
was stored.

E6 rebuilds the editor. The other issues of E6 (use cases, storage, the canvas, the NBR 5410 checks)
need one model to build on, with the geometry rules in the domain, where a unit test reaches them. ADR
0001 keeps the domain free of the framework; ADR 0002 gives it exact lengths and areas (`Quantity`).

## Decision

- **One aggregate.** `App\Domain\Project\Project` holds a name (1 to 100 characters), the owner's
  `AccountId`, a `PlanSize` and its list of `Room`s. A `Room` holds its name (1 to 50 characters), its
  `Footprint`, its `Frame`s and its `ElectricalPoint`s. Every change goes through `Project`
  (`withRoom`, `withRoomPlacedOn`, `withRoomRenamed`, `withoutRoom`, `withFrame`, `withPoint`,
  `resized`, `renamed`) and returns a new project; the old one is unchanged.
- **Exact lengths.** Every measure is a `Length` of the `Quantity` module, and `Footprint::area()` an
  `Area`, the way the calculators do. The plan is drawn in centimetres, but the model takes any unit.
- **Coordinates.** x grows to the right and y downwards from the plan's top-left corner, as on a
  canvas. A `Footprint` is a room's top-left corner, width and depth. A frame's offset runs along its
  `Wall` (`Top`, `Right`, `Bottom`, `Left`) from the wall's left or top end, and a point is measured
  from its room's top-left corner, so frames and points move with their room.
- **The rules, checked on every change:**
  - a room lies inside the plan (`RoomOutsidePlan`), on adding, moving, resizing it, and on resizing
    the plan;
  - two rooms do not overlap (`RoomsOverlap`); sharing a wall or a corner is not overlapping, since
    the interiors are compared with strict inequalities;
  - a frame starts on its wall and ends before the wall does (`FrameDoesNotFit`), and a point lies
    inside its room, on a wall included (`PointOutsideRoom`); both are checked again when a room is
    moved or resized;
  - a room is found by its name, unique in the project without regard to case (`RoomNameTaken`,
    `RoomNotFound`);
  - a value wrong on its own (an empty name, a width or depth not above zero) is
    `InvalidProjectData`, naming its `ProjectField`.
- Every refusal is a `ProjectError`, a `DomainException` the edges map to an answer.
- The kinds are enums: `FrameKind` (door, window) and `ElectricalPointKind` (general-purpose outlet,
  specific-purpose outlet, switch, light point).

## Alternatives considered

- **Mutable entities with setters.** A failed change could leave a project half changed; the immutable
  aggregate makes every change all or nothing, as `Account` already does.
- **Points in plan coordinates.** Moving a room would then mean moving each of its points; relative
  positions keep them in place and make "inside the room" a check against the room alone.
- **Rooms by a generated id.** Nothing stores projects yet, so there is no id to give; the name is
  what the person sees and must be unique anyway. Storage may add an id later without changing the
  rules.
- **Geometry in the use cases or the canvas.** The 2015 version trusted the page; a rule outside the
  aggregate can be skipped by the next caller.

## Consequences

- The use cases and storage of E6 only read and write this model; they hold no geometry.
- The domain does not check yet that two frames on one wall do not overlap, nor a frame's height or a
  wall's thickness (the 2015 tables had them); a later issue of E6 adds them to the same aggregate.
- The classes are marked `@api` until the use cases call them, so the dead-code check of PHPStan
  accepts them.
