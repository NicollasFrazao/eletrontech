// The drawing of the floor plan with Konva.js (ADR 0014). The saved project is drawn whole, replacing what was
// drawn before: each room is a group that can be dragged with its doors, windows and points, and each of those is
// a group of its own that can be dragged inside it. A drag draws nothing by itself: it hands the move to the
// editor, which sends it and draws the saved project again. Every measure arrives in centimetres as text.
import Konva from 'konva';
import { keyOf } from './elements.js';

const MARGIN = 16;
const MAX_HEIGHT_SHARE = 0.75;
const WALL = '#0f172a';
const ROOM_FILL = '#f1f5f9';
const DOOR = '#b45309';
const WINDOW = '#0369a1';
const POINT = '#0f172a';
const PAPER = '#ffffff';
const SELECTION = '#a21caf';
const SELECTION_PADDING = 4;
const LABEL_SIZE = 13;
const LABEL_PADDING = 6;
const SYMBOL_SIZE = 8;
const SYMBOL_CROSS = 0.6;
const SWITCH_SHARE = 0.75;
const DOOR_STROKE = 4;
const WINDOW_STROKE = 6;
const WINDOW_GLASS = 2;
const FRAME_HIT = 16;
const QUARTER_TURN = 90;
const HALF_TURN = 180;

/**
 * The scale and offset that turn centimetres of the plan into pixels of a box of this width.
 */
function viewport(plan, boxWidth) {
    const width = Number(plan.width);
    const depth = Number(plan.depth);
    const usable = Math.max(boxWidth - 2 * MARGIN, 1);
    const scale = Math.min(usable / width, (window.innerHeight * MAX_HEIGHT_SHARE) / depth);

    return {
        scale,
        width: width * scale + 2 * MARGIN,
        height: depth * scale + 2 * MARGIN,
        x: (centimetres) => MARGIN + Number(centimetres) * scale,
        y: (centimetres) => MARGIN + Number(centimetres) * scale,
    };
}

/**
 * A length in pixels as whole centimetres, written as the API reads them.
 */
function centimetres(pixels, scale) {
    return String(Math.round(pixels / scale));
}

/**
 * The two ends of a frame on its wall, in pixels from the room's corner; the offset runs from the wall's left or
 * top end.
 */
function frameEnds(room, frame, scale) {
    const width = Number(room.width) * scale;
    const depth = Number(room.depth) * scale;
    const start = Number(frame.offset) * scale;
    const end = start + Number(frame.width) * scale;
    const across = {
        top: [start, 0, end, 0],
        bottom: [start, depth, end, depth],
        left: [0, start, 0, end],
        right: [width, start, width, end],
    };

    return across[frame.wall];
}

/**
 * A door: a thick line on its wall, and its leaf with the arc it sweeps into the room. The hinge is at the wall's
 * left or top end for the top and left walls, so the leaf opens into the room, and at the other end otherwise.
 */
function door(ends, wall) {
    const [x1, y1, x2, y2] = ends;
    const isHingedAtStart = wall === 'top' || wall === 'left';

    return [
        new Konva.Line({ points: ends, stroke: DOOR, strokeWidth: DOOR_STROKE, hitStrokeWidth: FRAME_HIT }),
        new Konva.Arc({
            x: isHingedAtStart ? x1 : x2,
            y: isHingedAtStart ? y1 : y2,
            innerRadius: 0,
            outerRadius: Math.hypot(x2 - x1, y2 - y1),
            angle: QUARTER_TURN,
            rotation: isHingedAtStart ? 0 : HALF_TURN,
            stroke: DOOR,
            strokeWidth: 1,
            listening: false,
        }),
    ];
}

/**
 * A window: a thick line on its wall with a thin light line along it, the glass.
 */
function windowFrame(ends) {
    return [
        new Konva.Line({ points: ends, stroke: WINDOW, strokeWidth: WINDOW_STROKE, hitStrokeWidth: FRAME_HIT }),
        new Konva.Line({ points: ends, stroke: PAPER, strokeWidth: WINDOW_GLASS, listening: false }),
    ];
}

