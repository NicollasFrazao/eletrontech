{{--
    The About page (E9, #113), ported from the 2015 mobile site's `Sobre.html`: what EletronTech is, the version from
    the configuration, and its authorship. Public and static; the service worker may keep it for a guest (ADR 0011).
--}}
<x-layouts.account :title="__('about.title')">
    <p>{{ __('about.intro') }}</p>
    <p>{{ __('about.version', ['version' => config('app.version')]) }}</p>
    <p>{{ __('about.developed_by', ['from' => config('app.first_year'), 'to' => now()->year]) }}</p>
    <p>{{ __('about.rights') }}</p>
    <p><a href="{{ route('home') }}">{{ __('about.home') }}</a></p>
</x-layouts.account>
