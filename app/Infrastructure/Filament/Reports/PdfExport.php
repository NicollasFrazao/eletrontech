<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Reports;

use App\Infrastructure\Reports\PdfRenderer;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Date;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The "Export PDF" action of a list page in the admin panel (the reports of 2015's `et-admin/`): it
 * downloads the rows the table shows, with its current filters, search and order, as a PDF.
 */
final class PdfExport
{
    /**
     * The most rows one PDF lists: Dompdf builds the whole document in memory, so a larger report is
     * narrowed with the filters first. The PDF says when rows were left out.
     */
    public const int ROW_LIMIT = 2000;

    /**
     * Builds the action for one report: `$view` is its Blade page in `exports/`, `$fileName` the start of the
     * downloaded file's name, which ends with the date and time of the export.
     *
     * @param  view-string  $view
     */
    public static function action(string $view, string $fileName): Action
    {
        return Action::make('exportPdf')
            ->label(__('admin.reports.export_pdf'))
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->action(static fn (HasTable $livewire): StreamedResponse => self::download($livewire, $view, $fileName));
    }

    /**
     * Renders the table's rows and answers with the file.
     *
     * @param  view-string  $view
     */
    private static function download(HasTable $table, string $view, string $fileName): StreamedResponse
    {
        $query = $table->getFilteredSortedTableQuery()
            ?? throw new LogicException('A list page always has a table query.');
        $exportedAt = Date::now();
        $total = $query->count();

        $pdf = App::make(PdfRenderer::class)->render($view, [
            'rows' => $query->limit(self::ROW_LIMIT)->get(),
            'total' => $total,
            'limit' => self::ROW_LIMIT,
            'exportedAt' => $exportedAt,
        ]);

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf;
            },
            $fileName.'-'.$exportedAt->format('Y-m-d-His').'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
