{{--
    The offline page (E9, #101): the service worker keeps it and shows it when a page or a form post needs the
    network and there is none, instead of the browser's error. It holds nothing of any account.
--}}
<x-layouts.account :title="__('installable-app.offline.title')">
    <p>{{ __('installable-app.offline.intro') }}</p>
    <p>{{ __('installable-app.offline.calculations') }}</p>
    <p>{{ __('installable-app.offline.retry') }}</p>
    <p><a href="{{ route('home') }}">{{ __('installable-app.offline.home') }}</a></p>
</x-layouts.account>
