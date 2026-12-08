<?php

declare(strict_types=1);

namespace App\Domain\Project;

use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Quantity\Length;

/**
 * A room (cômodo) of the floor plan: a named rectangle of one NBR 5410 room type, with the doors and windows on its
 * walls and the electrical points inside it.
 *
 * A room checks what concerns only itself (its name, its frames, its points); where it lies among the other
 * rooms is the project's rule.
 *
 * @api The floor-plan editor of E6 (#9) draws each room.
 */
final readonly class Room
{
    /**
     * The longest name, in characters.
     */
    private const int NAME_LENGTH = 50;

    /**
     * Names the editor's address of a room cannot carry: a path segment holds no slash, and clients drop the
     * dot segments from a path.
     */
    private const array UNADDRESSABLE_NAMES = ['.', '..'];

    /**
     * Builds a room from parts already checked; named() and the editing methods call it.
     *
     * @param  list<Frame>  $frames  The doors and windows on its walls.
     * @param  list<ElectricalPoint>  $points  The electrical points placed in it.
     *
     * @SuppressWarnings("PHPMD.ExcessiveParameterList") Private: only this class builds a room, from all its parts.
     */
    private function __construct(
        public string $name,
        public RoomType $type,
        public Footprint $footprint,
        public array $frames,
        public array $points,
    ) {}

    /**
     * Creates an empty room with a name, its NBR 5410 type and its footprint.
     *
     * @throws InvalidProjectData When the name is empty, longer than 50 characters, has a slash or is a dot or two.
     */
    public static function named(string $name, RoomType $type, Footprint $footprint): self
    {
        return new self(self::validName($name), $type, $footprint, [], []);
    }

    /**
     * Tells whether the room answers to the name; names are compared without case or outer spaces.
     */
    public function isNamed(string $name): bool
    {
        return mb_strtolower($this->name) === mb_strtolower(trim($name));
    }

    /**
     * Returns the room under another name, with its frames and points.
     *
     * @throws InvalidProjectData When the name is empty, longer than 50 characters, has a slash or is a dot or two.
     */
    public function renamed(string $name): self
    {
        return new self(self::validName($name), $this->type, $this->footprint, $this->frames, $this->points);
    }

    /**
     * Returns the room as another NBR 5410 room type, with its footprint, frames and points.
     */
    public function ofType(RoomType $type): self
    {
        return new self($this->name, $type, $this->footprint, $this->frames, $this->points);
    }

    /**
     * Returns the room on another footprint, taking its frames and points along.
     *
     * @throws FrameDoesNotFit When a frame no longer fits on its wall.
     * @throws PointOutsideRoom When a point no longer lies inside the room.
     */
    public function placedOn(Footprint $footprint): self
    {
        $moved = new self($this->name, $this->type, $footprint, [], []);

        foreach ($this->frames as $frame) {
            $moved = $moved->withFrame($frame);
        }

        foreach ($this->points as $point) {
            $moved = $moved->withPoint($point);
        }

        return $moved;
    }

    /**
     * Returns the room with one more door or window.
     *
     * @throws FrameDoesNotFit When the frame starts before its wall or ends beyond it.
     */
    public function withFrame(Frame $frame): self
    {
        if (! $frame->fitsIn($this->footprint)) {
            throw FrameDoesNotFit::on($this->name, $frame->wall);
        }

        return new self($this->name, $this->type, $this->footprint, [...$this->frames, $frame], $this->points);
    }

    /**
     * Returns the room with one more electrical point.
     *
     * @throws PointOutsideRoom When the point lies outside the room.
     */
    public function withPoint(ElectricalPoint $point): self
    {
        if (! $point->liesIn($this->footprint)) {
            throw PointOutsideRoom::in($this->name);
        }

        return new self($this->name, $this->type, $this->footprint, $this->frames, [...$this->points, $point]);
    }

    /**
     * Returns the room with the door or window at a position (from 0, in the order they were added) moved to
     * another place on its walls.
     *
     * @throws FrameNotFound When no frame is at the position.
     * @throws FrameDoesNotFit When the frame would start before its new wall or end beyond it.
     */
    public function withFrameMoved(int $position, Wall $wall, Length $offset): self
    {
        $moved = $this->frameAt($position)->movedTo($wall, $offset);

        if (! $moved->fitsIn($this->footprint)) {
            throw FrameDoesNotFit::on($this->name, $wall);
        }

        $frames = $this->frames;
        $frames[$position] = $moved;

        return new self($this->name, $this->type, $this->footprint, array_values($frames), $this->points);
    }

    /**
     * Returns the room without the door or window at a position; the frames after it move one position up.
     *
     * @throws FrameNotFound When no frame is at the position.
     */
    public function withoutFrame(int $position): self
    {
        $this->frameAt($position);
        $frames = $this->frames;
        unset($frames[$position]);

        return new self($this->name, $this->type, $this->footprint, array_values($frames), $this->points);
    }

    /**
     * Returns the room with the electrical point at a position (from 0, in the order they were added) moved to
     * another place inside it.
     *
     * @throws PointNotFound When no point is at the position.
     * @throws PointOutsideRoom When the point would lie outside the room.
     */
    public function withPointMoved(int $position, Length $fromLeft, Length $fromTop): self
    {
        $moved = $this->pointAt($position)->movedTo($fromLeft, $fromTop);

        if (! $moved->liesIn($this->footprint)) {
            throw PointOutsideRoom::in($this->name);
        }

        $points = $this->points;
        $points[$position] = $moved;

        return new self($this->name, $this->type, $this->footprint, $this->frames, array_values($points));
    }

    /**
     * Returns the room without the electrical point at a position; the points after it move one position up.
     *
     * @throws PointNotFound When no point is at the position.
     */
    public function withoutPoint(int $position): self
    {
        $this->pointAt($position);
        $points = $this->points;
        unset($points[$position]);

        return new self($this->name, $this->type, $this->footprint, $this->frames, array_values($points));
    }

    /**
     * The door or window at a position.
     *
     * @throws FrameNotFound
     */
    private function frameAt(int $position): Frame
    {
        return $this->frames[$position] ?? throw FrameNotFound::at($this->name, $position);
    }

    /**
     * The electrical point at a position.
     *
     * @throws PointNotFound
     */
    private function pointAt(int $position): ElectricalPoint
    {
        return $this->points[$position] ?? throw PointNotFound::at($this->name, $position);
    }

    /**
     * The name without outer spaces, refused when empty, too long, or one the editor could not address the room
     * by: with a slash, or a dot or two alone.
     *
     * @throws InvalidProjectData
     */
    private static function validName(string $name): string
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > self::NAME_LENGTH) {
            throw InvalidProjectData::of(ProjectField::RoomName, 'from 1 to 50 characters');
        }

        if (str_contains($name, '/') || in_array($name, self::UNADDRESSABLE_NAMES, true)) {
            throw InvalidProjectData::of(ProjectField::RoomName, 'no slash, and not a dot or two alone');
        }

        return $name;
    }
}
