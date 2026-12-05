<?php

declare(strict_types=1);

use App\Domain\Account\ActivityType;
use App\Infrastructure\Filament\Dashboard\AccessesChart;
use App\Infrastructure\Filament\Dashboard\ActivityChart;
use App\Infrastructure\Filament\Dashboard\CalculationsChart;
use App\Infrastructure\Filament\Dashboard\DownloadsChart;
use App\Infrastructure\Filament\Dashboard\UsageFigures;
use App\Infrastructure\Filament\Dashboard\UsageOverview;
use App\Infrastructure\Persistence\Eloquent\ActivityRecord;
use App\Infrastructure\Persistence\Eloquent\FileRecord;
use App\Infrastructure\Persistence\Eloquent\FolderRecord;
use App\Infrastructure\Persistence\Eloquent\ToolUseRecord;
use App\Infrastructure\Persistence\Eloquent\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Account\SignedUp;

/*
 * E8 (#60): the dashboard's figures, counted from the activity log, the tool uses and the sessions.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(new DateTimeImmutable('2026-12-05 12:00:00'));
    // Signing up and confirming the email write activity of their own; the tests count only theirs.
    $this->ana = SignedUp::verified();
    $this->bia = SignedUp::verified('bia@example.com', '111.444.777-35');
    ActivityRecord::query()->delete();
});

/**
 * Writes an activity row of the account, at that moment.
 */
function activity(User $user, ActivityType $type, string $at): void
{
    ActivityRecord::query()->create(['user_id' => $user->id, 'type' => $type->value, 'occurred_at' => $at]);
}

/**
 * Writes a tool use of the account, at that moment.
 */
function toolUse(User $user, string $at, string $tool = 'ohms-law'): void
{
    ToolUseRecord::query()->create(['user_id' => $user->id, 'tool_id' => $tool, 'used_at' => $at]);
}

/**
 * Writes a database session, of an account or a guest, whose last request was at that moment.
 */
function onlineSession(?User $user, string $lastRequest): void
{
    DB::table('sessions')->insert([
        'id' => bin2hex(random_bytes(20)),
        'user_id' => $user?->id,
        'payload' => '',
        'last_activity' => new DateTimeImmutable($lastRequest)->getTimestamp(),
    ]);
}

it('counts as online each account with a request in the last five minutes, once', function (): void {
    onlineSession($this->ana, '2026-12-05 11:59:00');
    onlineSession($this->ana, '2026-12-05 11:56:00');
    onlineSession($this->bia, '2026-12-05 11:54:59');
    onlineSession(null, '2026-12-05 11:59:30');

    expect(resolve(UsageFigures::class)->usersOnline())->toBe(1);
});

it('counts the sign-ins of each of the last 30 days, today included', function (): void {
    activity($this->ana, ActivityType::SignedIn, '2026-12-05 08:00:00');
    activity($this->bia, ActivityType::SignedIn, '2026-12-05 11:00:00');
    activity($this->ana, ActivityType::SignedIn, '2026-12-01 23:59:59');
    activity($this->ana, ActivityType::SignedIn, '2026-11-06 00:00:00');
    activity($this->ana, ActivityType::SignedIn, '2026-11-05 23:59:59');
    activity($this->ana, ActivityType::SignedOut, '2026-12-05 09:00:00');

    $perDay = resolve(UsageFigures::class)->accessesPerDay();

    expect($perDay)->toHaveCount(30)
        ->and(array_key_first($perDay))->toBe('2026-11-06')
        ->and(array_key_last($perDay))->toBe('2026-12-05')
        ->and($perDay['2026-12-05'])->toBe(2)
        ->and($perDay['2026-12-01'])->toBe(1)
        ->and($perDay['2026-11-06'])->toBe(1)
        ->and($perDay['2026-12-02'])->toBe(0)
        ->and(array_sum($perDay))->toBe(4);
});

it('counts the tool uses of each day as calculations', function (): void {
    toolUse($this->ana, '2026-12-05 10:00:00');
    toolUse($this->bia, '2026-12-05 10:30:00', 'unit-converter');
    toolUse($this->ana, '2026-12-04 10:00:00');
    toolUse($this->ana, '2026-11-01 10:00:00');

    $perDay = resolve(UsageFigures::class)->calculationsPerDay();

    expect($perDay['2026-12-05'])->toBe(2)
        ->and($perDay['2026-12-04'])->toBe(1)
        ->and(array_sum($perDay))->toBe(3);
});

