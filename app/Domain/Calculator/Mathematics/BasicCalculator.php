<?php

declare(strict_types=1);

namespace App\Domain\Calculator\Mathematics;

use App\Domain\Calculator\Calculator;
use App\Domain\Calculator\CalculatorGroup;
use App\Domain\Calculator\InputField;
use App\Domain\Calculator\Inputs;
use App\Domain\Calculator\InvalidInput;
use App\Domain\Calculator\Result;
use App\Domain\Calculator\ResultValue;

/**
 * The basic calculator: the value of an arithmetic expression typed as text, such as "(2 + 3) × 4" or
 * "{[1,5 + 2] / 7}", computed exactly by Expression (never eval).
 */
final readonly class BasicCalculator implements Calculator
{
    private const string EXPRESSION = 'expression';

    /**
     * Returns the tool's identifier.
     */
    public function id(): string
    {
        return 'basic-calculator';
    }

    /**
     * Returns the tool's group.
     */
    public function group(): CalculatorGroup
    {
        return CalculatorGroup::Mathematics;
    }

    /**
     * Lists the inputs: the expression.
     *
     * @return non-empty-list<InputField>
     */
    public function inputs(): array
    {
        return [InputField::text(self::EXPRESSION)];
    }

    /**
     * Calculates the value of the expression, exact until it is shown.
     *
     * @throws InvalidInput When the expression is missing, is not arithmetic, divides by zero or is too long.
     */
    public function calculate(Inputs $inputs): Result
    {
        try {
            $value = Expression::evaluate($inputs->text(self::EXPRESSION));
        } catch (InvalidExpression $invalidExpression) {
            throw InvalidInput::of(self::EXPRESSION, $invalidExpression->problem);
        }

        return new Result([ResultValue::number('result', $value)]);
    }
}
