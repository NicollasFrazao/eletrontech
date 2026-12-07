# 0014. The floor-plan editor draws the saved project with Konva.js, redraws it whole after every change, and undoes a change with the opposite API change

- Status: Accepted
- Date: 2026-12-07
- Issues: #119 and #120 (E6, part of #105 and #9)

## Context

The 2015 original drew the plan (screen F17) on a canvas written by hand, and the page held the state:
whatever it had drawn was saved, and nothing on the server checked it. ADR 0012 moved the geometry rules
into the `Project` aggregate, ADR 0013 stored it, and #104 gave the editor a JSON API with one route per
change, each answering 422 with the broken rule or 404 for a project that is not the person's.

The editor now needs a page. It draws rooms, doors, windows and four kinds of electrical point at the scale
of the plan, follows the size of the window (a phone included, E9), and later lets the person drag and edit
them (#105). Until now the site had no runtime JavaScript library and no page loaded a Vite asset.

## Decision

- **Konva.js** draws the plan. `konva` is the first runtime npm dependency; `resources/js/project-editor.js`
  is a Vite input loaded only by the editor page with `@vite`, so no other page carries it.
- **The saved state is the truth.** The page reads the project from `GET /projects/{project}` (the JSON API
  of #104) and draws all of it; the canvas holds no state of its own. After every change the editor sends
  the change to the API and draws the project again from what the API answers, never from what it guessed.
  A change the domain refuses is shown with the rule from the 422, and the drawing stays as saved.
- **Redrawn whole.** Each drawing replaces the layer: the plan outline, each room with its name, its doors
  and windows on their walls, and its points as distinct symbols (an outlet a triangle, filled for a
  specific-purpose one; a switch a filled circle; a light point a circle with a cross). The plan is scaled
  to the width of its box and to three quarters of the window's height, and drawn again when either
  changes.
- **Undo is the opposite API change.** Undoing a change sends the change that reverses it (a removal for an
  addition, the old place for a move, an addition for a removal) through the same routes, so the domain
  checks an undo like any other change and nothing is kept on the client but the list of opposites (#120):
  - A change is plain data (add, move or remove of a room, frame or point). It names its room by name and its
    frame or point by what it is (kind and place), never by position: removing renumbers a room's elements and
    adding appends, so the position is found again in the project as last read, right before sending.
  - Removing a room keeps the room as it is then, with its doors, windows and points; undoing it adds the room,
    then each of them. If one is refused, the room is removed again, so a refused undo leaves no half room.
  - A change moves between the undo and redo lists only once the API took it; a refused undo or redo is shown
    and stays where it was. A new change ends what could be redone; the history keeps the last 50 changes and
    lives only as long as the page.
- **Editing (#120).** Forms beside the canvas add a room, a door or window, or a point. A room, frame or point
  is dragged on the canvas; the drop is sent as a move (a room's footprint, a frame's nearest wall and offset,
  a point's place), in whole centimetres. Every change sends the CSRF token of the page's meta tag.
- **Accessibility.** The canvas is a focusable `application` region with a label: Tab and Shift+Tab walk its
  elements and leave it past either end, the arrow keys move the selected one by 10 cm, Delete removes it,
  Escape clears the selection, and Ctrl+Z, Ctrl+Shift+Z and Ctrl+Y undo and redo. The selection is announced
  in a status region, refusals in an alert region, and every action has a labelled button. The page carries a
  legend of the symbols, the list of shortcuts and an outline of the plan in text, rendered on the server from
  the same `ProjectDocument` and fetched again after every change, so it says what the canvas shows.
- **Http.** `ProjectPageController` serves `projects.index`, `projects.store` and `projects.editor`, behind
  `auth` and `verified`; the editor answers 404 for another person's project, as the API does.

## Alternatives considered

- **A canvas or SVG written by hand.** Hit testing, dragging and scaling would all be ours to write and
  test; Konva gives them, and its scene graph is what the editing of #105 needs.
- **Fabric.js or a full diagramming library.** Fabric centres on free-form objects and serialising the
  canvas, which would make the client a second source of the state; a diagramming library brings rules of
  its own that the domain already holds.
- **Optimistic drawing (change the canvas first, then call the API).** Every refusal would need the canvas
  rolled back by hand, and the drawing could disagree with what is saved.
- **An undo stack of client snapshots.** Restoring a snapshot would bypass the domain's rules and could
  restore a state another tab already changed.

## Consequences

- The editor page needs the Vite build (`npm run build`, or `npm run dev` while developing); without it
  Laravel cannot find the asset. CI does not build assets, so its tests render the pages with
  `withoutVite()`, and the drawing itself is checked in a browser by hand
  ([tech-debt.md](../tech-debt.md)).
- Every change costs a round trip and a redraw. For a house plan of a few dozen shapes this is
  immediate; a plan large enough to make it slow would need partial redraws.
- A new element of the plan is drawn by adding it to the API's document and to the drawing, never by
  keeping it only in the page.
