<?php

declare(strict_types=1);

namespace App\Domain\Quantity;

use Brick\Math\BigNumber;
use Brick\Math\BigRational;

/**
 * An electric charge, stored in coulombs.
 */
final readonly class Charge extends Quantity
{
    /**
     * Returns the dimension every value of this quantity has.
     */
    public static function dimension(): Dimension
    {
        return Dimension::Charge;
    }

    /**
     * Creates the charge from a value in coulombs.
     */
    public static function fromCoulombs(BigNumber|int|string $coulombs): self
    {
        return new self(BigRational::of($coulombs));
    }

    /**
     * Returns the exact value in coulombs.
     *
     * @api
     */
    public function toCoulombs(): BigRational
    {
        return $this->value;
    }

    /**
     * Returns the capacitance that holds this charge at a voltage (C = Q / V).
     *
     * @throws DivisionByZero
     */
    public function dividedByVoltage(Voltage $voltage): Capacitance
    {
        return Capacitance::fromFarads(self::quotient($this->value, $voltage->toVolts()));
    }

    /**
     * Returns the voltage across a capacitance holding this charge (V = Q / C).
     *
     * @throws DivisionByZero
     *
     * @api
     */
    public function dividedByCapacitance(Capacitance $capacitance): Voltage
    {
        return Voltage::fromVolts(self::quotient($this->value, $capacitance->toFarads()));
    }
}
