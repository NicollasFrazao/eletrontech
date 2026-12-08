<?php

declare(strict_types=1);

namespace App\Domain\Calculator\Electrical;

/**
 * The number of turns of a coil: a whole number, at least one.
 */
final readonly class TurnCount
{
    /**
     * Keeps a count already checked by tryOf().
     *
     * @param  positive-int  $turns  At least one turn.
     */
    private function __construct(
        private int $turns,
    ) {}

    /**
     * Returns the count of a whole number of turns; null when it is below one.
     */
    public static function tryOf(int $turns): ?self
    {
        return $turns >= 1 ? new self($turns) : null;
    }

    /**
     * Returns the number of turns.
     *
     * @return positive-int
     */
    public function value(): int
    {
        return $this->turns;
    }
}
