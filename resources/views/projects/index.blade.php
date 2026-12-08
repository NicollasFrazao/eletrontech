<x-layouts.account :title="__('projects.title')">
    @php
        // A total as a person reads it: "≈" when the rounding for display changed it, then its unit's symbol.
        $shown = static fn (\App\Application\Calculation\ResultLine $line): string => ($line->isExact ? '' : '≈ ')
            .$line->value.($line->unit === null ? '' : ' '.$line->unit->symbol);
    @endphp
    <ul>
        @forelse ($projects as $project)
            <li>
                <strong>{{ $project->summary->name }}</strong>
                ·
                @if ($project->totals === null)
                    {{ __('projects.totals.no_rooms') }}
                @else
                    {{ __('projects.totals.line', [
                        'rooms' => trans_choice('projects.totals.rooms', count($project->summary->rooms)),
                        'area' => $shown($project->totals->area),
                        'perimeter' => $shown($project->totals->perimeter),
                        'outlets' => $shown($project->totals->outlets),
                        'outlet_load' => $shown($project->totals->outletLoad),
                        'lighting_load' => $shown($project->totals->lightingLoad),
                    ]) }}
                @endif
                · <a href="{{ route('projects.editor', $project->summary->id->value) }}">{{ __('projects.open') }}</a>
            </li>
        @empty
            <li>{{ __('projects.empty') }}</li>
        @endforelse
    </ul>

    <section aria-labelledby="new-project">
        <h2 id="new-project">{{ __('projects.new') }}</h2>
        <form method="POST" action="{{ route('projects.store') }}">
            @csrf
            @include('accounts.field', ['name' => 'name', 'label' => __('projects.fields.name'), 'value' => old('name')])
            @include('accounts.field', ['name' => 'plan_width', 'label' => __('projects.fields.plan_width'), 'value' => old('plan_width')])
            @include('accounts.field', ['name' => 'plan_depth', 'label' => __('projects.fields.plan_depth'), 'value' => old('plan_depth')])
            <button type="submit">{{ __('projects.actions.create') }}</button>
        </form>
    </section>
</x-layouts.account>
