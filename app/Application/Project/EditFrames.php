<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Account\AccountId;
use App\Domain\Project\Frame;
use App\Domain\Project\FrameDoesNotFit;
use App\Domain\Project\FrameNotFound;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\ProjectField;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\RoomNotFound;

/**
 * Adds, moves and removes the doors and windows of a room of one of the owner's projects; each change is stored
 * at once.
 *
 * @api The floor-plan editor of E6 (#9) calls it.
 */
final readonly class EditFrames
{
    public function __construct(
        private ProjectRepository $projects,
    ) {}

    /**
     * Adds a door or window on a wall of the room.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws InvalidProjectData When a measure is not valid.
     * @throws RoomNotFound
     * @throws FrameDoesNotFit When the frame starts before its wall or ends beyond it.
     */
    public function add(AccountId $owner, RoomReference $room, FrameInput $input): void
    {
        $frame = Frame::of(
            $input->kind,
            $input->wall,
            Centimetres::read($input->offset, ProjectField::FrameOffset),
            Centimetres::read($input->width, ProjectField::FrameWidth),
        );
        $id = new ProjectId($room->project);
        $this->projects->update($id, $this->projects->get($owner, $id)->withFrame($room->room, $frame));
    }

    /**
     * Moves a door or window to another place on the room's walls, keeping its kind and width.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws InvalidProjectData When the offset is not a number.
     * @throws RoomNotFound
     * @throws FrameNotFound When the room has no frame at the position.
     * @throws FrameDoesNotFit When the frame would start before its wall or end beyond it.
     */
    public function move(AccountId $owner, ElementReference $frame, FramePlacement $placement): void
    {
        $offset = Centimetres::read($placement->offset, ProjectField::FrameOffset);
        $id = new ProjectId($frame->project);
        $moved = $this->projects->get($owner, $id)->withFrameMoved($frame->room, $frame->position, $placement->wall, $offset);
        $this->projects->update($id, $moved);
    }

    /**
     * Removes a door or window from the room.
     *
     * @throws ProjectNotFound When the project is not the owner's.
     * @throws RoomNotFound
     * @throws FrameNotFound When the room has no frame at the position.
     */
    public function remove(AccountId $owner, ElementReference $frame): void
    {
        $id = new ProjectId($frame->project);
        $this->projects->update($id, $this->projects->get($owner, $id)->withoutFrame($frame->room, $frame->position));
    }
}
