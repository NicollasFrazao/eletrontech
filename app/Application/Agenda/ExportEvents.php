<?php

declare(strict_types=1);

namespace App\Application\Agenda;

use App\Application\Files\Download;
use App\Domain\Account\AccountId;
use App\Domain\Account\Clock;
use App\Domain\Agenda\EventDocument;
use App\Domain\Agenda\EventRepository;
use App\Domain\Agenda\ExportFormat;
use App\Domain\Files\FileType;

/**
 * Writes every event of the owner to a PDF or text document to download. It stores nothing, so that the
 * export is a safe `GET` of the events (ADR 0015); 2015 kept a copy in the folder "Events".
 */
final readonly class ExportEvents
{
    public function __construct(
        private EventRepository $events,
        private EventDocument $document,
        private Clock $clock,
    ) {}

    /**
     * Returns the document, named `events-<date>-<time>` with the format's extension.
     */
    public function handle(AccountId $owner, ExportFormat $format): Download
    {
        $content = $this->document->render($this->events->all($owner), $format);
        $type = $format === ExportFormat::Pdf ? FileType::Pdf : FileType::Text;
        $name = 'events-'.$this->clock->now()->format('Y-m-d-His').'.'.$type->value;

        return new Download($name, $type->mediaType(), $content);
    }
}
