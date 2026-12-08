<?php

declare(strict_types=1);

use App\Application\Agenda\EventInput;
use App\Application\Agenda\ExportEvents;
use App\Application\Agenda\RecordEvent;
use App\Application\Agenda\ShowAgenda;
use App\Domain\Account\AccountId;
use App\Domain\Agenda\Event;
use App\Domain\Agenda\EventNotFound;
use App\Domain\Agenda\ExportFormat;
use Tests\Support\Account\FixedClock;
use Tests\Support\Agenda\InMemoryEventRepository;
use Tests\Support\Agenda\TitlesDocument;

/**
 * Lists the titles of the events.
 *
 * @param  list<Event>  $events
 *
 * @return list<string>
 */
function titles(array $events): array
{
    return array_map(static fn (Event $event): string => $event->details->title, $events);
}

it("adds, edits and deletes the owner's events, and finds no other person's", function (): void {
    $events = new InMemoryEventRepository;
    $record = new RecordEvent($events);
    $ana = new AccountId(1);
    $id = $record->add($ana, new EventInput('Visit', '2026-12-01 14:30', ''))->value;

    $record->update($ana, $id, new EventInput('Site visit', '2026-12-02 09:00', 'Meter'));

    expect(new ShowAgenda($events)->event($ana, $id)->details->title)->toBe('Site visit')
        ->and(static fn () => $record->update(new AccountId(2), $id, new EventInput('Mine', '2026-12-02 09:00', '')))
        ->toThrow(EventNotFound::class)
        ->and(static fn () => $record->delete(new AccountId(2), $id))->toThrow(EventNotFound::class);

    $record->delete($ana, $id);

    expect(static fn (): Event => new ShowAgenda($events)->event($ana, $id))->toThrow(EventNotFound::class);
});

it('shows a month and a search, by date and time', function (): void {
    $events = new InMemoryEventRepository;
    $record = new RecordEvent($events);
    $ana = new AccountId(1);
    $record->add($ana, new EventInput('Second', '2026-12-31 23:59', 'panel'));
    $record->add($ana, new EventInput('First', '2026-12-01 00:00', ''));
    $record->add($ana, new EventInput('January', '2027-01-01 00:00', 'Panel'));
    $record->add(new AccountId(2), new EventInput('Bia', '2026-12-10 10:00', 'panel'));

    $agenda = new ShowAgenda($events);

    expect(titles($agenda->month($ana, '2026-12')))->toBe(['First', 'Second'])
        ->and(titles($agenda->search($ana, 'PANEL')))->toBe(['Second', 'January'])
        ->and($agenda->search($ana, '  '))->toBe([])
        ->and(static fn (): array => $agenda->month($ana, '2026-13'))->toThrow(InvalidArgumentException::class);
});

it('exports the events to a document to download, and stores nothing', function (): void {
    $events = new InMemoryEventRepository;
    $ana = new AccountId(1);
    new RecordEvent($events)->add($ana, new EventInput('Visit', '2026-12-01 14:30', ''));
    $export = new ExportEvents($events, new TitlesDocument, new FixedClock);

    $text = $export->handle($ana, ExportFormat::Text);
    $pdf = $export->handle($ana, ExportFormat::Pdf);

    expect([$text->name, $text->mediaType, $text->content])->toBe(['events-2026-11-25-100000.txt', 'text/plain', 'txt:Visit'])
        ->and([$pdf->name, $pdf->mediaType, $pdf->content])->toBe(['events-2026-11-25-100000.pdf', 'application/pdf', 'pdf:Visit'])
        ->and($export->handle(new AccountId(2), ExportFormat::Text)->content)->toBe('txt:');
});
