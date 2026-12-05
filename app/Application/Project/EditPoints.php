<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Account\AccountId;
use App\Domain\Project\ElectricalPoint;
use App\Domain\Project\ElectricalPointKind;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\PointNotFound;
use App\Domain\Project\PointOutsideRoom;
use App\Domain\Project\ProjectField;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\RoomNotFound;
use App\Domain\Quantity\Length;

/**
 * Adds, moves and removes the electrical points of a room of one of the owner's projects; each change is stored
 * at once.
 *
 * @api The floor-plan editor of E6 (#9) calls it.
 */
final readonly class EditPoints
{
    public function __construct(
        private ProjectRepository $projects,
    ) {}

    /**
     * Adds an electrical point of a kind inside the room.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws InvalidProjectData When a measure is not a number.
     * @throws RoomNotFound
     * @throws PointOutsideRoom When the point lies outside the room.
     */
    public function add(AccountId $owner, RoomReference $room, ElectricalPointKind $kind, PointPlacement $placement): void
    {
        [$fromLeft, $fromTop] = $this->place($placement);
        $point = new ElectricalPoint($kind, $fromLeft, $fromTop);
        $id = new ProjectId($room->project);
        $this->projects->update($id, $this->projects->get($owner, $id)->withPoint($room->room, $point));
    }

    /**
     * Moves an electrical point to another place inside the room, keeping its kind.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws InvalidProjectData When a measure is not a number.
     * @throws RoomNotFound
     * @throws PointNotFound When the room has no point at the position.
     * @throws PointOutsideRoom When the point would lie outside the room.
     */
    public function move(AccountId $owner, ElementReference $point, PointPlacement $placement): void
    {
        [$fromLeft, $fromTop] = $this->place($placement);
        $id = new ProjectId($point->project);
        $moved = $this->projects->get($owner, $id)->withPointMoved($point->room, $point->position, $fromLeft, $fromTop);
        $this->projects->update($id, $moved);
    }

    /**
     * Removes an electrical point from the room.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws RoomNotFound
     * @throws PointNotFound When the room has no point at the position.
     */
    public function remove(AccountId $owner, ElementReference $point): void
    {
        $id = new ProjectId($point->project);
        $this->projects->update($id, $this->projects->get($owner, $id)->withoutPoint($point->room, $point->position));
    }

    /**
     * The distances from the room's left and top walls.
     *
     * @return array{Length, Length}
     *
     * @throws InvalidProjectData When a measure is not a number.
     */
    private function place(PointPlacement $placement): array
    {
        return [
            Centimetres::read($placement->fromLeft, ProjectField::PointLeft),
            Centimetres::read($placement->fromTop, ProjectField::PointTop),
        ];
    }
}
