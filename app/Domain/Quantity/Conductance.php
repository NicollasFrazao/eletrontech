<?php

declare(strict_types=1);

namespace App\Domain\Quantity;

use Brick\Math\BigNumber;
use Brick\Math\BigRational;

/**
 * An electrical conductance, stored in siemens.
 */
final readonly class Conductance extends Quantity
{
    /**
     * Returns the dimension every value of this quantity has.
     */
    public static function dimension(): Dimension
    {
        return Dimension::Conductance;
    }

    /**
     * Creates the conductance from a value in siemens.
     */
    public static function fromSiemens(BigNumber|int|string $siemens): self
    {
        return new self(BigRational::of($siemens));
    }

    /**
     * Returns the exact value in siemens.
     */
    public function toSiemens(): BigRational
    {
        return $this->value;
    }

    /**
     * Returns the resistance of this conductance (R = 1 / G).
     *
     * @throws DivisionByZero
     */
    public function reciprocal(): Resistance
    {
        return Resistance::fromOhms(self::quotient(BigRational::one(), $this->value));
    }

    /**
     * Returns the current this conductance lets through at a voltage (I = G × V).
     */
    public function timesVoltage(Voltage $voltage): Current
    {
        return Current::fromAmperes($this->value->multipliedBy($voltage->toVolts()));
    }
}
