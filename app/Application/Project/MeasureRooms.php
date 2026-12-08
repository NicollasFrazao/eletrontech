<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Application\Calculation\Calculate;
use App\Domain\Calculator\CalculatorError;
use App\Domain\Calculator\Inputs;
use App\Domain\Calculator\Result;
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
 * @api The floor-plan editor of E6 (#9) shows each room's results.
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
        return array_map($this->room(...), $project->rooms);
    }

    /**
     * The results of one room.
     */
    private function room(Room $room): RoomResults
    {
        $floor = ['length' => $room->footprint->width, 'width' => $room->footprint->depth];
        $shape = $this->run('area-and-perimeter', ['shape' => 'rectangle', ...$floor]);
        $outlets = $this->run('outlet-count', ['room_type' => $room->type->value, ...$floor]);
        $lighting = $this->run('lighting-power', $floor);

        return new RoomResults($shape, $outlets, $lighting);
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
