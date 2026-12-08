<?php

declare(strict_types=1);

use App\Domain\Account\Role;
use App\Infrastructure\Filament\Accounts\ListAccounts;
use App\Infrastructure\Filament\Activity\ListActivities;
use App\Infrastructure\Filament\Reports\PdfExport;
use App\Infrastructure\Persistence\Eloquent\ActivityRecord;
use App\Infrastructure\Persistence\Eloquent\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\View;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\Account\SignedUp;

/*
 * E8's reports (the activity log and the user list of 2015's `et-admin/`): the activity log in the panel,
 * filtered by person, type and date, and both lists exported as PDF.
 */
uses(RefreshDatabase::class);

/**
 * Creates Ana, a confirmed administrator signed in to the panel, and Bia, a member; the log holds only the
 * entries written here, so each test knows every row.
 *
 * @return array{User, User}
 */
function reportAccounts(): array
{
    $ana = SignedUp::verified();
    $ana->forceFill(['role' => Role::Administrator->value])->save();
    $bia = SignedUp::verified('bia@example.com', '111.444.777-35');
    ActivityRecord::query()->delete();
    test()->actingAs($ana->refresh());

    return [$ana, $bia];
}

/**
 * Writes one entry of the log.
 */
function logged(User $user, string $type, string $at): ActivityRecord
{
    return ActivityRecord::query()->create(['user_id' => $user->id, 'type' => $type, 'occurred_at' => $at]);
}

/**
 * Keeps what the export hands its Blade page, so a test can read the PDF's rows.
 *
 * @return ArrayObject<string, mixed>
 */
function capturedReport(string $view): ArrayObject
{
    $captured = new ArrayObject;
    View::composer($view, static function (Illuminate\View\View $page) use ($captured): void {
        $captured->exchangeArray($page->getData());
    });

    return $captured;
}

/**
 * Downloads the export of a list page, called the way the header button does it.
 */
function exportPdf(Testable $page): Testable
{
    return $page->callAction('exportPdf');
}

it('refuses the activity log to a member and sends a guest to sign in', function (): void {
    [, $bia] = reportAccounts();

    $this->actingAs($bia)->get('/admin/activity')->assertForbidden();

    auth()->logout();
    $this->get('/admin/activity')->assertRedirect('/login');
});

it('lists the activity log to an administrator, newest first, with the person and the type', function (): void {
    [$ana, $bia] = reportAccounts();
    logged($ana, 'signed_in', '2026-12-01 08:00:00');
    logged($bia, 'package_bought', '2026-12-03 10:30:00');

    $this->get('/admin/activity')
        ->assertOk()
        ->assertSeeInOrder(['2026-12-03 10:30', 'bia@example.com', 'Package bought', '2026-12-01 08:00', 'ana@example.com', 'Signed in'])
        ->assertSee('Export PDF');

    Livewire::test(ListActivities::class)
        ->assertCanSeeTableRecords(ActivityRecord::query()->orderByDesc('occurred_at')->get(), inOrder: true);
});

it('has no page to write an entry of the log', function (): void {
    reportAccounts();

    $this->get('/admin/activity/create')->assertNotFound();
});

it('filters the activity log by person, by type and by date', function (): void {
    [$ana, $bia] = reportAccounts();
    $first = logged($ana, 'signed_in', '2026-12-01 08:00:00');
    $second = logged($bia, 'signed_in', '2026-12-02 23:59:00');
    $third = logged($bia, 'password_changed', '2026-12-03 00:00:00');
    $fourth = logged($ana, 'signed_out', '2026-12-04 18:00:00');

    Livewire::test(ListActivities::class)
        ->filterTable('user_id', $bia->id)
        ->assertCanSeeTableRecords([$second, $third])
        ->assertCanNotSeeTableRecords([$first, $fourth])
        ->resetTableFilters()
        ->filterTable('type', 'signed_in')
        ->assertCanSeeTableRecords([$first, $second])
        ->assertCanNotSeeTableRecords([$third, $fourth])
        ->resetTableFilters()
        ->filterTable('occurred_at', ['from' => '2026-12-02', 'until' => '2026-12-03'])
        ->assertCanSeeTableRecords([$second, $third])
        ->assertCanNotSeeTableRecords([$first, $fourth])
        ->resetTableFilters()
        ->filterTable('occurred_at', ['from' => '2026-12-03'])
        ->assertCanSeeTableRecords([$third, $fourth])
        ->assertCountTableRecords(2)
        ->resetTableFilters()
        ->filterTable('occurred_at', ['until' => '2026-12-01'])
        ->assertCanSeeTableRecords([$first])
        ->assertCountTableRecords(1);
});