/**
 * The symbol of an electrical point, centred on its group: a triangle for an outlet (filled for a specific-purpose
 * one), a filled circle for a switch, a circle with a cross for a light point.
 */
function pointSymbol(kind) {
    const size = SYMBOL_SIZE;
    const cross = size * SYMBOL_CROSS;
    const triangle = (fill) => new Konva.RegularPolygon({ sides: 3, radius: size, fill, stroke: POINT, strokeWidth: 2 });
    const symbols = {
        general_purpose_outlet: () => [triangle(PAPER)],
        specific_purpose_outlet: () => [triangle(POINT)],
        switch: () => [new Konva.Circle({ radius: size * SWITCH_SHARE, fill: POINT })],
        light_point: () => [
            new Konva.Circle({ radius: size, fill: PAPER, stroke: POINT, strokeWidth: 2 }),
            new Konva.Line({ points: [-cross, -cross, cross, cross], stroke: POINT, strokeWidth: 2 }),
            new Konva.Line({ points: [cross, -cross, -cross, cross], stroke: POINT, strokeWidth: 2 }),
        ],
    };

    return symbols[kind]();
}

/**
 * The wall of the room nearest to a spot, in pixels from the room's corner, and how far along it the spot is.
 */
function nearestWall(room, spot, scale) {
    const width = Number(room.width) * scale;
    const depth = Number(room.depth) * scale;
    const walls = [
        { wall: 'top', distance: Math.abs(spot.y), along: spot.x },
        { wall: 'bottom', distance: Math.abs(spot.y - depth), along: spot.x },
        { wall: 'left', distance: Math.abs(spot.x), along: spot.y },
        { wall: 'right', distance: Math.abs(spot.x - width), along: spot.y },
    ];

    return walls.reduce((nearest, wall) => (wall.distance < nearest.distance ? wall : nearest), walls[0]);
}

/**
 * Makes a group selectable by a click or a tap, and draggable, handing its key to the editor when selected and the
 * move when dropped. A drop inside a room is not also taken as a drop of the room.
 */
function interactive(group, key, handlers, moved) {
    group.on('click tap', (event) => {
        event.cancelBubble = true;
        handlers.onSelect(key);
    });
    // Drawing again now would take the dragged shape away under the pointer: the drop draws the plan again.
    group.on('dragstart', (event) => {
        event.cancelBubble = true;
        handlers.onSelect(key, false);
    });
    group.on('dragend', (event) => {
        event.cancelBubble = true;
        handlers.onMove(moved());
    });

    return group;
}

/**
 * A door or window of a room, dragged to a wall and a place along it.
 */
function frameGroup(context, room, frame) {
    const { scale, handlers } = context;
    const ends = frameEnds(room, frame, scale);
    const group = new Konva.Group({ draggable: true });
    const key = keyOf('frame', room.name, frame.position);

    group.add(...(frame.kind === 'door' ? door(ends, frame.wall) : windowFrame(ends)));
    context.nodes.set(key, group);

    return interactive(group, key, handlers, () => {
        const centre = { x: (ends[0] + ends[2]) / 2 + group.x(), y: (ends[1] + ends[3]) / 2 + group.y() };
        const nearest = nearestWall(room, centre, scale);
        const offset = centimetres(nearest.along - (Number(frame.width) * scale) / 2, scale);
        const element = { kind: frame.kind, wall: frame.wall, offset: frame.offset, width: frame.width };

        return { action: 'move', target: 'frame', room: room.name, element, to: { ...element, wall: nearest.wall, offset } };
    });
}

/**
 * An electrical point of a room, dragged to a new place in it.
 */
