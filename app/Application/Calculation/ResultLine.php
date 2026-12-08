<?php

declare(strict_types=1);

namespace App\Application\Calculation;

use App\Application\UnitConversion\UnitOption;
use App\Domain\Calculator\ResultValue;
use App\Domain\Quantity\Precision;
use App\Domain\Quantity\Unit;

/**
 * One value of a calculation's result, ready to show.
 */
final readonly class ResultLine
{
    /**
     * The same rounding as the unit converter: enough for any reading, few enough to stay readable.
     */
    private const int SIGNIFICANT_DIGITS = 12;

    /**
     * Holds one answer or step of a calculation, ready to display.
     *
     * @param  string  $value  A number with a decimal point, rounded for display, or a text such as "yellow".
     * @param  UnitOption|null  $unit  The unit of a quantity; null for a pure number or a text.
     * @param  bool  $isExact  False when the rounding for display changed the value.
     */
    public function __construct(
        public string $name,
        public string $value,
        public ?UnitOption $unit,
        public bool $isExact,
    ) {}

    /**
     * Creates the line of one value of a calculator's result, a number rounded to 12 significant digits for
     * display; every page that shows a calculation rounds through here, so they all show the same digits.
     */
    public static function of(ResultValue $value): self
    {
        if (is_string($value->value)) {
            return new self($value->name, $value->value, null, true);
        }

        $shown = Precision::significantDigits(self::SIGNIFICANT_DIGITS)->apply($value->value);

        return new self(
            $value->name,
            $shown->toString(),
            $value->unit instanceof Unit ? UnitOption::of($value->unit) : null,
            $shown->isEqualTo($value->value),
        );
    }
}
