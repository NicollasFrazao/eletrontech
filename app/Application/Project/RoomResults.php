<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Application\Calculation\ResultLine;
use App\Domain\Calculator\Result;
use LogicException;

/**
 * What the calculators find for one room of a project, or for all its rooms added up, rounded for display as the
 * calculator pages round it.
 */
final readonly class RoomResults
{
    /**
     * The floor area, in square metres.
     */
    public ResultLine $area;

    /**
     * The length of the walls around the floor, in metres.
     */
    public ResultLine $perimeter;

    /**
     * The minimum number of general-purpose outlets NBR 5410 sets for the room.
     */
    public ResultLine $outlets;

    /**
     * The load of those outlets, in volt-amperes.
     */
    public ResultLine $outletLoad;

    /**
     * The minimum lighting load NBR 5410 sets for the room, in volt-amperes.
     */
    public ResultLine $lightingLoad;

    /**
     * Picks the room's results out of what each calculator answered.
     *
     * @param  Result  $shape  The answer of area-and-perimeter.
     * @param  Result  $outlets  The answer of outlet-count.
     * @param  Result  $lighting  The answer of lighting-power.
     */
    public function __construct(Result $shape, Result $outlets, Result $lighting)
    {
        $this->area = $this->line($shape, 'area');
        $this->perimeter = $this->line($shape, 'perimeter');
        $this->outlets = $this->line($outlets, 'outlets');
        $this->outletLoad = $this->line($outlets, 'total_load');
        $this->lightingLoad = $this->line($lighting, 'lighting_load');
    }

    /**
     * The value of a result with this name, rounded for display; a calculator that lacks it is a bug.
     */
    private function line(Result $result, string $name): ResultLine
    {
        foreach ($result->values as $value) {
            if ($value->name === $name) {
                return ResultLine::of($value);
            }
        }

        throw new LogicException("The result has no value \"{$name}\".");
    }
}