function pointGroup(context, room, point) {
    const { scale, handlers } = context;
    const group = new Konva.Group({ x: Number(point.from_left) * scale, y: Number(point.from_top) * scale, draggable: true });
    const key = keyOf('point', room.name, point.position);

    group.add(...pointSymbol(point.kind));
    context.nodes.set(key, group);

    return interactive(group, key, handlers, () => {
        const element = { kind: point.kind, from_left: point.from_left, from_top: point.from_top };
        const to = { ...element, from_left: centimetres(group.x(), scale), from_top: centimetres(group.y(), scale) };

        return { action: 'move', target: 'point', room: room.name, element, to };
    });
}

/**
 * One room: its floor and walls, its name with its results in one line, its doors and windows, and its points,
 * dragged together.
 */
function roomGroup(context, room) {
    const { view, handlers } = context;
    const [x, y] = [view.x(room.left), view.y(room.top)];
    const width = Number(room.width) * view.scale;
    const height = Number(room.depth) * view.scale;
    const group = new Konva.Group({ x, y, draggable: true });
    const key = keyOf('room', room.name);

    group.add(
        new Konva.Rect({ width, height, fill: ROOM_FILL, stroke: WALL, strokeWidth: 2 }),
        new Konva.Text({
            x: LABEL_PADDING,
            y: LABEL_PADDING,
            width: Math.max(width - 2 * LABEL_PADDING, 0),
            height: Math.max(height - 2 * LABEL_PADDING, 0),
            ellipsis: true,
            text: `${room.name}\n${handlers.summary(room)}`,
            fontSize: LABEL_SIZE,
            fill: WALL,
            wrap: 'char',
            listening: false,
        }),
    );
    room.frames.forEach((frame) => group.add(frameGroup(context, room, frame)));
    room.points.forEach((point) => group.add(pointGroup(context, room, point)));
    context.nodes.set(key, group);

    return interactive(group, key, handlers, () => {
        const element = { name: room.name, left: room.left, top: room.top, width: room.width, depth: room.depth };
        const to = {
            ...element,
            left: String(Number(room.left) + Number(centimetres(group.x() - x, view.scale))),
            top: String(Number(room.top) + Number(centimetres(group.y() - y, view.scale))),
        };

        return { action: 'move', target: 'room', room: room.name, element, to };
    });
}

/**
 * A dashed outline around the selected element, drawn on top so it shows over the rooms next to it.
 */
function selectionMark(layer, node) {
    const box = node.getClientRect({ relativeTo: layer });

    return new Konva.Rect({
        x: box.x - SELECTION_PADDING,
        y: box.y - SELECTION_PADDING,
        width: box.width + 2 * SELECTION_PADDING,
        height: box.height + 2 * SELECTION_PADDING,
        stroke: SELECTION,
        strokeWidth: 2,
        dash: [4, 3],
        listening: false,
    });
}

/**
 * Draws the whole project in the box, replacing what was drawn before, and marks the selected element.
 * `handlers.onSelect(key, redraw)` hears a click on an element (null on the paper) or the start of a drag, which
 * must not draw again; `handlers.onMove(change)` hears a drop; `handlers.selected()` answers the selected key;
 * `handlers.summary(room)` answers the line of a room's results under its name.
 */
export function draw(stage, box, project, handlers) {
    const view = viewport(project.plan, box.clientWidth);
    const layer = new Konva.Layer();
    const context = { view, scale: view.scale, handlers, nodes: new Map() };
    const paper = new Konva.Rect({ x: 0, y: 0, width: view.width, height: view.height, fill: PAPER });

    stage.size({ width: view.width, height: view.height });
    paper.on('click tap', () => handlers.onSelect(null));
    layer.add(paper, new Konva.Rect({
        x: view.x(0),
        y: view.y(0),
        width: Number(project.plan.width) * view.scale,
        height: Number(project.plan.depth) * view.scale,
        stroke: WALL,
        strokeWidth: 1,
        dash: [6, 4],
        listening: false,
    }));
    project.rooms.forEach((room) => layer.add(roomGroup(context, room)));

    const selected = context.nodes.get(handlers.selected());

    if (selected !== undefined) {
        layer.add(selectionMark(layer, selected));
    }

    stage.destroyChildren();
    stage.add(layer);
}
