<?php

declare(strict_types=1);

use App\Application\Calculation\Calculate;
use App\Application\Calculation\CalculationInput;
use App\Application\Calculation\ResultLine;
use App\Application\Project\MeasureRooms;
use App\Application\Project\RoomResults;
use App\Domain\Account\AccountId;
use App\Domain\Calculator\CalculatorCatalog;
use App\Domain\Calculator\Electrical\LightingPower;
use App\Domain\Calculator\Electrical\OutletCount;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Calculator\Geometry\AreaAndPerimeter;
use App\Domain\Project\Footprint;
use App\Domain\Project\PlanSize;
use App\Domain\Project\Project;
use App\Domain\Project\Room;
use App\Domain\Quantity\Length;
use App\Domain\Quantity\UnitCatalogue;
use Brick\Math\BigRational;

/**
 * MeasureRooms (#134): each room of a project run through the area-and-perimeter, outlet-count and lighting-power
 * calculators, with the same rounding as the calculator pages.
 */
beforeEach(function (): void {
    $this->calculate = new Calculate(
        new CalculatorCatalog(new AreaAndPerimeter, new OutletCount, new LightingPower),
        new UnitCatalogue,
    );
    $this->measure = new MeasureRooms($this->calculate);
});

/**
 * Builds a project of one room on a plan of 10 m by 10 m, the room's width and depth in metres.
 */
function projectOfOneRoom(RoomType $type, BigRational|string $width, string $depth): Project
{
    $plan = PlanSize::of(Length::fromMetres(10), Length::fromMetres(10));
    $footprint = Footprint::of(Length::zero(), Length::zero(), Length::fromMetres($width), Length::fromMetres($depth));

    return Project::start('House', new AccountId(1), $plan)->withRoom(Room::named('Room', $type, $footprint));
}

/**
 * Turns a line into what a person sees: the value, the unit's symbol and whether it is exact.
 *
 * @return array{string, string|null, bool}
 */
function seen(ResultLine $line): array
{
    return [$line->value, $line->unit?->symbol, $line->isExact];
}

/**
 * Returns what a person sees of the line named in a calculator's answer to values typed into its page.
 *
 * @param  array<string, string>  $values
 *
 * @return array{string, string|null, bool}
 */
function typed(Calculate $calculate, string $calculator, array $values, string $name): array
{
    $lines = $calculate->handle(new CalculationInput($calculator, $values))->values;

    return seen(array_values(array_filter($lines, static fn (ResultLine $line): bool => $line->name === $name))[0]);
}

it('measures a 3.5 m by 4 m kitchen as the calculator pages do for the same values', function (): void {
    [$results] = $this->measure->handle(projectOfOneRoom(RoomType::Kitchen, '3.5', '4'));
    $floor = ['length' => '3.5', 'width' => '4'];
    $rectangle = ['shape' => 'rectangle', ...$floor];
    $kitchen = ['room_type' => 'kitchen', ...$floor];

    expect($results)->toBeInstanceOf(RoomResults::class)
        ->and(seen($results->area))->toBe(typed($this->calculate, 'area-and-perimeter', $rectangle, 'area'))
        ->and(seen($results->perimeter))->toBe(typed($this->calculate, 'area-and-perimeter', $rectangle, 'perimeter'))
        ->and(seen($results->outlets))->toBe(typed($this->calculate, 'outlet-count', $kitchen, 'outlets'))
        ->and(seen($results->outletLoad))->toBe(typed($this->calculate, 'outlet-count', $kitchen, 'total_load'))
        ->and(seen($results->lightingLoad))->toBe(typed($this->calculate, 'lighting-power', $floor, 'lighting_load'))
        ->and(array_map(seen(...), [$results->area, $results->perimeter, $results->outlets, $results->outletLoad, $results->lightingLoad]))
        ->toBe([['14', 'm²', true], ['15', 'm', true], ['5', null, true], ['2000', 'VA', true], ['220', 'VA', true]]);
});

it('reads the room type of each room for its outlets', function (): void {
    [$results] = $this->measure->handle(projectOfOneRoom(RoomType::Bedroom, '3.5', '4'));
    $bedroom = ['room_type' => 'bedroom', 'length' => '3.5', 'width' => '4'];

    expect(seen($results->outlets))->toBe(typed($this->calculate, 'outlet-count', $bedroom, 'outlets'))
        ->and(seen($results->outletLoad))->toBe(typed($this->calculate, 'outlet-count', $bedroom, 'total_load'));
});

it('computes a room of fractional metres exactly', function (): void {
    [$results] = $this->measure->handle(projectOfOneRoom(RoomType::Bathroom, '2.505', '3.335'));
    $floor = ['length' => '2.505', 'width' => '3.335'];

    expect(seen($results->area))->toBe(['8.354175', 'm²', true])
        ->and(seen($results->perimeter))->toBe(['11.68', 'm', true])
        ->and(seen($results->lightingLoad))->toBe(typed($this->calculate, 'lighting-power', $floor, 'lighting_load'));
});

