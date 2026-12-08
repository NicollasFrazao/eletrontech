<?php

declare(strict_types=1);

use Illuminate\Process\Factory;

/**
 * Runs the local PHP_CodeSniffer standard on a fixture and returns "line:code" for each error.
 *
 * @return list<string>
 */
function sniffErrors(string $fixture): array
{
    // Laravel's process factory rather than Symfony's Process: since symfony/process 8.2 its class
    // doc comment declares a @psalm-type alias, which the phpdoc parser bundled in rector/rector 2.9
    // cannot read, so Rector failed to process this file (#93).
    $result = new Factory()->path(dirname(__DIR__, 2))->run([
        PHP_BINARY,
        'vendor/bin/phpcs',
        '--standard=phpcs/EletronTech',
        '--report=json',
        '--no-cache',
        "phpcs/tests/fixtures/{$fixture}",
    ]);

    /**
     * The phpcs JSON report, decoded.
     *
     * @var array{files: array<string, array{messages: list<array{line: int, source: string}>}>} $report
     */
    $report = json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR);
    $messages = array_merge(...array_column(array_values($report['files']), 'messages'));

    return array_map(
        fn (array $message): string => $message['line'].':'.$message['source'],
        $messages,
    );
}

it('reports undocumented public API, summaries without a full stop and untracked TODOs', function (): void {
    expect(sniffErrors('violations.php'))->toBe([
        '7:EletronTech.Commenting.RequirePublicDocComment.Missing',
        '11:EletronTech.Commenting.RequirePublicDocComment.MissingSummary',
        '17:EletronTech.Commenting.RequirePublicDocComment.Missing',
        '19:EletronTech.Commenting.TodoWithIssue.MissingIssue',
        '29:EletronTech.Commenting.SummarySentence.MissingFullStop',
        '35:EletronTech.Commenting.SummarySentence.MissingFullStop',
    ]);
});

it('accepts documented API, constructors, {@inheritDoc}, tag-only comments, wrapped summaries and tracked TODOs', function (): void {
    expect(sniffErrors('compliant.php'))->toBe([]);
});
