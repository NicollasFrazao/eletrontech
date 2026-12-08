// The changes the editor makes, as plain data, each with its opposite (ADR 0014): add ↔ remove, a move ↔ the
// move back, and a room's retype ↔ the retype back. A change names its room by name and its door, window or point by what it is (kind and place), not by
// position: removing renumbers the elements of a room and adding appends, so the position is found again in the
// project as it was last read, right before the change is sent.
//
// A change is { action: 'add' | 'remove' | 'move' | 'retype', target: 'room' | 'frame' | 'point', room, element,
// to }: `element` is the room (with its frames and points), the frame or the point as the API describes it, and `to`
// the element after a move; a retype, only of a room, has `element` and `to` as `{ type }` before and after.
import { ApiError } from './api.js';

const MEASURES = {
    frame: ['offset', 'width'],
    point: ['from_left', 'from_top'],
};
const NAMES = {
    frame: ['kind', 'wall'],
    point: ['kind'],
};

/**
 * Whether two measures in centimetres, given as text, are the same length.
 */
function sameLength(first, second) {
    return Number(first) === Number(second);
}

/**
 * Whether a frame or point of the project is the one a change describes.
 */
function isSame(target, candidate, described) {
    return NAMES[target].every((key) => candidate[key] === described[key])
        && MEASURES[target].every((key) => sameLength(candidate[key], described[key]));
}

/**
 * The room of the project with this name.
 */
function roomNamed(project, name) {
    const room = project.rooms.find((candidate) => candidate.name === name);

    if (room === undefined) {
        throw new ApiError('not_found');
    }

    return room;
}

/**
 * The position, in its room of the project, of the frame or point a change describes.
 */
function positionOf(project, change, described) {
    const room = roomNamed(project, change.room);
    const found = room[`${change.target}s`].find((candidate) => isSame(change.target, candidate, described));

    if (found === undefined) {
        throw new ApiError('not_found');
    }

    return found.position;
}

/**
 * The opposite of a change: what undoes it.
 */
export function opposite(change) {
    if (change.action === 'move' || change.action === 'retype') {
        return { ...change, element: change.to, to: change.element };
    }

    return { ...change, action: change.action === 'add' ? 'remove' : 'add' };
}

/**
 * The change with what it removes read from the project, so its opposite brings a room back with the doors,
 * windows and points it has now.
 */
export function withCurrentRoom(project, change) {
    if (change.target !== 'room' || change.action !== 'remove') {
        return change;
    }

    return { ...change, element: structuredClone(roomNamed(project, change.room)) };
}

/**
 * Adds a room, then its doors, windows and points, as a removed room had them. When one of them is refused the
 * room is taken away again, so a refused undo leaves the plan as it was.
 */
async function addRoom(api, room) {
    await api.addRoom(room);

    try {
        for (const frame of room.frames ?? []) {
            await api.addFrame(room.name, frame);
        }

        for (const point of room.points ?? []) {
            await api.addPoint(room.name, point);
        }
    } catch (error) {
        await api.removeRoom(room.name).catch(() => null);
        throw error;
    }
}

const SENDERS = {
    room: {
        add: (api, project, change) => addRoom(api, change.element),
        move: (api, project, change) => api.moveRoom(change.room, change.to),
        retype: (api, project, change) => api.retypeRoom(change.room, change.to.type),
        remove: (api, project, change) => api.removeRoom(change.room),
    },
    frame: {
        add: (api, project, change) => api.addFrame(change.room, change.element),
        move: (api, project, change) => api.moveFrame(change.room, positionOf(project, change, change.element), change.to),
        remove: (api, project, change) => api.removeFrame(change.room, positionOf(project, change, change.element)),
    },
    point: {
        add: (api, project, change) => api.addPoint(change.room, change.element),
        move: (api, project, change) => api.movePoint(change.room, positionOf(project, change, change.element), change.to),
        remove: (api, project, change) => api.removePoint(change.room, positionOf(project, change, change.element)),
    },
};

/**
 * Sends a change to the API, finding the position of its frame or point in the project as last read. Throws the
 * ApiError of a refusal.
 */
export function send(api, project, change) {
    return SENDERS[change.target][change.action](api, project, change);
}
