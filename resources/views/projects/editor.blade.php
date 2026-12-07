{{--
    The floor-plan editor (E6, #119, ADR 0014): resources/js/project-editor.js reads the saved project from the JSON
    API and draws it with Konva.js. The canvas is hidden from screen readers; the outline below says the same in text.
--}}
<x-layouts.account :title="$project['name']" :wide="true">
    <style>
        .plan { width: 100%; min-height: 12rem; background: #ffffff; border: 1px solid #cbd5e1; }
        .legend { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; padding: 0; list-style: none; }
        .legend li { display: flex; align-items: center; gap: .5rem; }
        .legend svg { flex: none; background: #ffffff; border: 1px solid #cbd5e1; }
    </style>

    <p><a href="{{ route('projects.index') }}">{{ __('projects.actions.back') }}</a></p>
    <p>{{ __('projects.editor.size', ['width' => $project['plan']['width'], 'depth' => $project['plan']['depth']]) }}</p>

    <section aria-labelledby="plan-heading">
        <h2 id="plan-heading">{{ __('projects.editor.plan') }}</h2>
        <p id="plan-status" role="status">{{ __('projects.editor.loading') }}</p>
        <div id="plan" class="plan" aria-hidden="true"
             data-project-url="{{ route('projects.show', $project['id']) }}"
             data-load-failed="{{ __('projects.editor.load_failed') }}"></div>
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

    <section aria-labelledby="outline-heading">
        <h2 id="outline-heading">{{ __('projects.editor.outline') }}</h2>
        <ul>
            @forelse ($project['rooms'] as $room)
                <li>
                    {{ __('projects.editor.room', ['name' => $room['name'], 'width' => $room['width'], 'depth' => $room['depth'], 'left' => $room['left'], 'top' => $room['top']]) }}
                    <ul>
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

    @vite('resources/js/project-editor.js')
</x-layouts.account>
