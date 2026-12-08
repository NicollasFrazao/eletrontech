<?php

declare(strict_types=1);

namespace Tests\Support\Project;

use App\Application\Calculation\Calculate;
use App\Application\Project\EditFrames;
use App\Application\Project\EditPoints;
use App\Application\Project\EditRooms;
use App\Application\Project\FootprintInput;
use App\Application\Project\FrameInput;
use App\Application\Project\ManageProjects;
use App\Application\Project\MeasureRooms;
use App\Application\Project\PointPlacement;
use App\Application\Project\ProjectInput;
use App\Application\Project\RoomInput;
use App\Application\Project\RoomReference;
use App\Domain\Account\AccountId;
use App\Domain\Calculator\CalculatorCatalog;
use App\Domain\Calculator\Electrical\LightingPower;
use App\Domain\Calculator\Electrical\OutletCount;
use App\Domain\Calculator\Geometry\AreaAndPerimeter;
use App\Domain\Project\ElectricalPoint;
use App\Domain\Project\ElectricalPointKind;
use App\Domain\Project\Frame;
use App\Domain\Project\FrameKind;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\Room;
use App\Domain\Project\Wall;
use App\Domain\Quantity\Length;
use App\Domain\Quantity\UnitCatalogue;

/**
 * A small house built through the use cases, and the comparison of two projects element by element, for the
 * project tests on any repository.
 */
final class ProjectKit
{
    /**
     * Creates a house of 10 m by 8 m with three rooms (a living room, a kitchen and a bathroom), their doors and
     * windows and their points, every measure in centimetres; returns its id.
     */
    public static function house(ProjectRepository $projects, AccountId $owner): int
    {
        $id = new ManageProjects($projects)->create($owner, new ProjectInput('House', '1000', '800'))->value;
        $rooms = new EditRooms($projects);
        $rooms->add($owner, $id, new RoomInput('Living room', 'living_room', new FootprintInput('0', '0', '500', '400')));
        $rooms->add($owner, $id, new RoomInput('Kitchen', 'kitchen', new FootprintInput('500', '0', '500', '400')));
        $rooms->add($owner, $id, new RoomInput('Bathroom', 'bathroom', new FootprintInput('0', '400', '250.5', '400')));

        $frames = new EditFrames($projects);
        $frames->add($owner, new RoomReference($id, 'Living room'), new FrameInput(FrameKind::Door, Wall::Top, '200', '90'));
        $frames->add($owner, new RoomReference($id, 'Living room'), new FrameInput(FrameKind::Window, Wall::Left, '100', '150'));
        $frames->add($owner, new RoomReference($id, 'Bathroom'), new FrameInput(FrameKind::Window, Wall::Bottom, '100', '60'));

        $points = new EditPoints($projects);
        $points->add($owner, new RoomReference($id, 'Living room'), ElectricalPointKind::LightPoint, new PointPlacement('250', '200'));
        $points->add($owner, new RoomReference($id, 'Living room'), ElectricalPointKind::Switch, new PointPlacement('300', '0'));
        $points->add(
            $owner,
            new RoomReference($id, 'Kitchen'),
            ElectricalPointKind::SpecificPurposeOutlet,
            new PointPlacement('500', '400'),
        );

        return $id;
    }

    /**
     * Builds the use case that measures rooms, on the three calculators it runs.
     */
    public static function measure(): MeasureRooms
    {
        return new MeasureRooms(new Calculate(
            new CalculatorCatalog(new AreaAndPerimeter, new OutletCount, new LightingPower),
            new UnitCatalogue,
        ));
    }

    /**
     * Turns the whole project into plain values, every length as its exact number of metres, so two projects compare
     * element by element with toBe.
     *
     * @return array<string, mixed>
     */
    public static function described(Project $project): array
    {
        return [
            'name' => $project->name,
            'owner' => $project->owner->value,
            'plan' => [self::metres($project->plan->width), self::metres($project->plan->depth)],
            'rooms' => array_map(static fn (Room $room): array => [
                'name' => $room->name,
                'type' => $room->type,
                'footprint' => [
                    self::metres($room->footprint->left),
                    self::metres($room->footprint->top),
                    self::metres($room->footprint->width),
                    self::metres($room->footprint->depth),
                ],
                'frames' => array_map(static fn (Frame $frame): array => [
                    $frame->kind,
                    $frame->wall,
                    self::metres($frame->offset),
                    self::metres($frame->width),
                ], $room->frames),
                'points' => array_map(static fn (ElectricalPoint $point): array => [
                    $point->kind,
                    self::metres($point->fromLeft),
                    self::metres($point->fromTop),
                ], $room->points),
            ], $project->rooms),
        ];
    }

    /**
     * The exact number of metres, "5/2" or "3".
     */
    private static function metres(Length $length): string
    {
        return $length->toMetres()->toString();
    }
}
