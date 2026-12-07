<x-layouts.account :title="__('projects.title')">
    <ul>
        @forelse ($projects as $project)
            <li>
                <strong>{{ $project->name }}</strong>
                · <a href="{{ route('projects.editor', $project->id->value) }}">{{ __('projects.open') }}</a>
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
