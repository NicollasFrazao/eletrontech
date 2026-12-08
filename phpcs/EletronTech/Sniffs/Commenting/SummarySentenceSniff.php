<?php

declare(strict_types=1);

namespace EletronTech\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * A doc comment's summary is one complete sentence, so it ends with a full stop.
 *
 * The summary is the text before the first blank line or tag, which may wrap over several lines.
 * Comments made only of tags (`@var list<int> $ids`) and `{@inheritDoc}` have no summary to check;
 * the capital first letter is `Generic.Commenting.DocComment.ShortNotCapital`'s job.
 */
final class SummarySentenceSniff implements Sniff
{
    private const string INHERIT_DOC = '{@inheritDoc}';

    /**
     * Lists the tokens this sniff reads: doc comment openers, one per doc comment.
     *
     * @return list<int|string>
     */
    public function register(): array
    {
        return [T_DOC_COMMENT_OPEN_TAG];
    }

    /**
     * Reports a summary whose last line does not end with a full stop.
     *
     * @param  int  $stackPtr  Position of the doc comment opener.
     */
    public function process(File $phpcsFile, $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['comment_closer'];
        $first = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $stackPtr + 1, $closer);

        if ($first === false || $tokens[$first]['code'] !== T_DOC_COMMENT_STRING) {
            return;
        }

        if (strcasecmp(trim($tokens[$first]['content']), self::INHERIT_DOC) === 0) {
            return;
        }

        $last = $this->lastSummaryLine($phpcsFile, $first, $closer);

        if (! str_ends_with(rtrim($tokens[$last]['content']), '.')) {
            $phpcsFile->addError('The summary must be a sentence that ends with a full stop.', $last, 'MissingFullStop');
        }
    }

    /**
     * Returns the position of the summary's last string: the summary runs over consecutive lines.
     */
    private function lastSummaryLine(File $phpcsFile, int $first, int $closer): int
    {
        $tokens = $phpcsFile->getTokens();
        $last = $first;
        $next = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $last + 1, $closer);

        while (
            $next !== false
            && $tokens[$next]['code'] === T_DOC_COMMENT_STRING
            && $tokens[$next]['line'] === $tokens[$last]['line'] + 1
        ) {
            $last = $next;
            $next = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $last + 1, $closer);
        }

        return $last;
    }
}
