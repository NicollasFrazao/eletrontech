<?php

declare(strict_types=1);

namespace App\Domain\Quantity;

use Brick\Math\BigNumber;
use Brick\Math\BigRational;

/**
 * An electrical resistance or impedance magnitude, stored in ohms.
 */
final readonly class Resistance extends Quantity
{
    /**
     * Returns the dimension every value of this quantity has.
     */
    public static function dimension(): Dimension
    {
        return Dimension::Resistance;
    }

    /**
     * Creates the resistance from a value in ohms.
     */
    public static function fromOhms(BigNumber|int|string $ohms): self
    {
        return new self(BigRational::of($ohms));
    }

    /**
     * Returns the exact value in ohms.
     */
    public function toOhms(): BigRational
    {
        return $this->value;
    }

    /**
     * Returns the voltage across this resistance when a current flows through it (Ohm's law, V = R × I).
     */
    public function timesCurrent(Current $current): Voltage
    {
        return $current->timesResistance($this);
    }

    /**
     * Returns the conductance of this resistance (G = 1 / R).
     *
     * @throws DivisionByZero
     */
    public function reciprocal(): Conductance
    {
        return Conductance::fromSiemens(self::quotient(BigRational::one(), $this->value));
    }
}
