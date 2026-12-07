// The editor's undo and redo (ADR 0014): the last changes, each kept with its opposite. Undoing sends the
// opposite to the API and moves the change to the redo list; redoing sends the change again and moves it back.
// A change moves between the lists only once the API took it, so a refused undo or redo stays where it was and
// the history stays true to what is saved.
const LIMIT = 50;

/**
 * An empty history of at most LIMIT changes.
 */
export function createHistory() {
    const done = [];
    const undone = [];

    return {
        canUndo: () => done.length > 0,
        canRedo: () => undone.length > 0,
        nextUndo: () => done.at(-1),
        nextRedo: () => undone.at(-1),

        /** Keeps a change the API took; a new change ends what could be redone. */
        record(change) {
            done.push(change);
            undone.length = 0;

            if (done.length > LIMIT) {
                done.shift();
            }
        },

        /** The last change was undone; `change` is it as it now stands, to be redone. */
        undid(change) {
            done.pop();
            undone.push(change);
        },

        /** The last undone change was redone; `change` is it as it now stands, to be undone. */
        redid(change) {
            undone.pop();
            done.push(change);
        },
    };
}
