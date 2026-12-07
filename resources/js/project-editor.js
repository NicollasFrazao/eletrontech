// The floor-plan editor (E6, #119, ADR 0014). The saved project is the truth: the page reads it from the JSON
// API and draws it whole, and draws it again whenever the space it has changes. Every measure arrives in
// centimetres as text; the drawing scales the plan to the width of its box.
import Konva from 'konva';

const MARGIN = 16;
const MAX_HEIGHT_SHARE = 0.75;
const WALL = '#0f172a';
const ROOM_FILL = '#f1f5f9';
const DOOR = '#b45309';
const WINDOW = '#0369a1';
const POINT = '#0f172a';
const PAPER = '#ffffff';
const LABEL_SIZE = 13;
const LABEL_PADDING = 6;
const SYMBOL_SIZE = 8;
const DOOR_STROKE = 4;
const WINDOW_STROKE = 6;
const WINDOW_GLASS = 2;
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
 * The two ends of a frame on its wall, in centimetres of the plan; the offset runs from the wall's left or top end.
 */
function frameEnds(room, frame) {
    const left = Number(room.left);
    const top = Number(room.top);
    const start = Number(frame.offset);
    const end = start + Number(frame.width);
    const across = {
        top: [left + start, top, left + end, top],
        bottom: [left + start, top + Number(room.depth), left + end, top + Number(room.depth)],
        left: [left, top + start, left, top + end],
        right: [left + Number(room.width), top + start, left + Number(room.width), top + end],
    };

    return across[frame.wall];
}

/**
 * A door: a thick line on its wall, and its leaf with the arc it sweeps into the room. The hinge is at the wall's
 * left or top end for the top and left walls, so the leaf opens into the room, and at the other end otherwise.
 */
function door(view, ends, wall) {
    const [x1, y1, x2, y2] = [view.x(ends[0]), view.y(ends[1]), view.x(ends[2]), view.y(ends[3])];
    const isHingedAtStart = wall === 'top' || wall === 'left';

    return [
        new Konva.Line({ points: [x1, y1, x2, y2], stroke: DOOR, strokeWidth: DOOR_STROKE }),
        new Konva.Arc({
            x: isHingedAtStart ? x1 : x2,
            y: isHingedAtStart ? y1 : y2,
            innerRadius: 0,
            outerRadius: Math.hypot(x2 - x1, y2 - y1),
            angle: QUARTER_TURN,
            rotation: isHingedAtStart ? 0 : HALF_TURN,
            stroke: DOOR,
            strokeWidth: 1,
        }),
    ];
}

/**
 * A window: a thick line on its wall with a thin light line along it, the glass.
 */
function windowFrame(view, ends) {
    const points = [view.x(ends[0]), view.y(ends[1]), view.x(ends[2]), view.y(ends[3])];

    return [
        new Konva.Line({ points, stroke: WINDOW, strokeWidth: WINDOW_STROKE }),
        new Konva.Line({ points, stroke: PAPER, strokeWidth: WINDOW_GLASS }),
    ];
}

/**
 * The symbol of an electrical point, centred on it: a triangle for an outlet (filled for a specific-purpose one),
 * a filled circle for a switch, a circle with a cross for a light point.
 */
function pointSymbol(kind, x, y) {
    const size = SYMBOL_SIZE;
    const triangle = (fill) => new Konva.RegularPolygon({ x, y, sides: 3, radius: size, fill, stroke: POINT, strokeWidth: 2 });
    const symbols = {
        general_purpose_outlet: () => [triangle(PAPER)],
        specific_purpose_outlet: () => [triangle(POINT)],
        switch: () => [new Konva.Circle({ x, y, radius: size * 0.75, fill: POINT })],
        light_point: () => [
            new Konva.Circle({ x, y, radius: size, fill: PAPER, stroke: POINT, strokeWidth: 2 }),
            new Konva.Line({ points: [x - size * 0.6, y - size * 0.6, x + size * 0.6, y + size * 0.6], stroke: POINT, strokeWidth: 2 }),
            new Konva.Line({ points: [x + size * 0.6, y - size * 0.6, x - size * 0.6, y + size * 0.6], stroke: POINT, strokeWidth: 2 }),
        ],
    };

    return symbols[kind]();
}

/**
 * One room: its floor and walls, its name, its doors and windows, and its points.
 */
function roomShapes(view, room) {
    const shapes = [
        new Konva.Rect({
            x: view.x(room.left),
            y: view.y(room.top),
            width: Number(room.width) * view.scale,
            height: Number(room.depth) * view.scale,
            fill: ROOM_FILL,
            stroke: WALL,
            strokeWidth: 2,
        }),
        new Konva.Text({
            x: view.x(room.left) + LABEL_PADDING,
            y: view.y(room.top) + LABEL_PADDING,
            width: Math.max(Number(room.width) * view.scale - 2 * LABEL_PADDING, 0),
            text: room.name,
            fontSize: LABEL_SIZE,
            fill: WALL,
            wrap: 'char',
        }),
    ];

    for (const frame of room.frames) {
        const ends = frameEnds(room, frame);
        shapes.push(...(frame.kind === 'door' ? door(view, ends, frame.wall) : windowFrame(view, ends)));
    }

    for (const point of room.points) {
        const x = view.x(Number(room.left) + Number(point.from_left));
        const y = view.y(Number(room.top) + Number(point.from_top));
        shapes.push(...pointSymbol(point.kind, x, y));
    }

    return shapes;
}

/**
 * Draws the whole project in the box, replacing what was drawn before.
 */
function draw(stage, box, project) {
    const view = viewport(project.plan, box.clientWidth);
    const layer = new Konva.Layer();

    stage.size({ width: view.width, height: view.height });
    layer.add(new Konva.Rect({ x: 0, y: 0, width: view.width, height: view.height, fill: PAPER }));
    layer.add(new Konva.Rect({
        x: view.x(0),
        y: view.y(0),
        width: Number(project.plan.width) * view.scale,
        height: Number(project.plan.depth) * view.scale,
        stroke: WALL,
        strokeWidth: 1,
        dash: [6, 4],
    }));

    for (const room of project.rooms) {
        layer.add(...roomShapes(view, room));
    }

    stage.destroyChildren();
    stage.add(layer);
}

/**
 * Reads the saved project from the editor's JSON API.
 */
async function load(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

    if (!response.ok) {
        throw new Error(`The project answered ${response.status}.`);
    }

    return (await response.json()).data;
}

/**
 * Loads the project and draws it, then draws it again each time the box or the window changes size.
 */
async function start(box, status) {
    try {
        const project = await load(box.dataset.projectUrl);
        const stage = new Konva.Stage({ container: box, width: box.clientWidth, height: 1 });
        const sizeOf = () => `${box.clientWidth}x${window.innerHeight}`;
        let drawnSize = sizeOf();
        const redraw = () => {
            if (sizeOf() !== drawnSize) {
                drawnSize = sizeOf();
                draw(stage, box, project);
            }
        };

        draw(stage, box, project);
        status.textContent = '';
        new ResizeObserver(redraw).observe(box);
        window.addEventListener('resize', redraw);
    } catch {
        status.textContent = box.dataset.loadFailed;
    }
}

const plan = document.getElementById('plan');

if (plan !== null) {
    start(plan, document.getElementById('plan-status'));
}
