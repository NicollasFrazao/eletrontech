// The floor-plan editor (E6, #119, #120 and #133, ADR 0014). The saved project is the truth: the page reads it
// from the JSON API and draws it whole. Every change (a form's addition, a room's new type, a drag, an arrow key, a
// removal, an undo or a redo) is sent to the API, and then the project is read and drawn again, so a change the API
// refuses disappears from the canvas and its rule is shown in the alert region, and each room's results (#134), which
// come with the project, stay current.
import Konva from 'konva';
import { ApiError, projectApi } from './project-editor/api.js';
import { opposite, send, withCurrentRoom } from './project-editor/changes.js';
import { draw } from './project-editor/drawing.js';
import { describe, elementsOf, nudged, removal, translated } from './project-editor/elements.js';
import { createHistory } from './project-editor/history.js';
import { listen } from './project-editor/keyboard.js';
import { showResults, summary } from './project-editor/results.js';

/**
 * The words of an API refusal: the rule of a 422, or the page's line for a 404 or a failed call.
 */
function refusal(error, text) {
    if (error instanceof ApiError && error.reason === 'rule' && error.message !== '') {
        return error.message;
    }

    return error instanceof ApiError && error.reason === 'not_found' ? text.not_found : text.failed;
}

/**
 * Fills each room list of the forms with the plan's rooms, keeping the chosen one, and turns off a form that
 * needs a room while there is none.
 */
function fillRoomLists(page, project) {
    for (const list of page.roomLists) {
        const chosen = list.value;
        list.replaceChildren(...project.rooms.map((room) => new Option(room.name, room.name)));
        list.value = project.rooms.some((room) => room.name === chosen) ? chosen : (project.rooms[0]?.name ?? '');
        list.form.querySelector('button').disabled = project.rooms.length === 0;
    }

    showRoomType(page, project);
}

/**
 * Sets the type list of the form that changes a room to the type the chosen room has now.
 */
function showRoomType(page, project) {
    const room = project.rooms.find((candidate) => candidate.name === page.retype.elements.room.value);

    if (room !== undefined) {
        page.retype.elements.type.value = room.type;
    }
}

/**
 * Replaces the text outline with the one the server renders for the saved project, so it says what the canvas shows.
 */
async function refreshOutline(page) {
    try {
        const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
        const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('plan-outline');

        if (response.ok && fresh !== null) {
            page.outline.replaceChildren(...fresh.childNodes);
        }
    } catch {
        // The outline stays as it was; the canvas and the alert already say what happened.
    }
}

/**
 * The change a form describes: a room, or a door, window or point in the chosen room.
 */
function formChange(form) {
    const values = Object.fromEntries(new FormData(form));
    const changes = {
        room: () => ({
            room: values.name,
            element: {
                name: values.name,
                type: values.type,
                left: values.left,
                top: values.top,
                width: values.width,
                depth: values.depth,
                frames: [],
                points: [],
            },
        }),
        frame: () => ({ room: values.room, element: { kind: values.kind, wall: values.wall, offset: values.offset, width: values.width } }),
        point: () => ({ room: values.room, element: { kind: values.kind, from_left: values.from_left, from_top: values.from_top } }),
    };

    return { action: 'add', target: form.dataset.adds, ...changes[form.dataset.adds]() };
}

/**
 * The change the form that changes a room describes: the chosen room's type, from the one it has now to the one
 * chosen; null when they are the same.
 */
function retypeChange(form, project) {
    const values = Object.fromEntries(new FormData(form));
    const room = project.rooms.find((candidate) => candidate.name === values.room);

    if (room === undefined || room.type === values.type) {
        return null;
    }

    return { action: 'retype', target: 'room', room: room.name, element: { type: room.type }, to: { type: values.type } };
}

/**
 * The editor of one project: its state, the calls that change it, and the drawing that shows it.
 */
