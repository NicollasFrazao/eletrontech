<?php

declare(strict_types=1);

namespace App\Domain\Quantity;

use Brick\Math\BigNumber;
use Brick\Math\BigRational;

/**
 * A span of time, stored in seconds.
 */
final readonly class Duration extends Quantity
{
    /**
     * Returns the dimension every value of this quantity has.
     */
    public static function dimension(): Dimension
    {
        return Dimension::Duration;
    }

    /**
     * Creates the duration from a value in seconds.
     */
    public static function fromSeconds(BigNumber|int|string $seconds): self
    {
        return new self(BigRational::of($seconds));
    }

    /**
     * Returns the exact value in seconds.
     */
    public function toSeconds(): BigRational
    {
        return $this->value;
    }
}
