<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * A room (cômodo) of the floor plan: a named rectangle with the doors and windows on its walls and the
 * electrical points inside it.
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
     * @param  list<Frame>  $frames
     * @param  list<ElectricalPoint>  $points
     */
    private function __construct(
        public string $name,
        public Footprint $footprint,
        public array $frames,
        public array $points,
    ) {}

    /**
     * An empty room with a name and its footprint.
     *
     * @throws InvalidProjectData When the name is empty or longer than 50 characters.
     */
    public static function named(string $name, Footprint $footprint): self
    {
        return new self(self::validName($name), $footprint, [], []);
    }

    /**
     * Whether the room answers to the name; names are compared without case or outer spaces.
     */
    public function isNamed(string $name): bool
    {
        return mb_strtolower($this->name) === mb_strtolower(trim($name));
    }

    /**
     * The room under another name, with its frames and points.
     *
     * @throws InvalidProjectData When the name is empty or longer than 50 characters.
     */
    public function renamed(string $name): self
    {
        return new self(self::validName($name), $this->footprint, $this->frames, $this->points);
    }

    /**
     * The room on another footprint, taking its frames and points along.
     *
     * @throws FrameDoesNotFit When a frame no longer fits on its wall.
     * @throws PointOutsideRoom When a point no longer lies inside the room.
     */
    public function placedOn(Footprint $footprint): self
    {
        $moved = new self($this->name, $footprint, [], []);

        foreach ($this->frames as $frame) {
            $moved = $moved->withFrame($frame);
        }

        foreach ($this->points as $point) {
            $moved = $moved->withPoint($point);
        }

        return $moved;
    }

    /**
     * The room with one more door or window.
     *
     * @throws FrameDoesNotFit When the frame starts before its wall or ends beyond it.
     */
    public function withFrame(Frame $frame): self
    {
        if (! $frame->fitsIn($this->footprint)) {
            throw FrameDoesNotFit::on($this->name, $frame->wall);
        }

        return new self($this->name, $this->footprint, [...$this->frames, $frame], $this->points);
    }

    /**
     * The room with one more electrical point.
     *
     * @throws PointOutsideRoom When the point lies outside the room.
     */
    public function withPoint(ElectricalPoint $point): self
    {
        if (! $point->liesIn($this->footprint)) {
            throw PointOutsideRoom::in($this->name);
        }

        return new self($this->name, $this->footprint, $this->frames, [...$this->points, $point]);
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
            throw InvalidProjectData::of(ProjectField::RoomName, 'from 1 to 50 characters');
        }

        return $name;
    }
}
