// What the calculators find for each room (#134): the server measures every room with the calculator tools and
// sends the results with the project, rounded as the calculator pages round them; the editor only shows them.
import { translated } from './elements.js';

const RESULTS = ['area', 'perimeter', 'outlets', 'outlet_load', 'lighting_load'];

/**
 * One result as text: its value with the symbol of its unit, marked as approximate when rounding changed it.
 */
function shown(line) {
    const value = line.unit === null ? line.value : `${line.value} ${line.unit}`;

    return line.is_exact ? value : `≈ ${value}`;
}

/**
 * The room's results in one short line, for its label on the plan.
 */
export function summary(room, text) {
    return translated(text.results.compact, Object.fromEntries(RESULTS.map((name) => [name, shown(room.results[name])])));
}

/**
 * Fills the results panel with the results of the room the selected element is in, or says to select one.
 */
export function showResults(panel, project, item, text) {
    const room = item === null ? undefined : project.rooms.find((candidate) => candidate.name === item.room);

    if (room === undefined) {
        panel.name.textContent = text.results.none_selected;
        panel.values.replaceChildren();

        return;
    }

    panel.name.textContent = translated(text.results.room, { name: room.name, type: text.room_types[room.type] });
    panel.values.replaceChildren(...RESULTS.flatMap((name) => {
        const term = document.createElement('dt');
        const definition = document.createElement('dd');
        term.textContent = text.results[name];
        definition.textContent = shown(room.results[name]);

        return [term, definition];
    }));
}
