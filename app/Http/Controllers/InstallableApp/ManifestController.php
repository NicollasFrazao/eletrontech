<?php

declare(strict_types=1);

namespace App\Http\Controllers\InstallableApp;

use Illuminate\Http\JsonResponse;

/**
 * The web app manifest (E9, #101): what a phone needs to install EletronTech as an app, with its name in the
 * person's language and the icons under `public/icons/`.
 */
final readonly class ManifestController
{
    /**
     * The colour of the app's shell: the dark background of the home page.
     */
    public const string THEME_COLOUR = '#0f172a';

    /**
     * Returns the manifest as `application/manifest+json`.
     */
    public function show(): JsonResponse
    {
        return response()->json([
            'name' => __('installable-app.name'),
            'short_name' => __('installable-app.short_name'),
            'description' => __('installable-app.description'),
            'lang' => str_replace('_', '-', app()->getLocale()),
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'theme_color' => self::THEME_COLOUR,
            'background_color' => self::THEME_COLOUR,
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], headers: ['Content-Type' => 'application/manifest+json']);
    }
}
