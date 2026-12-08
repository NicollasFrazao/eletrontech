<?php

declare(strict_types=1);

namespace App\Domain\Project;

use App\Domain\Quantity\Length;

/**
 * A door or a window (esquadria) on a wall of a room: where it starts along the wall and how wide it is.
 *
 * The offset runs from the wall's left end for the top and bottom walls and from its top end for the left and
 * right walls, so a frame moves with its room.
 *
 * @api The floor-plan editor of E6 (#9) places each door and window.
 */
final readonly class Frame
{
    private function __construct(
        public FrameKind $kind,
        public Wall $wall,
        public Length $offset,
        public Length $width,
    ) {}

    /**
     * Creates a frame of a kind on a wall, starting at an offset along it.
     *
     * @throws InvalidProjectData When the width is not greater than zero.
     */
    public static function of(FrameKind $kind, Wall $wall, Length $offset, Length $width): self
    {
        if (! $width->isGreaterThan(Length::zero())) {
            throw InvalidProjectData::of(ProjectField::FrameWidth, 'greater than zero');
        }

        return new self($kind, $wall, $offset, $width);
    }

    /**
     * Returns the same door or window, of the same width, at another place: on a wall, starting at an offset along it.
     */
    public function movedTo(Wall $wall, Length $offset): self
    {
        return new self($this->kind, $wall, $offset, $this->width);
    }

    /**
     * Tells whether the frame starts on its wall and ends before the wall does, in a room of this footprint.
     */
    public function fitsIn(Footprint $footprint): bool
    {
        return ! $this->offset->isNegative()
            && ! $this->offset->plus($this->width)->isGreaterThan($footprint->wallLength($this->wall));
    }
}
