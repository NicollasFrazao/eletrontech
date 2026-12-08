// The floor-plan editor's calls to the JSON API of #104 (ADR 0014): one function per change, each sending the
// session's CSRF token from the page's meta tag. Every measure goes as a string in centimetres. A refused call
// throws an ApiError that carries what to tell the person.

const UNPROCESSABLE = 422;
const NOT_FOUND = 404;

/**
 * A call the API refused or that never reached it: `reason` is `rule` (a 422, with the rule's words in
 * `message`), `not_found` (a 404) or `failed` (any other answer, or the network).
 */
export class ApiError extends Error {
    constructor(reason, message = '') {
        super(message || reason);
        this.reason = reason;
    }
}

/**
 * The first message of a 422's errors, which is the rule the change broke.
 */
async function ruleOf(response) {
    try {
        const body = await response.json();
        const [first] = Object.values(body.errors ?? {});

        return Array.isArray(first) ? first[0] : (body.message ?? '');
    } catch {
        return '';
    }
}

/**
 * Sends one request to the API and answers its JSON body, or null when it has none.
 */
async function send(method, url, body = null) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' };
    const options = { method, headers, credentials: 'same-origin' };

    if (body !== null) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    let response;

    try {
        response = await fetch(url, options);
    } catch {
        throw new ApiError('failed');
    }

    if (response.status === UNPROCESSABLE) {
        throw new ApiError('rule', await ruleOf(response));
    }

    if (response.status === NOT_FOUND) {
        throw new ApiError('not_found');
    }

    if (!response.ok) {
        throw new ApiError('failed');
    }

    return response.status === 200 ? response.json() : null;
}

/**
 * The calls of one project, addressed from its JSON URL (`/projects/{id}`).
 */
export function projectApi(projectUrl) {
    const room = (name) => `${projectUrl}/rooms/${encodeURIComponent(name)}`;
    const footprint = (place) => ({
        room_left: place.left,
        room_top: place.top,
        room_width: place.width,
        room_depth: place.depth,
    });
    const framePlace = (frame) => ({ wall: frame.wall, frame_offset: frame.offset });
    const pointPlace = (point) => ({ point_left: point.from_left, point_top: point.from_top });

    return {
        load: async () => (await send('GET', projectUrl)).data,
        addRoom: (place) => send('POST', `${projectUrl}/rooms`, { room_name: place.name, room_type: place.type, ...footprint(place) }),
        moveRoom: (name, place) => send('PUT', room(name), footprint(place)),
        retypeRoom: (name, type) => send('PUT', room(name), { room_type: type }),
        removeRoom: (name) => send('DELETE', room(name)),
        addFrame: (name, frame) => send('POST', `${room(name)}/frames`, {
            kind: frame.kind,
            ...framePlace(frame),
            frame_width: frame.width,
        }),
        moveFrame: (name, position, frame) => send('PUT', `${room(name)}/frames/${position}`, framePlace(frame)),
        removeFrame: (name, position) => send('DELETE', `${room(name)}/frames/${position}`),
        addPoint: (name, point) => send('POST', `${room(name)}/points`, { kind: point.kind, ...pointPlace(point) }),
        movePoint: (name, position, point) => send('PUT', `${room(name)}/points/${position}`, pointPlace(point)),
        removePoint: (name, position) => send('DELETE', `${room(name)}/points/${position}`),
    };
}
