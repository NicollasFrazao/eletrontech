<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Application\Calculation\Calculate;
use App\Domain\Calculator\CalculatorError;
use App\Domain\Calculator\Inputs;
use App\Domain\Calculator\Result;
use App\Domain\Calculator\ResultValue;
use App\Domain\Project\Project;
use App\Domain\Project\Room;
use App\Domain\Quantity\Quantity;
use App\Domain\Quantity\QuantityError;
use LogicException;

/**
 * Measures every room of a project with the calculators a person would use by hand: the area and perimeter of its
 * floor, the NBR 5410 minimum of general-purpose outlets with their load, and the minimum lighting load.
 *
 * The room's footprint goes to the calculators as exact lengths (the width as the length, the depth as the
 * width), so no rule of a calculator is repeated here and a project shows what the calculator pages show.
 *
 * A project's totals add up the exact results of its rooms and round only the sums, so a total is not thrown off
 * by the rounding of each room.
 *
 * @api The floor-plan editor of E6 (#9) shows each room's results, and the project list each project's totals.
 */
final readonly class MeasureRooms
{
    public function __construct(
        private Calculate $calculate,
    ) {}

    /**
     * Returns the results of every room of the project, in the order of its rooms.
     *
     * @return list<RoomResults>
     */
    public function handle(Project $project): array
    {
        return array_map(fn (Room $room): RoomResults => new RoomResults(...$this->room($room)), $project->rooms);
    }

    /**
     * Returns the totals of the rooms, each one the exact sum of the rooms' results rounded for display once.
     *
     * @param  list<Room>  $rooms  The rooms of one project.
     *
     * @return RoomResults|null The totals; null for a project without rooms.
     */
    public function total(array $rooms): ?RoomResults
    {
        $total = null;

        foreach ($rooms as $room) {
            $results = $this->room($room);
            $total = $total === null ? $results : array_map($this->sum(...), $total, $results);
        }

        return $total === null ? null : new RoomResults(...$total);
    }

    /**
     * The exact answers of the three calculators for one room: area-and-perimeter, outlet-count, lighting-power.
     *
     * @return array{Result, Result, Result}
     */
    private function room(Room $room): array
    {
        $floor = ['length' => $room->footprint->width, 'width' => $room->footprint->depth];

        return [
            $this->run('area-and-perimeter', ['shape' => 'rectangle', ...$floor]),
            $this->run('outlet-count', ['room_type' => $room->type->value, ...$floor]),
            $this->run('lighting-power', $floor),
        ];
    }

    /**
     * Adds two answers of the same calculator value by value; every value the three calculators answer is a
     * measure or a load that adds up over rooms, and their steps are left out because a total has none.
     */
    private function sum(Result $first, Result $second): Result
    {
        $values = array_map(
            static fn (ResultValue $one, ResultValue $other): ResultValue => $one->plus($other),
            $first->values,
            $second->values,
        );

        return new Result($values);
    }

    /**
     * The result of one calculator; a room's footprint is always one the calculators take, so a refusal is a bug.
     *
     * @param  array<string, Quantity|string>  $values
     */
    private function run(string $calculator, array $values): Result
    {
        try {
            return $this->calculate->result($calculator, new Inputs($values));
        } catch (CalculatorError|QuantityError $error) {
            throw new LogicException("The calculator \"{$calculator}\" refused a room of a project.", 0, $error);
        }
    }
}
