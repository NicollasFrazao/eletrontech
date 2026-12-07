<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\EventRecord;
use App\Infrastructure\Persistence\Eloquent\FileRecord;
use App\Infrastructure\Persistence\Eloquent\FolderRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Account\SignedUp;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('adds an event and shows it in its month, and not in another', function (): void {
    $user = SignedUp::verified();

    $this->actingAs($user)->from('/agenda/events')
        ->post('/agenda/events', ['title' => 'Site visit', 'starts_at' => '2026-12-01T14:30', 'description' => 'Bring the meter'])
        ->assertRedirect('/agenda/events');

    $this->actingAs($user)->get('/agenda/events?month=2026-12')->assertOk()->assertSee('2026-12-01 14:30')->assertSee('Site visit');
    $this->actingAs($user)->get('/agenda/events?month=2027-01')->assertOk()->assertDontSee('Site visit');
    $this->actingAs($user)->get('/agenda/events?month=2026-13')->assertNotFound();
});

it('puts each refused value on its field', function (string $field, string $value, string $message): void {
    $form = ['title' => 'Visit', 'starts_at' => '2026-12-01T14:30', 'description' => '', $field => $value];

    $this->actingAs(SignedUp::verified())->post('/agenda/events', $form)->assertSessionHasErrors([$field => $message]);

    expect(EventRecord::query()->count())->toBe(0);
})->with([
    ['title', str_repeat('a', 51), 'Type a title of up to 50 characters.'],
    ['starts_at', '2026-02-30T10:00', 'Choose a valid date and time.'],
    ['description', str_repeat('a', 501), 'Use up to 500 characters.'],
]);

it('edits, searches and deletes an event', function (): void {
    $user = SignedUp::verified();
    $this->actingAs($user)->post('/agenda/events', ['title' => 'Visit', 'starts_at' => '2026-12-01T14:30']);
    $id = EventRecord::query()->sole()->id;

    $this->actingAs($user)->get("/agenda/events/{$id}/edit")->assertOk()->assertSee('value="2026-12-01T14:30"', false);
    $form = ['title' => 'Panel swap', 'starts_at' => '2026-12-02T09:00', 'description' => 'Main board'];
    $this->actingAs($user)->put("/agenda/events/{$id}", $form)
        ->assertRedirect('/agenda/events');
    $this->actingAs($user)->get('/agenda/events?search=board')->assertSee('Panel swap');
    $this->actingAs($user)->delete("/agenda/events/{$id}")->assertRedirect('/agenda/events');

    expect(EventRecord::query()->count())->toBe(0);
});

it("finds nothing of another person's events", function (string $method, string $uri): void {
    $ana = SignedUp::verified();
    $this->actingAs($ana)->post('/agenda/events', ['title' => 'Visit', 'starts_at' => '2026-12-01T14:30']);
    $id = EventRecord::query()->sole()->id;
    $bia = SignedUp::verified('bia@example.com', '123.456.789-09');

    $this->actingAs($bia)->call($method, str_replace('{id}', (string) $id, $uri), ['title' => 'Mine', 'starts_at' => '2026-12-01T14:30'])
        ->assertNotFound();
    $this->actingAs($bia)->get('/agenda/events?search=Visit')->assertDontSee('2026-12-01 14:30');

    expect(EventRecord::query()->sole()->title)->toBe('Visit');
})->with([
    ['GET', '/agenda/events/{id}/edit'],
    ['PUT', '/agenda/events/{id}'],
    ['DELETE', '/agenda/events/{id}'],
]);

it('downloads every event as a PDF or a text document, and stores no file', function (string $format, string $mediaType): void {
    $this->travelTo('2026-12-07 09:15:30');
    $user = SignedUp::verified();
    $this->actingAs($user)->post('/agenda/events', ['title' => 'Site visit', 'starts_at' => '2026-12-01T14:30', 'description' => 'Meter']);

    $response = $this->actingAs($user)->get("/agenda/events?format={$format}")
        ->assertOk()
        ->assertDownload("events-2026-12-07-091530.{$format}")
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Type'))->toStartWith($mediaType)
        ->and(FolderRecord::query()->count())->toBe(0)
        ->and(FileRecord::query()->count())->toBe(0);
})->with([
    'PDF' => ['pdf', 'application/pdf'],
    'TXT' => ['txt', 'text/plain'],
]);

it('writes the events in the documents', function (): void {
    $user = SignedUp::verified();
    $this->actingAs($user)->post('/agenda/events', ['title' => 'Site visit', 'starts_at' => '2026-12-01T14:30', 'description' => 'Meter']);

    expect($this->actingAs($user)->get('/agenda/events?format=txt')->getContent())->toBe("2026-12-01 14:30 - Site visit\nMeter\n")
        ->and($this->actingAs($user)->get('/agenda/events?format=pdf')->getContent())->toStartWith('%PDF-');
});

it('answers not found for a format that does not exist', function (): void {
    $this->actingAs(SignedUp::verified())->get('/agenda/events?format=docx')->assertNotFound();
});

it('sends the old agenda address to the events for good', function (): void {
    $this->actingAs(SignedUp::verified())->get('/agenda')->assertStatus(301)->assertRedirect('/agenda/events');
});

it('no longer answers on the old export routes', function (string $format): void {
    $this->actingAs(SignedUp::verified())->post("/agenda/export/{$format}")->assertNotFound();
})->with(['pdf', 'txt']);

it('redirects with 303 after each form', function (): void {
    $user = SignedUp::verified();
    $this->actingAs($user)->from('/agenda/events')
        ->post('/agenda/events', ['title' => 'Visit', 'starts_at' => '2026-12-01T14:30'])
        ->assertStatus(303);
    $id = EventRecord::query()->sole()->id;

    $this->actingAs($user)->put("/agenda/events/{$id}", ['title' => 'Visit', 'starts_at' => '2026-12-02T14:30'])->assertStatus(303);
    $this->actingAs($user)->delete("/agenda/events/{$id}")->assertStatus(303);
});

it('keeps the agenda to signed-in, confirmed accounts', function (): void {
    $this->get('/agenda/events')->assertRedirect('/login');
    $this->actingAs(SignedUp::unverified())->get('/agenda/events')->assertRedirect('/email/verify');
});
