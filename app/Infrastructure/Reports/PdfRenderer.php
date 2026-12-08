<?php

declare(strict_types=1);

namespace App\Infrastructure\Reports;

use Dompdf\Dompdf;
use Illuminate\Contracts\View\Factory;

/**
 * Turns a Blade page into a PDF with Dompdf, the one place its options are set: no remote files and no
 * PHP inside the document, so a value typed by a person can never make it fetch or run anything.
 */
final readonly class PdfRenderer
{
    public function __construct(
        private Factory $views,
    ) {}

    /**
     * Renders the view with its data and returns the PDF's bytes.
     *
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function render(string $view, array $data): string
    {
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false]);
        $pdf->loadHtml($this->views->make($view, $data)->render());
        $pdf->render();

        return $pdf->output();
    }
}
