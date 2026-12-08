<?php

declare(strict_types=1);

namespace App\Application\Calculation;

/**
 * A calculator and its input schema, as a form or an API client needs them.
 */
final readonly class CalculatorDescription
{
    /**
     * Describes a calculator for its form: its group and the fields it reads.
     *
     * @param  string  $group  The group it is listed under, such as "electrical".
     * @param  list<InputDescription>  $inputs  The fields of its form.
     */
    public function __construct(
        public string $id,
        public string $group,
        public array $inputs,
    ) {}
}
