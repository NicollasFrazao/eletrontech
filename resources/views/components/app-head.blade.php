{{--
    The installable app (E9, #101), in the head of every page: the web app manifest, the icons, the colour of the
    browser's bar, and the script that registers the service worker (ADR 0011).
--}}
<meta name="theme-color" content="{{ \App\Http\Controllers\InstallableApp\ManifestController::THEME_COLOUR }}">
<link rel="manifest" href="{{ route('manifest') }}">
<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<script src="/register-sw.js" defer></script>
