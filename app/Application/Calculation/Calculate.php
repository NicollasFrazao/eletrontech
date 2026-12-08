<?php

declare(strict_types=1);

namespace App\Application\Calculation;

use App\Domain\Calculator\CalculatorCatalog;
use App\Domain\Calculator\InputField;
use App\Domain\Calculator\InputKind;
use App\Domain\Calculator\InputProblem;
use App\Domain\Calculator\Inputs;
use App\Domain\Calculator\InvalidInput;
use App\Domain\Calculator\Result;
use App\Domain\Calculator\UnknownCalculator;
use App\Domain\Quantity\InvalidNumber;
use App\Domain\Quantity\NumberParser;
use App\Domain\Quantity\Quantities;
use App\Domain\Quantity\Quantity;
use App\Domain\Quantity\QuantityError;
use App\Domain\Quantity\Unit;
use App\Domain\Quantity\UnitCatalogue;
use App\Domain\Quantity\UnknownUnit;
use Brick\Math\BigRational;

/**
 * Runs any calculator: reads the typed values into quantities, numbers and options by the calculator's schema,
 * calculates, and rounds the result for display; or runs one on values already read.
 */
final readonly class Calculate
{
    public function __construct(
        private CalculatorCatalog $calculators,
        private UnitCatalogue $units,
    ) {}

    /**
     * Calculates and returns the result ready to show.
     *
     * @throws UnknownCalculator
     * @throws InvalidInput When a value cannot be read or the calculator refuses it.
     * @throws QuantityError When the values lead to an impossible operation, such as a division by zero.
     */
    public function handle(CalculationInput $input): CalculationResult
    {
        $calculator = $this->calculators->find($input->calculator);
        $values = [];

        foreach ($calculator->inputs() as $field) {
            $typed = trim($input->values[$field->name] ?? '');

            if ($typed !== '') {
                $values[$field->name] = $this->read($field, $typed, $input->units[$field->name] ?? null);
            }
        }

        $result = $this->result($calculator->id(), new Inputs($values));

        return new CalculationResult(
            $calculator->id(),
            array_map(ResultLine::of(...), $result->values),
            array_map(ResultLine::of(...), $result->intermediates),
        );
    }

    /**
     * Runs a calculator on values already read, such as the exact lengths of a project's room, and returns its
     * exact result; ResultLine::of() rounds each value for display as handle() does.
     *
     * @param  string  $calculator  The calculator's identifier, such as "outlet-count".
     *
     * @throws UnknownCalculator
     * @throws InvalidInput When the calculator refuses a value, or one it needs is missing.
     * @throws QuantityError When the values lead to an impossible operation, such as a division by zero.
     */
    public function result(string $calculator, Inputs $inputs): Result
    {
        return $this->calculators->find($calculator)->calculate($inputs);
    }

    /**
     * The value of one input, read as its kind says.
     *
     * @throws InvalidInput
     */
    private function read(InputField $field, string $typed, ?string $unitId): Quantity|BigRational|string
    {
        if ($field->kind() === InputKind::Choice || $field->kind() === InputKind::Text) {
            return $typed;
        }

        try {
            $number = NumberParser::parse($typed);
        } catch (InvalidNumber) {
            throw InvalidInput::of($field->name, InputProblem::NotANumber);
        }

        if ($field->kind() === InputKind::Number || ! $field->defaultUnit instanceof Unit) {
            return $number;
        }

        return Quantities::of($number, $this->unit($field, $field->defaultUnit, $unitId));
    }

    /**
     * The unit a quantity was typed in: the one named, of the input's dimension, or the input's default.
     *
     * @throws InvalidInput
     */
    private function unit(InputField $field, Unit $default, ?string $unitId): Unit
    {
        if ($unitId === null || $unitId === '') {
            return $default;
        }

        try {
            $unit = $this->units->find($unitId);
        } catch (UnknownUnit) {
            throw InvalidInput::of($field->name, InputProblem::UnknownUnit);
        }

        if ($unit->dimension() !== $default->dimension()) {
            throw InvalidInput::of($field->name, InputProblem::WrongUnit);
        }

        return $unit;
    }
}
