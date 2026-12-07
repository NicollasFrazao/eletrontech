// The editor's keys: on the focused canvas, Tab and Shift+Tab walk the elements (and leave the canvas past the
// last or the first one, so the keyboard is never trapped), an arrow key selects the first element or moves the
// selected one by a fixed step, Delete removes it and Escape clears the selection. On the whole page, except while
// typing in a field, Ctrl+Z undoes and Ctrl+Shift+Z or Ctrl+Y redoes.

const STEP = 10;
const ARROWS = {
    ArrowLeft: [-STEP, 0],
    ArrowRight: [STEP, 0],
    ArrowUp: [0, -STEP],
    ArrowDown: [0, STEP],
};

/**
 * Walks the selection with Tab; past either end the selection clears and the browser moves the focus on.
 */
function walk(event, editor) {
    const keys = editor.keys();
    const next = keys.indexOf(editor.selected()) + (event.shiftKey ? -1 : 1);
    const isInside = editor.selected() === null ? keys.length > 0 && !event.shiftKey : next >= 0 && next < keys.length;

    if (!isInside) {
        editor.select(null);

        return;
    }

    event.preventDefault();
    editor.select(editor.selected() === null ? keys[0] : keys[next]);
}

/**
 * Selects the first element, or moves the selected one by the arrow's step.
 */
function arrow(event, editor) {
    event.preventDefault();

    if (editor.selected() === null) {
        editor.select(editor.keys()[0] ?? null);

        return;
    }

    editor.nudge(...ARROWS[event.key]);
}

const CANVAS_KEYS = {
    Tab: walk,
    Delete: (event, editor) => editor.remove(),
    Escape: (event, editor) => editor.select(null),
    ...Object.fromEntries(Object.keys(ARROWS).map((key) => [key, arrow])),
};

/**
 * Listens to the keys of the canvas and the undo and redo shortcuts of the page.
 */
export function listen(box, editor) {
    box.addEventListener('keydown', (event) => {
        CANVAS_KEYS[event.key]?.(event, editor);
    });

    document.addEventListener('keydown', (event) => {
        const isTyping = event.target.closest?.('input, select, textarea') ?? null;
        const key = event.key.toLowerCase();

        if (isTyping !== null || !(event.ctrlKey || event.metaKey)) {
            return;
        }

        if (key === 'z' || key === 'y') {
            event.preventDefault();
            (key === 'y' || event.shiftKey ? editor.redo : editor.undo)();
        }
    });
}
