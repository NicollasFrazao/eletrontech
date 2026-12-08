<?php

declare(strict_types=1);

namespace App\Domain\Project;

use App\Domain\Account\AccountId;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Quantity\Length;

/**
 * An electrical project (projeto elétrico): a person's floor plan with its rooms, the doors and windows on their
 * walls and the electrical points inside them.
 *
 * The project is the aggregate: every change goes through it and returns a new project, after checking the
 * geometry rules of ADR 0012. A room lies inside the plan and does not overlap another room (sharing a wall is
 * allowed); a frame fits on a wall of its room; a point lies inside its room. A change that breaks a rule
 * throws a ProjectError and leaves the project as it was.
 *
 * @api The project use cases and the floor-plan editor of E6 (#9) are built on it.
 */
final readonly class Project
{
    /**
     * The longest name, in characters.
     */
    private const int NAME_LENGTH = 100;

    /**
     * Builds a project from parts already checked; start() and the editing methods call it.
     *
     * @param  list<Room>  $rooms  The rooms on the plan.
     */
    private function __construct(
        public string $name,
        public AccountId $owner,
        public PlanSize $plan,
        public array $rooms,
    ) {}

    /**
     * Creates a new project with an empty plan.
     *
     * @throws InvalidProjectData When the name is empty or longer than 100 characters.
     */
    public static function start(string $name, AccountId $owner, PlanSize $plan): self
    {
        return new self(self::validName($name), $owner, $plan, []);
    }

    /**
     * Returns the project under another name.
     *
     * @throws InvalidProjectData When the name is empty or longer than 100 characters.
     */
    public function renamed(string $name): self
    {
        return new self(self::validName($name), $this->owner, $this->plan, $this->rooms);
    }

    /**
     * Returns the project on a plan of another size, its rooms where they were.
     *
     * @throws RoomOutsidePlan When a room would no longer lie inside the plan.
     */
    public function resized(PlanSize $plan): self
    {
        foreach ($this->rooms as $room) {
            if (! $plan->holds($room->footprint)) {
                throw RoomOutsidePlan::named($room->name);
            }
        }

        return new self($this->name, $this->owner, $plan, $this->rooms);
    }

    /**
     * Returns the room with a name.
     *
     * @throws RoomNotFound
     */
    public function room(string $name): Room
    {
        return $this->rooms[$this->indexOf($name)];
    }

    /**
     * Returns the project with one more room, with whatever frames and points it already has.
     *
     * @throws RoomNameTaken When another room has the name.
     * @throws RoomOutsidePlan When the room reaches beyond the plan.
     * @throws RoomsOverlap When the room overlaps another room.
     */
    public function withRoom(Room $room): self
    {
        foreach ($this->rooms as $other) {
            if ($other->isNamed($room->name)) {
                throw RoomNameTaken::named($room->name);
            }
        }

        $this->assertPlaceable($room, $this->rooms);

        return $this->withRooms([...$this->rooms, $room]);
    }

    /**
     * Returns the project with a room moved or resized to another footprint, its frames and points along with it.
     *
     * @throws RoomNotFound
     * @throws RoomOutsidePlan When the room would reach beyond the plan.
     * @throws RoomsOverlap When the room would overlap another room.
     * @throws FrameDoesNotFit When a frame of the room would no longer fit on its wall.
     * @throws PointOutsideRoom When a point of the room would no longer lie inside it.
     */
    public function withRoomPlacedOn(string $name, Footprint $footprint): self
    {
        $index = $this->indexOf($name);
        $others = $this->roomsBut($index);
        $placed = $this->rooms[$index]->placedOn($footprint);
        $this->assertPlaceable($placed, $others);

        return $this->replacing($index, $placed);
    }

    /**
     * Returns the project with a room under another name.
     *
     * @throws RoomNotFound
     * @throws InvalidProjectData When the new name is empty or longer than 50 characters.
     * @throws RoomNameTaken When another room has the new name.
     */
    public function withRoomRenamed(string $name, string $newName): self
    {
        $index = $this->indexOf($name);
        $renamed = $this->rooms[$index]->renamed($newName);

        foreach ($this->roomsBut($index) as $other) {
            if ($other->isNamed($renamed->name)) {
                throw RoomNameTaken::named($renamed->name);
            }
        }

        return $this->replacing($index, $renamed);
    }

    /**
     * Returns the project with a room of another NBR 5410 room type.
     *
     * @throws RoomNotFound
     */
    public function withRoomTyped(string $room, RoomType $type): self
    {
        $index = $this->indexOf($room);

        return $this->replacing($index, $this->rooms[$index]->ofType($type));
    }

    /**
     * Returns the project without a room, its frames and points removed with it.
     *
     * @throws RoomNotFound
     */
    public function withoutRoom(string $name): self
    {
        return $this->withRooms($this->roomsBut($this->indexOf($name)));
    }

    /**
     * Returns the project with a door or window on a wall of one of its rooms.
     *
     * @throws RoomNotFound
     * @throws FrameDoesNotFit When the frame starts before its wall or ends beyond it.
     */
    public function withFrame(string $room, Frame $frame): self
    {
        $index = $this->indexOf($room);

        return $this->replacing($index, $this->rooms[$index]->withFrame($frame));
    }

    /**
     * Returns the project with an electrical point inside one of its rooms.
     *
     * @throws RoomNotFound
     * @throws PointOutsideRoom When the point lies outside the room.
     */
    public function withPoint(string $room, ElectricalPoint $point): self
    {
        $index = $this->indexOf($room);

        return $this->replacing($index, $this->rooms[$index]->withPoint($point));
    }

    /**
     * Returns the project with a door or window of a room moved to another place on the room's walls.
     *
     * @throws RoomNotFound
     * @throws FrameNotFound When the room has no frame at the position.
     * @throws FrameDoesNotFit When the frame would start before its new wall or end beyond it.
     */
    public function withFrameMoved(string $room, int $position, Wall $wall, Length $offset): self
    {
        $index = $this->indexOf($room);

        return $this->replacing($index, $this->rooms[$index]->withFrameMoved($position, $wall, $offset));
    }

    /**
     * Returns the project without a door or window of a room.
     *
     * @throws RoomNotFound
     * @throws FrameNotFound When the room has no frame at the position.
     */
    public function withoutFrame(string $room, int $position): self
    {
        $index = $this->indexOf($room);

        return $this->replacing($index, $this->rooms[$index]->withoutFrame($position));
    }

    /**
     * Returns the project with an electrical point of a room moved to another place inside it.
     *
     * @throws RoomNotFound
     * @throws PointNotFound When the room has no point at the position.
     * @throws PointOutsideRoom When the point would lie outside the room.
     */
    public function withPointMoved(string $room, int $position, Length $fromLeft, Length $fromTop): self
    {
        $index = $this->indexOf($room);

        return $this->replacing($index, $this->rooms[$index]->withPointMoved($position, $fromLeft, $fromTop));
    }

    /**
     * Returns the project without an electrical point of a room.
     *
     * @throws RoomNotFound
     * @throws PointNotFound When the room has no point at the position.
     */
    public function withoutPoint(string $room, int $position): self
    {
        $index = $this->indexOf($room);

        return $this->replacing($index, $this->rooms[$index]->withoutPoint($position));
    }

    /**
     * The name without outer spaces, refused when empty or too long.
     *
     * @throws InvalidProjectData
     */
    private static function validName(string $name): string
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > self::NAME_LENGTH) {
            throw InvalidProjectData::of(ProjectField::Name, 'from 1 to 100 characters');
        }

        return $name;
    }

    /**
     * Refuses a room that reaches beyond the plan or overlaps one of the other rooms.
     *
     * @param  list<Room>  $others
     *
     * @throws RoomOutsidePlan
     * @throws RoomsOverlap
     */
    private function assertPlaceable(Room $room, array $others): void
    {
        if (! $this->plan->holds($room->footprint)) {
            throw RoomOutsidePlan::named($room->name);
        }

        foreach ($others as $other) {
            if ($room->footprint->overlaps($other->footprint)) {
                throw RoomsOverlap::between($room->name, $other->name);
            }
        }
    }

    /**
     * The position of the room with a name in the list.
     *
     * @throws RoomNotFound
     */
    private function indexOf(string $name): int
    {
        foreach ($this->rooms as $index => $room) {
            if ($room->isNamed($name)) {
                return $index;
            }
        }

        throw RoomNotFound::named($name);
    }

    /**
     * Every room except the one at a position.
     *
     * @return list<Room>
     */
    private function roomsBut(int $index): array
    {
        $others = $this->rooms;
        unset($others[$index]);

        return array_values($others);
    }

    /**
     * The project with the room at a position replaced.
     */
    private function replacing(int $index, Room $room): self
    {
        $rooms = $this->rooms;
        $rooms[$index] = $room;

        return $this->withRooms(array_values($rooms));
    }

    /**
     * The project with another list of rooms.
     *
     * @param  list<Room>  $rooms
     */
    private function withRooms(array $rooms): self
    {
        return new self($this->name, $this->owner, $this->plan, $rooms);
    }
}
