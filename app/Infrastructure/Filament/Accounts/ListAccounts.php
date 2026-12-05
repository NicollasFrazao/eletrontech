<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Accounts;

use App\Infrastructure\Filament\Reports\PdfExport;
use Filament\Resources\Pages\ListRecords;
use Override;

/**
 * The list of open accounts, with the search box, the actions of each row and the PDF export of the
 * accounts the search leaves.
 */
final class ListAccounts extends ListRecords
{
    protected static string $resource = AccountResource::class;

    /**
     * The PDF export.
     */
    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            PdfExport::action('exports.accounts', 'accounts'),
        ];
    }
}
