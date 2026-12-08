{{--
    The floor-plan editor (E6, #119, #120, #133 and #134, ADR 0014): resources/js/project-editor.js reads the saved project from
    the JSON API, draws it with Konva.js and sends every change made on the canvas, in the forms beside it or with
    the keyboard back to the API. The canvas is a focusable application region whose selection is announced; the
    outline below says the plan in text and is refreshed after every change. Each room carries what the calculators
    find for it (MeasureRooms): the panel beside the plan shows the selected room's, and the outline every room's.
--}}
<x-layouts.account :title="$project['name']" :wide="true">
    <style>
        .plan { width: 100%; min-height: 12rem; background: #ffffff; border: 1px solid #cbd5e1; }
        .legend { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; padding: 0; list-style: none; }
        .legend li { display: flex; align-items: center; gap: .5rem; }
        .legend svg { flex: none; background: #ffffff; border: 1px solid #cbd5e1; }
        .editor { display: grid; grid-template-columns: minmax(0, 1fr) 18rem; gap: 0 2rem; align-items: start; }
        .editor form { margin-top: 1.5rem; }
        .editor h3 { margin: 0; font-size: 1rem; }
        .actions { display: flex; flex-wrap: wrap; gap: 0 .75rem; }
        .results dl { display: grid; grid-template-columns: max-content 1fr; gap: .25rem 1rem; }
        .results dd { margin: 0; }
        @media (max-width: 40rem) {
            .editor { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

    <p><a href="{{ route('projects.index') }}">{{ __('projects.actions.back') }}</a></p>
    <p>{{ __('projects.editor.size', ['width' => $project['plan']['width'], 'depth' => $project['plan']['depth']]) }}</p>

    <div class="editor">
        <section aria-labelledby="plan-heading">
            <h2 id="plan-heading">{{ __('projects.editor.plan') }}</h2>
            <p id="plan-status" role="status">{{ __('projects.editor.loading') }}</p>
            <p id="plan-alert" class="error" role="alert"></p>
            <div id="plan" class="plan" tabindex="0" role="application"
                 aria-label="{{ __('projects.editing.canvas') }}" aria-describedby="plan-selection plan-shortcuts"
                 data-project-url="{{ route('projects.show', $project['id']) }}"
                 data-load-failed="{{ __('projects.editor.load_failed') }}"></div>
            <p id="plan-selection" role="status">{{ __('projects.editing.nothing_selected') }}</p>
            <div class="actions" role="group" aria-label="{{ __('projects.editing.actions') }}">
                <button type="button" id="plan-undo" disabled>{{ __('projects.editing.undo') }}</button>
                <button type="button" id="plan-redo" disabled>{{ __('projects.editing.redo') }}</button>
                <button type="button" id="plan-remove" disabled>{{ __('projects.editing.remove') }}</button>
            </div>
            <section class="results" aria-labelledby="room-results-heading">
                <h3 id="room-results-heading">{{ __('projects.results.heading') }}</h3>
                <p id="room-results-name" role="status">{{ __('projects.results.none_selected') }}</p>
                <dl id="room-results-values"></dl>
            </section>
        </section>

        <section aria-labelledby="add-heading">
            <h2 id="add-heading">{{ __('projects.editing.add') }}</h2>
            <form id="add-room" data-adds="room" aria-labelledby="add-room-heading">
                <h3 id="add-room-heading">{{ __('projects.editing.add_room') }}</h3>
                <label for="room-name">{{ __('projects.editing.room_name') }}</label>
                <input id="room-name" name="name" type="text" maxlength="50" required>
                <label for="room-type">{{ __('projects.editing.room_type') }}</label>
                <select id="room-type" name="type">
                    @foreach ($roomTypes as $type)
                        <option value="{{ $type }}">{{ __('calculators.options.'.$type) }}</option>
                    @endforeach
                </select>
                <label for="room-left">{{ __('projects.editing.room_left') }}</label>
                <input id="room-left" name="left" type="text" inputmode="decimal" value="0" required>
                <label for="room-top">{{ __('projects.editing.room_top') }}</label>
                <input id="room-top" name="top" type="text" inputmode="decimal" value="0" required>
                <label for="room-width">{{ __('projects.editing.room_width') }}</label>
                <input id="room-width" name="width" type="text" inputmode="decimal" required>
                <label for="room-depth">{{ __('projects.editing.room_depth') }}</label>
                <input id="room-depth" name="depth" type="text" inputmode="decimal" required>
                <button type="submit">{{ __('projects.editing.submit_room') }}</button>
            </form>

            <form id="edit-room" data-edits="room" aria-labelledby="edit-room-heading">
                <h3 id="edit-room-heading">{{ __('projects.editing.edit_room') }}</h3>
                <label for="edit-room-name">{{ __('projects.editing.edit_room_name') }}</label>
                <select id="edit-room-name" name="room" data-rooms required>
                    @foreach ($project['rooms'] as $room)
                        <option value="{{ $room['name'] }}">{{ $room['name'] }}</option>
                    @endforeach
                </select>
                <label for="edit-room-type">{{ __('projects.editing.room_type') }}</label>
                <select id="edit-room-type" name="type">
                    @foreach ($roomTypes as $type)
                        <option value="{{ $type }}" @selected($type === ($project['rooms'][0]['type'] ?? null))>{{ __('calculators.options.'.$type) }}</option>
                    @endforeach
                </select>
                <button type="submit">{{ __('projects.editing.submit_room_type') }}</button>
            </form>

            <form id="add-frame" data-adds="frame" aria-labelledby="add-frame-heading">
                <h3 id="add-frame-heading">{{ __('projects.editing.add_frame') }}</h3>
                <label for="frame-room">{{ __('projects.editing.frame_room') }}</label>
                <select id="frame-room" name="room" data-rooms required>
                    @foreach ($project['rooms'] as $room)
                        <option value="{{ $room['name'] }}">{{ $room['name'] }}</option>
                    @endforeach
                </select>
                <label for="frame-kind">{{ __('projects.editing.frame_kind') }}</label>
                <select id="frame-kind" name="kind">
                    @foreach (['door', 'window'] as $kind)
                        <option value="{{ $kind }}">{{ __('projects.frame_kinds.'.$kind) }}</option>
                    @endforeach
                </select>
                <label for="frame-wall">{{ __('projects.editing.frame_wall') }}</label>
                <select id="frame-wall" name="wall">
                    @foreach (['top', 'right', 'bottom', 'left'] as $wall)
                        <option value="{{ $wall }}">{{ ucfirst(__('projects.walls.'.$wall)) }}</option>
                    @endforeach
                </select>
                <label for="frame-offset">{{ __('projects.editing.frame_offset') }}</label>
                <input id="frame-offset" name="offset" type="text" inputmode="decimal" value="0" required>
                <label for="frame-width">{{ __('projects.editing.frame_width') }}</label>
                <input id="frame-width" name="width" type="text" inputmode="decimal" required>
                <button type="submit">{{ __('projects.editing.submit_frame') }}</button>
            </form>

            <form id="add-point" data-adds="point" aria-labelledby="add-point-heading">
                <h3 id="add-point-heading">{{ __('projects.editing.add_point') }}</h3>
                <label for="point-room">{{ __('projects.editing.point_room') }}</label>
                <select id="point-room" name="room" data-rooms required>
                    @foreach ($project['rooms'] as $room)
                        <option value="{{ $room['name'] }}">{{ $room['name'] }}</option>
                    @endforeach
                </select>
                <label for="point-kind">{{ __('projects.editing.point_kind') }}</label>
                <select id="point-kind" name="kind">
                    @foreach (['general_purpose_outlet', 'specific_purpose_outlet', 'switch', 'light_point'] as $kind)
                        <option value="{{ $kind }}">{{ __('projects.point_kinds.'.$kind) }}</option>
                    @endforeach
                </select>
                <label for="point-left">{{ __('projects.editing.point_left') }}</label>
                <input id="point-left" name="from_left" type="text" inputmode="decimal" required>
                <label for="point-top">{{ __('projects.editing.point_top') }}</label>
                <input id="point-top" name="from_top" type="text" inputmode="decimal" required>
                <button type="submit">{{ __('projects.editing.submit_point') }}</button>
            </form>
        </section>
    </div>

    <section aria-labelledby="shortcuts-heading">
        <h2 id="shortcuts-heading">{{ __('projects.editing.shortcuts') }}</h2>
        <ul id="plan-shortcuts">
            @foreach (['select', 'move', 'remove', 'clear', 'undo', 'redo', 'mouse'] as $shortcut)
                <li>{{ __('projects.editing.shortcut_'.$shortcut) }}</li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="legend-heading">
        <h2 id="legend-heading">{{ __('projects.editor.legend') }}</h2>
        <ul class="legend">
            <li>
                <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                    <line x1="4" y1="24" x2="24" y2="24" stroke="#b45309" stroke-width="4"/>
                    <path d="M 4 24 L 4 4 A 20 20 0 0 1 24 24" fill="none" stroke="#b45309" stroke-width="1.5"/>
                </svg>
                {{ __('projects.frame_kinds.door') }}
            </li>
            <li>
                <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                    <line x1="4" y1="16" x2="28" y2="16" stroke="#0369a1" stroke-width="6"/>
                    <line x1="4" y1="16" x2="28" y2="16" stroke="#ffffff" stroke-width="2"/>
                </svg>
                {{ __('projects.frame_kinds.window') }}
            </li>
            <li>
                <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                    <polygon points="16,7 25,23 7,23" fill="#ffffff" stroke="#0f172a" stroke-width="2"/>
                </svg>
                {{ __('projects.point_kinds.general_purpose_outlet') }}
            </li>
            <li>
                <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                    <polygon points="16,7 25,23 7,23" fill="#0f172a" stroke="#0f172a" stroke-width="2"/>
                </svg>
                {{ __('projects.point_kinds.specific_purpose_outlet') }}
            </li>
            <li>
                <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                    <circle cx="16" cy="16" r="7" fill="#0f172a"/>
                </svg>
                {{ __('projects.point_kinds.switch') }}
            </li>
            <li>
                <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                    <circle cx="16" cy="16" r="9" fill="#ffffff" stroke="#0f172a" stroke-width="2"/>
                    <path d="M 10 10 L 22 22 M 22 10 L 10 22" stroke="#0f172a" stroke-width="2"/>
                </svg>
                {{ __('projects.point_kinds.light_point') }}
            </li>
        </ul>
    </section>

    @php
        $shown = static fn (array $line): string => ($line['is_exact'] ? '' : '≈ ').$line['value'].($line['unit'] === null ? '' : ' '.$line['unit']);
    @endphp
    <section aria-labelledby="outline-heading">
        <h2 id="outline-heading">{{ __('projects.editor.outline') }}</h2>
        <ul id="plan-outline">
            @forelse ($project['rooms'] as $room)
                <li>
                    {{ __('projects.editor.room', ['name' => $room['name'], 'type' => __('calculators.options.'.$room['type']), 'width' => $room['width'], 'depth' => $room['depth'], 'left' => $room['left'], 'top' => $room['top']]) }}
                    <ul>
                        <li>{{ __('projects.results.outline', array_map($shown, $room['results'])) }}</li>
                        @forelse ($room['frames'] as $frame)
                            <li>{{ __('projects.editor.frame', ['kind' => __('projects.frame_kinds.'.$frame['kind']), 'wall' => __('projects.walls.'.$frame['wall']), 'width' => $frame['width'], 'offset' => $frame['offset']]) }}</li>
                        @empty
                            <li>{{ __('projects.editor.no_frames') }}</li>
                        @endforelse
                        @forelse ($room['points'] as $point)
                            <li>{{ __('projects.editor.point', ['kind' => __('projects.point_kinds.'.$point['kind']), 'left' => $point['from_left'], 'top' => $point['from_top']]) }}</li>
                        @empty
                            <li>{{ __('projects.editor.no_points') }}</li>
                        @endforelse
                    </ul>
                </li>
            @empty
                <li>{{ __('projects.editor.no_rooms') }}</li>
            @endforelse
        </ul>
    </section>

    @php
        $planText = [
            ...trans('projects.editing'),
            'frame_kinds' => trans('projects.frame_kinds'),
            'walls' => trans('projects.walls'),
            'point_kinds' => trans('projects.point_kinds'),
            'results' => trans('projects.results'),
            'room_types' => array_combine($roomTypes, array_map(static fn (string $type): string => __('calculators.options.'.$type), $roomTypes)),
        ];
    @endphp
    <script type="application/json" id="plan-text">@json($planText)</script>
    @vite('resources/js/project-editor.js')
</x-layouts.account>
