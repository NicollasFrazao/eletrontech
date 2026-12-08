<?php

declare(strict_types=1);

use App\Domain\Calculator\FixedUnit;
use App\Domain\Calculator\ResultValue;
use App\Domain\Quantity\Area;
use App\Domain\Quantity\BaseUnit;
use App\Domain\Quantity\Length;
use Brick\Math\BigRational;

/*
 * ResultValue::plus (#135): the totals of a project add its rooms' results exactly, value by value.
 */
it('adds two values of the same name and unit exactly', function (): void {
    $metre = FixedUnit::of(BaseUnit::Metre);
    $third = ResultValue::quantity('perimeter', Length::fromMetres(BigRational::of('1/3')), $metre);
    $sum = $third->plus($third)->plus($third);

    expect($sum->value)->toEqual(BigRational::of(1))
        ->and($sum->name)->toBe('perimeter')
        ->and($sum->unit?->isEqualTo($metre))->toBeTrue()
        ->and(ResultValue::number('outlets', 4)->plus(ResultValue::number('outlets', 5))->value)->toEqual(BigRational::of(9));
});

it('refuses to add a text, another name or another unit', function (ResultValue $one, ResultValue $other): void {
    expect(fn (): ResultValue => $one->plus($other))->toThrow(LogicException::class);
})->with([
    'a text' => fn (): array => [ResultValue::text('band', 'red'), ResultValue::text('band', 'red')],
    'a number and a text' => fn (): array => [ResultValue::number('outlets', 1), ResultValue::text('outlets', 'red')],
    'another name' => fn (): array => [ResultValue::number('outlets', 1), ResultValue::number('steps', 1)],
    'another unit' => fn (): array => [
        ResultValue::quantity('size', Length::fromMetres(1), FixedUnit::of(BaseUnit::Metre)),
        ResultValue::quantity('size', Area::of(1, FixedUnit::of(BaseUnit::SquareMetre)), FixedUnit::of(BaseUnit::SquareMetre)),
    ],
    'a unit and a pure number' => fn (): array => [
        ResultValue::quantity('size', Length::fromMetres(1), FixedUnit::of(BaseUnit::Metre)),
        ResultValue::number('size', 1),
    ],
]);
