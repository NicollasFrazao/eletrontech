<?php

declare(strict_types=1);

namespace App\Application\UnitConversion;

/**
 * The units of one dimension, smallest first, as the converter lists them.
 */
final readonly class UnitGroup
{
    /**
     * Gathers the units of one dimension, for the converter's lists.
     *
     * @param  string  $dimension  The dimension identifier, such as "voltage" or "apparent_power".
     * @param  list<UnitOption>  $units  The units of that dimension.
     */
    public function __construct(
        public string $dimension,
        public array $units,
    ) {}
}