function createEditor(page, project) {
    const api = projectApi(page.box.dataset.projectUrl);
    const history = createHistory();
    const stage = new Konva.Stage({ container: page.box, width: page.box.clientWidth, height: 1 });
    const state = { project, selected: null, isBusy: false };
    const items = () => elementsOf(state.project);
    const selectedItem = () => items().find((item) => item.key === state.selected) ?? null;

    const render = () => {
        if (selectedItem() === null) {
            state.selected = null;
        }

        draw(stage, page.box, state.project, editor);
        fillRoomLists(page, state.project);
        page.undo.disabled = !history.canUndo();
        page.redo.disabled = !history.canRedo();
        page.remove.disabled = state.selected === null;
        page.selection.textContent = state.selected === null
            ? page.text.nothing_selected
            : translated(page.text.selected, { element: describe(selectedItem(), page.text) });
        showResults(page.results, state.project, selectedItem(), page.text);
    };

    // Sends one piece of work, then reads the saved project and draws it, whether the API took the work or not.
    const run = async (work, done) => {
        if (state.isBusy) {
            return;
        }

        state.isBusy = true;
        page.alert.textContent = '';

        try {
            await work();
            page.status.textContent = done;
        } catch (error) {
            page.alert.textContent = refusal(error, page.text);
        }

        try {
            state.project = await api.load();
            refreshOutline(page);
        } catch (error) {
            page.alert.textContent = refusal(error, page.text);
        }

        state.isBusy = false;
        render();
    };

    const editor = {
        keys: () => items().map((item) => item.key),
        selected: () => state.selected,
        select(key, redraw = true) {
            state.selected = key;

            if (redraw) {
                render();
            }
        },
        change: (change) => run(async () => {
            const sent = withCurrentRoom(state.project, change);
            await send(api, state.project, sent);
            history.record(sent);
        }, page.text.saved),
        undo: () => history.canUndo() && run(async () => {
            const sent = withCurrentRoom(state.project, opposite(history.nextUndo()));
            await send(api, state.project, sent);
            history.undid(opposite(sent));
        }, page.text.undone),
        redo: () => history.canRedo() && run(async () => {
            const sent = withCurrentRoom(state.project, history.nextRedo());
            await send(api, state.project, sent);
            history.redid(sent);
        }, page.text.redone),
        nudge(across, down) {
            const change = nudged(selectedItem(), across, down);

            if (JSON.stringify(change.element) !== JSON.stringify(change.to)) {
                editor.change(change);
            }
        },
        remove() {
            if (selectedItem() !== null) {
                editor.change(removal(selectedItem()));
            }
        },
        retype() {
            const change = retypeChange(page.retype, state.project);

            if (change !== null) {
                editor.change(change);
            }
        },
        showRoomType: () => showRoomType(page, state.project),
        summary: (room) => summary(room, page.text),
        onSelect: (key, redraw) => editor.select(key, redraw),
        onMove: (change) => editor.change(change),
        render,
    };

    return editor;
}

/**
 * Wires the buttons and forms to the editor, and draws again when the box or the window changes size.
 */
function wire(page, editor) {
    page.undo.addEventListener('click', () => editor.undo());
    page.redo.addEventListener('click', () => editor.redo());
    page.remove.addEventListener('click', () => editor.remove());

    for (const form of page.forms) {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            editor.change(formChange(form));
        });
    }

    page.retype.addEventListener('submit', (event) => {
        event.preventDefault();
        editor.retype();
    });
    page.retype.elements.room.addEventListener('change', () => editor.showRoomType());

    const sizeOf = () => `${page.box.clientWidth}x${window.innerHeight}`;
    let drawnSize = sizeOf();
    const redraw = () => {
        if (sizeOf() !== drawnSize) {
            drawnSize = sizeOf();
            editor.render();
        }
    };

    new ResizeObserver(redraw).observe(page.box);
    window.addEventListener('resize', redraw);
    listen(page.box, editor);
}

/**
 * Loads the project, draws it and makes the page edit it.
 */
async function start(page) {
    try {
        const project = await projectApi(page.box.dataset.projectUrl).load();
        const editor = createEditor(page, project);

        editor.render();
        page.status.textContent = '';
        wire(page, editor);
    } catch {
        page.status.textContent = page.box.dataset.loadFailed;
    }
}

const box = document.getElementById('plan');

if (box !== null) {
    start({
        box,
        text: JSON.parse(document.getElementById('plan-text').textContent),
        status: document.getElementById('plan-status'),
        alert: document.getElementById('plan-alert'),
        selection: document.getElementById('plan-selection'),
        outline: document.getElementById('plan-outline'),
        undo: document.getElementById('plan-undo'),
        redo: document.getElementById('plan-redo'),
        remove: document.getElementById('plan-remove'),
        forms: document.querySelectorAll('form[data-adds]'),
        retype: document.getElementById('edit-room'),
        roomLists: document.querySelectorAll('select[data-rooms]'),
        results: { name: document.getElementById('room-results-name'), values: document.getElementById('room-results-values') },
    });
}
