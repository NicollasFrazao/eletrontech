// The elements of the plan in the order the keyboard walks them (each room, then its doors and windows, then its
// points), with the key that names one across drawings, the words that announce it, and the move an arrow key
// makes of it.

/**
 * The key of a room, or of a frame or point by its room and position.
 */
export function keyOf(target, room, position = null) {
    return position === null ? `${target}:${room}` : `${target}:${room}:${position}`;
}

/**
 * Every element of the project, in the keyboard's order, each with its key, target, room name and description.
 */
export function elementsOf(project) {
    return project.rooms.flatMap((room) => [
        { key: keyOf('room', room.name), target: 'room', room: room.name, element: room },
        ...room.frames.map((frame) => ({ key: keyOf('frame', room.name, frame.position), target: 'frame', room: room.name, element: frame })),
        ...room.points.map((point) => ({ key: keyOf('point', room.name, point.position), target: 'point', room: room.name, element: point })),
    ]);
}

/**
 * Replaces each `:name` of a translated line with its value.
 */
export function translated(line, values = {}) {
    return Object.entries(values).reduce((text, [name, value]) => text.replaceAll(`:${name}`, value), line);
}

/**
 * The words that name an element, from the page's translations.
 */
export function describe(item, text) {
    const descriptions = {
        room: () => translated(text.element_room, { name: item.room, type: text.room_types[item.element.type] }),
        frame: () => translated(text.element_frame, {
            kind: text.frame_kinds[item.element.kind],
            wall: text.walls[item.element.wall],
            room: item.room,
        }),
        point: () => translated(text.element_point, { kind: text.point_kinds[item.element.kind], room: item.room }),
    };

    return descriptions[item.target]();
}

/**
 * A measure in centimetres moved by a step, written as the API reads it.
 */
function stepped(centimetres, step) {
    return String(Number((Number(centimetres) + step).toFixed(4)));
}

/**
 * The move an arrow key makes of an element, `across` and `down` steps in centimetres: a room and a point move
 * across and down the plan, a door or window along its wall.
 */
export function nudged(item, across, down) {
    const { element } = item;
    const moves = {
        room: () => {
            const footprint = { name: element.name, left: element.left, top: element.top, width: element.width, depth: element.depth };

            return [footprint, { ...footprint, left: stepped(element.left, across), top: stepped(element.top, down) }];
        },
        frame: () => {
            const frame = { kind: element.kind, wall: element.wall, offset: element.offset, width: element.width };
            const along = frame.wall === 'top' || frame.wall === 'bottom' ? across : down;

            return [frame, { ...frame, offset: stepped(element.offset, along) }];
        },
        point: () => {
            const point = { kind: element.kind, from_left: element.from_left, from_top: element.from_top };

            return [point, { ...point, from_left: stepped(element.from_left, across), from_top: stepped(element.from_top, down) }];
        },
    };
    const [from, to] = moves[item.target]();

    return { action: 'move', target: item.target, room: item.room, element: from, to };
}

/**
 * The change that removes an element.
 */
export function removal(item) {
    return { action: 'remove', target: item.target, room: item.room, element: item.element };
}