it('counts the file and folder downloads made through the file manager', function (): void {
    Storage::fake('local');
    $this->actingAs($this->ana)->post('/files/folders', ['name' => 'Plans']);
    $folder = FolderRecord::query()->sole()->id;
    $this->actingAs($this->ana)->post('/files', [
        'file' => UploadedFile::fake()->createWithContent('notes.txt', 'wire'),
        'folder' => $folder,
    ]);
    $file = FileRecord::query()->sole()->id;

    $this->actingAs($this->ana)->get("/files/{$file}/download")->assertOk();
    $this->actingAs($this->ana)->get("/files/{$file}/download")->assertOk();
    $this->actingAs($this->ana)->get("/files/folders/{$folder}/download")->assertOk();
    activity($this->bia, ActivityType::FileDownloaded, '2026-12-03 10:00:00');

    $perDay = resolve(UsageFigures::class)->downloadsPerDay();

    expect($perDay['2026-12-05'])->toBe(3)
        ->and($perDay['2026-12-03'])->toBe(1)
        ->and(array_sum($perDay))->toBe(4);
});

it('counts the actions of the period by type, the most frequent first', function (): void {
    activity($this->ana, ActivityType::SignedIn, '2026-12-05 08:00:00');
    activity($this->bia, ActivityType::SignedIn, '2026-12-04 08:00:00');
    activity($this->ana, ActivityType::PackageBought, '2026-12-04 09:00:00');
    activity($this->ana, ActivityType::SignedOut, '2026-11-01 09:00:00');

    expect(resolve(UsageFigures::class)->activityByType())->toBe([
        'signed_in' => 2,
        'package_bought' => 1,
    ]);
});

it('shows the online accounts and the figures of today and of the period', function (): void {
    onlineSession($this->ana, '2026-12-05 11:59:00');
    activity($this->ana, ActivityType::SignedIn, '2026-12-05 08:00:00');
    activity($this->bia, ActivityType::SignedIn, '2026-12-04 08:00:00');
    toolUse($this->ana, '2026-12-05 10:00:00');

    Livewire::test(UsageOverview::class)
        ->assertSeeInOrder(['Users online', '1', 'Active in the last 5 minutes'])
        ->assertSeeInOrder(['Accesses today', '1', '2 in the last 30 days'])
        ->assertSeeInOrder(['Calculations today', '1', '1 in the last 30 days'])
        ->assertSeeInOrder(['Downloads today', '0', '0 in the last 30 days']);
});

it('shows each daily chart with the total of its period', function (string $chart, string $text): void {
    activity($this->ana, ActivityType::SignedIn, '2026-12-05 08:00:00');
    activity($this->ana, ActivityType::FileDownloaded, '2026-12-04 08:00:00');
    activity($this->ana, ActivityType::FolderDownloaded, '2026-12-04 08:30:00');
    toolUse($this->ana, '2026-12-05 10:00:00');
    toolUse($this->ana, '2026-12-01 10:00:00');
    toolUse($this->bia, '2026-11-20 10:00:00');

    Livewire::test($chart)->assertSee($text);
})->with([
    'accesses' => [AccessesChart::class, 'Accesses: 1 in the last 30 days'],
    'calculations' => [CalculationsChart::class, 'Calculations: 3 in the last 30 days'],
    'downloads' => [DownloadsChart::class, 'Downloads: 2 in the last 30 days'],
]);

it('shows the activity chart with the count of each type', function (): void {
    activity($this->ana, ActivityType::SignedIn, '2026-12-05 08:00:00');
    activity($this->bia, ActivityType::SignedIn, '2026-12-04 08:00:00');
    activity($this->ana, ActivityType::FileDownloaded, '2026-12-04 08:00:00');

    Livewire::test(ActivityChart::class)
        ->assertSee('Activity in the last 30 days')
        ->assertSee('Signed in: 2; File downloaded: 1');
});

it('puts the widgets on the dashboard of the panel', function (): void {
    $this->ana->forceFill(['role' => 'administrator'])->save();

    $this->actingAs($this->ana)->get('/admin')->assertOk()
        ->assertSeeLivewire(UsageOverview::class)
        ->assertSeeLivewire(AccessesChart::class)
        ->assertSeeLivewire(ActivityChart::class)
        ->assertSeeLivewire(CalculationsChart::class)
        ->assertSeeLivewire(DownloadsChart::class);
});