it('keeps listing the actions of a closed account under the name closing keeps', function (): void {
    [, $bia] = reportAccounts();
    logged($bia, 'closed', '2026-12-04 12:00:00');
    $bia->forceFill(['email' => null, 'cpf' => null, 'closed_at' => '2026-12-04 12:00:00'])->save();

    $this->get('/admin/activity')->assertOk()->assertSee('Account closed')->assertSee($bia->name);
});

it('exports the filtered activity log as a PDF', function (): void {
    Date::setTestNow('2026-12-05 14:30:15');
    [$ana, $bia] = reportAccounts();
    logged($ana, 'signed_in', '2026-12-01 08:00:00');
    $older = logged($bia, 'signed_in', '2026-12-02 09:00:00');
    $newer = logged($bia, 'password_changed', '2026-12-03 10:00:00');
    $report = capturedReport('exports.activity-log');

    $page = exportPdf(Livewire::test(ListActivities::class)->filterTable('user_id', $bia->id))
        ->assertFileDownloaded('activity-log-2026-12-05-143015.pdf', contentType: 'application/pdf');

    expect(base64_decode((string) data_get($page->effects, 'download.content'), true))->toStartWith('%PDF-')
        ->and($report['rows']->modelKeys())->toBe([$newer->id, $older->id])
        ->and($report['total'])->toBe(2)
        ->and($report['exportedAt']->format('Y-m-d H:i:s'))->toBe('2026-12-05 14:30:15');
});

it('exports the user list as a PDF, with the search applied and the closed accounts left out', function (): void {
    Date::setTestNow('2026-12-05 09:00:00');
    [$ana, $bia] = reportAccounts();
    $cleo = SignedUp::verified('cleo@example.com', '935.411.347-80');
    $cleo->forceFill(['email' => null, 'cpf' => null, 'closed_at' => '2026-12-04 12:00:00'])->save();
    $report = capturedReport('exports.accounts');

    exportPdf(Livewire::test(ListAccounts::class))->assertFileDownloaded('accounts-2026-12-05-090000.pdf');

    expect($report['rows']->modelKeys())->toEqualCanonicalizing([$ana->id, $bia->id])
        ->and($report['total'])->toBe(2);

    exportPdf(Livewire::test(ListAccounts::class)->searchTable('bia@'))->assertFileDownloaded();

    expect($report['rows']->modelKeys())->toBe([$bia->id]);
});

it('shows the role and the status of each account, and no CPF, in the user list', function (): void {
    [$ana, $bia] = reportAccounts();
    $bia->forceFill(['reactivation_deadline' => '2027-01-01 00:00:00'])->save();

    $html = view('exports.accounts', [
        'rows' => User::query()->orderBy('id')->get(),
        'total' => 2,
        'limit' => PdfExport::ROW_LIMIT,
        'exportedAt' => Date::parse('2026-12-05 09:00:00'),
    ])->render();

    expect($html)->toContain('Accounts', 'Exported on 2026-12-05 09:00', '2 rows')
        ->toContain($ana->name, 'ana@example.com', 'Administrator', 'Active')
        ->toContain('bia@example.com', 'Member', 'Deactivated')
        ->not->toContain('52998224725', '11144477735');
});

it('says when a report lists only the first rows, and when nothing matches', function (): void {
    $html = view('exports.activity-log', [
        'rows' => ActivityRecord::query()->get(),
        'total' => 2500,
        'limit' => PdfExport::ROW_LIMIT,
        'exportedAt' => Date::parse('2026-12-05 09:00:00'),
    ])->render();

    expect($html)->toContain('2500 rows', 'only the first 2000 are listed', 'Nothing matches the filters.');
});

it('limits a report to its first rows and counts them all', function (): void {
    [$ana] = reportAccounts();
    $at = Date::parse('2026-12-01 00:00:00');
    $rows = [];

    for ($index = 0; $index < PdfExport::ROW_LIMIT + 1; $index++) {
        $rows[] = ['user_id' => $ana->id, 'type' => 'signed_in', 'occurred_at' => $at->copy()->addMinutes($index)];
    }

    ActivityRecord::query()->insert($rows);
    $report = capturedReport('exports.activity-log');

    exportPdf(Livewire::test(ListActivities::class))->assertFileDownloaded();

    expect($report['rows'])->toHaveCount(PdfExport::ROW_LIMIT)
        ->and($report['total'])->toBe(PdfExport::ROW_LIMIT + 1)
        ->and($report['rows']->first()->occurred_at->format('Y-m-d H:i'))->toBe('2026-12-02 09:20');
});
