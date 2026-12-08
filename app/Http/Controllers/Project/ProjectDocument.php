<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Domain\Project\ElectricalPoint;
use App\Domain\Project\Frame;
use App\Domain\Project\Project;
use App\Domain\Project\Room;
use App\Domain\Quantity\Length;
use Brick\Math\Exception\RoundingNecessaryException;
use Brick\Math\RoundingMode;

/**
 * A project as the floor-plan editor reads it: every room with its NBR 5410 room type, its doors, windows and
 * points, each frame and point with the position the editor sends back to change it, and every measure in
 * centimetres as text, the unit and the form the editor sends.
 */
final class ProjectDocument
{
    private const int CENTIMETRES_PER_METRE = 100;

    /**
     * The decimal places of a measure that has no exact decimal form, such as a third of a metre; the editor
     * only ever sends decimals, so only a project made outside it can have one.
     */
    private const int DECIMAL_PLACES = 4;

    /**
     * Turns the project with its id into plain values for a JSON answer.
     *
     * @return array<string, mixed>
     */
    public static function of(int $id, Project $project): array
    {
        return [
            'id' => $id,
            'name' => $project->name,
            'plan' => [
                'width' => self::centimetres($project->plan->width),
                'depth' => self::centimetres($project->plan->depth),
            ],
            'rooms' => array_map(self::room(...), $project->rooms),
        ];
    }

    /**
     * One room with its room type, footprint, frames and points.
     *
     * @return array<string, mixed>
     */
    private static function room(Room $room): array
    {
        return [
            'name' => $room->name,
            'type' => $room->type->value,
            'left' => self::centimetres($room->footprint->left),
            'top' => self::centimetres($room->footprint->top),
            'width' => self::centimetres($room->footprint->width),
            'depth' => self::centimetres($room->footprint->depth),
            'frames' => array_map(
                static fn (Frame $frame, int $position): array => [
                    'position' => $position,
                    'kind' => $frame->kind->value,
                    'wall' => $frame->wall->value,
                    'offset' => self::centimetres($frame->offset),
                    'width' => self::centimetres($frame->width),
                ],
                $room->frames,
                array_keys($room->frames),
            ),
            'points' => array_map(
                static fn (ElectricalPoint $point, int $position): array => [
                    'position' => $position,
                    'kind' => $point->kind->value,
                    'from_left' => self::centimetres($point->fromLeft),
                    'from_top' => self::centimetres($point->fromTop),
                ],
                $room->points,
                array_keys($room->points),
            ),
        ];
    }

    /**
     * The length in centimetres, exact when it has a decimal form ("250.5"), rounded otherwise ("33.3333").
     */
    private static function centimetres(Length $length): string
    {
        $centimetres = $length->toMetres()->multipliedBy(self::CENTIMETRES_PER_METRE);

        try {
            return (string) $centimetres->toBigDecimal();
        } catch (RoundingNecessaryException) {
            return (string) $centimetres->toScale(self::DECIMAL_PLACES, RoundingMode::HalfUp)->strippedOfTrailingZeros();
        }
    }
}
