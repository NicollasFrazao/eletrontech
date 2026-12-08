<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Account\AccountId;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Project\Footprint;
use App\Domain\Project\FrameDoesNotFit;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\PointOutsideRoom;
use App\Domain\Project\ProjectField;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\Room;
use App\Domain\Project\RoomNameTaken;
use App\Domain\Project\RoomNotFound;
use App\Domain\Project\RoomOutsidePlan;
use App\Domain\Project\RoomsOverlap;

/**
 * Adds, moves, retypes and removes the rooms of one of the owner's projects; each change is stored at once.
 *
 * @api The floor-plan editor of E6 (#9) calls it.
 */
final readonly class EditRooms
{
    public function __construct(
        private ProjectRepository $projects,
    ) {}

    /**
     * Adds an empty room of an NBR 5410 room type to the plan.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws InvalidProjectData When the name, the room type or a measure is not valid.
     * @throws RoomNameTaken When another room has the name.
     * @throws RoomOutsidePlan When the room reaches beyond the plan.
     * @throws RoomsOverlap When the room overlaps another room.
     */
    public function add(AccountId $owner, int $project, RoomInput $input): void
    {
        $room = Room::named($input->name, $this->roomType($input->type), $this->footprint($input->footprint));
        $id = new ProjectId($project);
        $this->projects->update($id, $this->projects->get($owner, $id)->withRoom($room));
    }

    /**
     * Moves or resizes a room, its doors, windows and points along with it.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws InvalidProjectData When a measure is not valid.
     * @throws RoomNotFound
     * @throws RoomOutsidePlan When the room would reach beyond the plan.
     * @throws RoomsOverlap When the room would overlap another room.
     * @throws FrameDoesNotFit When a door or window of the room would no longer fit on its wall.
     * @throws PointOutsideRoom When a point of the room would no longer lie inside it.
     */
    public function place(AccountId $owner, RoomReference $room, FootprintInput $footprint): void
    {
        $id = new ProjectId($room->project);
        $placed = $this->projects->get($owner, $id)->withRoomPlacedOn($room->room, $this->footprint($footprint));
        $this->projects->update($id, $placed);
    }

    /**
     * Changes the NBR 5410 room type of a room, keeping everything else.
     *
     * @param  string  $type  A value of the room-type list, such as "kitchen".
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws InvalidProjectData When the room type is not one of the list.
     * @throws RoomNotFound
     */
    public function retype(AccountId $owner, RoomReference $room, string $type): void
    {
        $roomType = $this->roomType($type);
        $id = new ProjectId($room->project);
        $this->projects->update($id, $this->projects->get($owner, $id)->withRoomTyped($room->room, $roomType));
    }

    /**
     * Removes a room with its doors, windows and points.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws RoomNotFound
     */
    public function remove(AccountId $owner, RoomReference $room): void
    {
        $id = new ProjectId($room->project);
        $this->projects->update($id, $this->projects->get($owner, $id)->withoutRoom($room->room));
    }

    /**
     * The room type a value names.
     *
     * @throws InvalidProjectData When the value is not one of the list.
     */
    private function roomType(string $value): RoomType
    {
        return RoomType::tryFrom($value)
            ?? throw InvalidProjectData::of(ProjectField::RoomType, 'one of the NBR 5410 room types');
    }

    /**
     * The footprint the input describes.
     *
     * @throws InvalidProjectData When a measure is not a number, or the width or depth is not above zero.
     */
    private function footprint(FootprintInput $input): Footprint
    {
        return Footprint::of(
            Centimetres::read($input->left, ProjectField::RoomLeft),
            Centimetres::read($input->top, ProjectField::RoomTop),
            Centimetres::read($input->width, ProjectField::RoomWidth),
            Centimetres::read($input->depth, ProjectField::RoomDepth),
        );
    }
}
