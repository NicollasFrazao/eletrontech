<?php

declare(strict_types=1);

namespace App\Domain\Quantity;

use Brick\Math\BigNumber;
use Brick\Math\BigRational;

/**
 * An amount of energy, stored in joules.
 */
final readonly class Energy extends Quantity
{
    /**
     * Returns the dimension every value of this quantity has.
     */
    public static function dimension(): Dimension
    {
        return Dimension::Energy;
    }

    /**
     * Creates the energy from a value in joules.
     */
    public static function fromJoules(BigNumber|int|string $joules): self
    {
        return new self(BigRational::of($joules));
    }

    /**
     * Returns the exact value in joules.
     */
    public function toJoules(): BigRational
    {
        return $this->value;
    }
}
