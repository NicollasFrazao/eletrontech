<?php

declare(strict_types=1);

namespace App\Infrastructure\Agenda;

use App\Domain\Agenda\Event;
use App\Domain\Agenda\EventDocument;
use App\Domain\Agenda\ExportFormat;
use App\Infrastructure\Reports\PdfRenderer;

/**
 * The events as a PDF made with Dompdf from a Blade page (`exports/events`), or as plain text. Dompdf
 * replaces the mPDF of 2015: it is LGPL, so it fits the MIT licence, and it reads no remote files.
 */
final readonly class DompdfEventDocument implements EventDocument
{
    public function __construct(
        private PdfRenderer $renderer,
    ) {}

    /**
     * Renders the events and returns the document's bytes.
     *
     * @param  list<Event>  $events
     */
    public function render(array $events, ExportFormat $format): string
    {
        return $format === ExportFormat::Pdf ? $this->pdf($events) : $this->text($events);
    }

    /**
     * A PDF of the events.
     *
     * @param  list<Event>  $events
     */
    private function pdf(array $events): string
    {
        return $this->renderer->render('exports.events', ['events' => $events]);
    }

    /**
     * The events as text, one block each.
     *
     * @param  list<Event>  $events
     */
    private function text(array $events): string
    {
        $blocks = array_map(
            static fn (Event $event): string => $event->details->startsAt->format('Y-m-d H:i').' - '.$event->details->title
                .($event->details->description === '' ? '' : "\n".$event->details->description),
            $events,
        );

        return implode("\n\n", $blocks)."\n";
    }
}
