<?php

declare(strict_types=1);

namespace App\Application\Calculation;

/**
 * The answer of a calculator, ready to show: the values asked for and the intermediate steps.
 */
final readonly class CalculationResult
{
    /**
     * Holds a calculator's answers and the steps to them, rounded for display.
     *
     * @param  list<ResultLine>  $values  The answers.
     * @param  list<ResultLine>  $intermediates  The steps a person would write down on the way.
     */
    public function __construct(
        public string $calculator,
        public array $values,
        public array $intermediates,
    ) {}
}