it('keeps a length with no decimal form exact until the result is rounded for display', function (): void {
    [$results] = $this->measure->handle(projectOfOneRoom(RoomType::Pantry, BigRational::of('1/3'), '0.5'));

    expect(seen($results->area))->toBe(['0.166666666667', 'm²', false])
        ->and(seen($results->perimeter))->toBe(['1.66666666667', 'm', false]);
});

it('measures every room, in the order of the rooms', function (): void {
    $hall = Footprint::of(Length::fromMetres(2), Length::zero(), Length::fromMetres(1), Length::fromMetres(1));
    $project = projectOfOneRoom(RoomType::Kitchen, '2', '3')->withRoom(Room::named('Hall', RoomType::LivingRoom, $hall));
    $empty = Project::start('Empty', new AccountId(1), PlanSize::of(Length::fromMetres(1), Length::fromMetres(1)));

    expect(array_map(static fn (RoomResults $results): string => $results->area->value, $this->measure->handle($project)))
        ->toBe(['6', '1'])
        ->and($this->measure->handle($empty))->toBe([]);
});

it('treats a calculator the catalogue lacks as a bug, not as a refusal of the room', function (): void {
    $measure = new MeasureRooms(new Calculate(new CalculatorCatalog(new AreaAndPerimeter), new UnitCatalogue));

    $measure->handle(projectOfOneRoom(RoomType::Kitchen, '2', '3'));
})->throws(LogicException::class, 'The calculator "outlet-count" refused a room of a project.');

describe('the totals of a project (#135)', function (): void {
    it("adds up the calculators' exact results over the rooms, and rounds only the sums", function (): void {
        // Three rooms of a third of a metre by 1 m: each room's area rounds to 0.333333333333 m², whose sum would
        // be 0.999999999999 m²; the exact sum is 1 m².
        $plan = PlanSize::of(Length::fromMetres(10), Length::fromMetres(10));
        $third = Length::fromMetres(BigRational::of('1/3'));
        $project = Project::start('Closets', new AccountId(1), $plan);

        foreach (['A', 'B', 'C'] as $index => $name) {
            $left = Length::fromMetres(BigRational::of($index)->dividedBy(3));
            $footprint = Footprint::of($left, Length::zero(), $third, Length::fromMetres(1));
            $project = $project->withRoom(Room::named($name, RoomType::Pantry, $footprint));
        }

        $rooms = $this->measure->handle($project);
        $total = $this->measure->total($project->rooms);

        expect(seen($rooms[0]->area))->toBe(['0.333333333333', 'm²', false])
            ->and(seen($total->area))->toBe(['1', 'm²', true])
            ->and(seen($total->perimeter))->toBe(['8', 'm', true]);
    });

    it("equals the sum of each room's calculator results", function (): void {
        $hall = Footprint::of(Length::fromMetres('3.5'), Length::zero(), Length::fromMetres('2.505'), Length::fromMetres('3.335'));
        $project = projectOfOneRoom(RoomType::Kitchen, '3.5', '4')->withRoom(Room::named('Hall', RoomType::Bedroom, $hall));
        $kitchen = ['length' => '3.5', 'width' => '4'];
        $bedroom = ['length' => '2.505', 'width' => '3.335'];
        $sum = function (string $calculator, string $name, array $extra) use ($kitchen, $bedroom): string {
            $first = typed($this->calculate, $calculator, [...$extra[0], ...$kitchen], $name)[0];
            $second = typed($this->calculate, $calculator, [...$extra[1], ...$bedroom], $name)[0];

            return BigRational::of($first)->plus($second)->toBigDecimal()->toString();
        };
        $rectangle = [['shape' => 'rectangle'], ['shape' => 'rectangle']];
        $types = [['room_type' => 'kitchen'], ['room_type' => 'bedroom']];

        $total = $this->measure->total($project->rooms);

        expect($total->area->value)->toBe($sum('area-and-perimeter', 'area', $rectangle))
            ->and($total->area->value)->toBe('22.354175')
            ->and($total->perimeter->value)->toBe($sum('area-and-perimeter', 'perimeter', $rectangle))
            ->and($total->outlets->value)->toBe($sum('outlet-count', 'outlets', $types))
            ->and($total->outletLoad->value)->toBe($sum('outlet-count', 'total_load', $types))
            ->and($total->lightingLoad->value)->toBe($sum('lighting-power', 'lighting_load', [[], []]))
            ->and($total->outletLoad->unit?->symbol)->toBe('VA');
    });

    it('has no totals for a project without rooms', function (): void {
        expect($this->measure->total([]))->toBeNull();
    });
});
