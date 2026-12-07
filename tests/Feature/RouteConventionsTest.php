<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\FileRecord;
use App\Infrastructure\Persistence\Eloquent\FolderRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Account\SignedUp;

/*
 * The routes of api-conventions.md (ADR 0015): each route of the issue #111 table answers at its new address and no
 * longer at the old one, and every form's redirect is a 303.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('answers at the new address of each route', function (string $method, string $uri, array $data, int $status): void {
    $user = SignedUp::verified();
    $this->actingAs($user)->post('/files/folders', ['name' => 'Plans']);
    $folder = FolderRecord::query()->sole()->id;
    $this->actingAs($user)->post('/files', ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'wire'), 'folder' => $folder]);
    $uri = strtr($uri, ['{file}' => (string) FileRecord::query()->sole()->id, '{folder}' => (string) $folder]);

    $this->actingAs($user)->call($method, $uri, $data)->assertStatus($status);
})->with([
    'deactivate the account' => ['DELETE', '/profile', ['deactivation_password' => 'correct horse'], 303],
    'convert a unit' => ['POST', '/tools/unit-converter/conversions', ['value' => '1', 'from' => 'kilowatt', 'to' => 'watt'], 200],
    'calculate' => ['POST', '/tools/calculators/basic-calculator/results', ['expression' => '1 + 1'], 200],
    'list the events' => ['GET', '/agenda/events', [], 200],
    'download the events' => ['GET', '/agenda/events?format=pdf', [], 200],
    "download a file's content" => ['GET', '/files/{file}/content', [], 200],
    "download a folder's archive" => ['GET', '/files/folders/{folder}/archive', [], 200],
]);

it('replaces a profile picture with PUT', function (): void {
    $this->actingAs(SignedUp::verified())
        ->put('/profile/images/photo', ['image' => UploadedFile::fake()->image('me.png', 600, 600)])
        ->assertStatus(303)
        ->assertRedirect('/profile');
});

it('no longer answers at the old address of each route', function (string $method, string $uri, int $status): void {
    $user = SignedUp::verified();
    $this->actingAs($user)->post('/files/folders', ['name' => 'Plans']);
    $folder = FolderRecord::query()->sole()->id;
    $this->actingAs($user)->post('/files', ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'wire'), 'folder' => $folder]);
    $uri = strtr($uri, ['{file}' => (string) FileRecord::query()->sole()->id, '{folder}' => (string) $folder]);

    $this->actingAs($user)->call($method, $uri)->assertStatus($status);

    expect($user->refresh()->reactivation_deadline)->toBeNull();
})->with([
    'deactivate' => ['POST', '/profile/deactivate', 404],
    'export to PDF' => ['POST', '/agenda/export/pdf', 404],
    'export to TXT' => ['POST', '/agenda/export/txt', 404],
    'file download' => ['GET', '/files/{file}/download', 404],
    'folder download' => ['GET', '/files/folders/{folder}/download', 404],
    // These paths remain, read with GET, so a POST to them is a method the resource does not allow.
    'image upload' => ['POST', '/profile/images/photo', 405],
    'conversion' => ['POST', '/tools/unit-converter', 405],
    'calculation' => ['POST', '/tools/calculators/basic-calculator', 405],
]);

it('redirects with 303 after each form, accepted or refused', function (string $method, string $uri, array $data): void {
    $user = SignedUp::verified();
    $this->actingAs($user)->post('/files/folders', ['name' => 'Plans']);
    $uri = str_replace('{folder}', (string) FolderRecord::query()->sole()->id, $uri);

    $this->actingAs($user)->from('/profile')->call($method, $uri, $data)->assertStatus(303);
})->with([
    'details' => ['PUT', '/profile/details', ['name' => 'Ana Lima', 'phone_number' => '11987654321']],
    'preferences' => ['PUT', '/profile/preferences', ['is_night_mode' => '1']],
    'password refused' => ['PUT', '/profile/password', ['current_password' => 'wrong', 'password' => 'x', 'password_confirmation' => 'x']],
    'deactivation refused' => ['DELETE', '/profile', ['deactivation_password' => 'wrong horse']],
    'event' => ['POST', '/agenda/events', ['title' => 'Visit', 'starts_at' => '2026-12-01T14:30']],
    'folder' => ['POST', '/files/folders', ['name' => 'Kitchen']],
    'folder deleted' => ['DELETE', '/files/folders/{folder}', []],
    'feedback' => ['POST', '/feedback', ['subject' => 'praise', 'message' => 'Great']],
    'project' => ['POST', '/projects', ['name' => 'Flat', 'plan_width' => '600', 'plan_depth' => '400']],
    'sign out' => ['POST', '/logout', []],
]);

it('keeps a redirect after a GET as it is', function (): void {
    $this->get('/profile')->assertStatus(302)->assertRedirect('/login');
});
