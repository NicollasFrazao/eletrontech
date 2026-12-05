<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Activity;

use App\Infrastructure\Filament\Reports\PdfExport;
use Filament\Resources\Pages\ListRecords;
use Override;

/**
 * The activity log, newest first, with its filters and the PDF export of what they leave.
 */
final class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    /**
     * The PDF export.
     */
    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            PdfExport::action('exports.activity-log', 'activity-log'),
        ];
    }
}
