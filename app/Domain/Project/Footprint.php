<?php

declare(strict_types=1);

namespace App\Domain\Project;

use App\Domain\Quantity\Area;
use App\Domain\Quantity\Length;

/**
 * The rectangle a room covers in the floor plan: its top-left corner, measured from the plan's top-left corner,
 * and its width (along x) and depth (along y), both greater than zero.
 *
 * Whether the corner lies inside the plan is the project's rule, since only the project knows the plan's size.
 *
 * @api The floor-plan editor of E6 (#9) places each room.
 */
final readonly class Footprint
{
    private function __construct(
        public Length $left,
        public Length $top,
        public Length $width,
        public Length $depth,
    ) {}

    /**
     * Creates the rectangle with its top-left corner at (left, top) and the given width and depth.
     *
     * @throws InvalidProjectData When the width or the depth is not greater than zero.
     */
    public static function of(Length $left, Length $top, Length $width, Length $depth): self
    {
        if (! $width->isGreaterThan(Length::zero())) {
            throw InvalidProjectData::of(ProjectField::RoomWidth, 'greater than zero');
        }

        if (! $depth->isGreaterThan(Length::zero())) {
            throw InvalidProjectData::of(ProjectField::RoomDepth, 'greater than zero');
        }

        return new self($left, $top, $width, $depth);
    }

    /**
     * Returns the floor area (width × depth).
     *
     * @api The project's summary and the outlet count of E6 (#9) read it.
     */
    public function area(): Area
    {
        return $this->width->timesLength($this->depth);
    }

    /**
     * Tells whether both rectangles cover a common part of the plan; two rectangles that only share a wall or
     * a corner do not overlap.
     */
    public function overlaps(self $other): bool
    {
        return $this->left->isLessThan($other->right())
            && $other->left->isLessThan($this->right())
            && $this->top->isLessThan($other->bottom())
            && $other->top->isLessThan($this->bottom());
    }

    /**
     * Returns the length of one of the four walls.
     */
    public function wallLength(Wall $wall): Length
    {
        return match ($wall) {
            Wall::Top, Wall::Bottom => $this->width,
            Wall::Left, Wall::Right => $this->depth,
        };
    }

    /**
     * Tells whether a place measured from the top-left corner lies inside the rectangle; on a wall is inside.
     */
    public function contains(Length $fromLeft, Length $fromTop): bool
    {
        return ! $fromLeft->isNegative()
            && ! $fromTop->isNegative()
            && ! $fromLeft->isGreaterThan($this->width)
            && ! $fromTop->isGreaterThan($this->depth);
    }

    /**
     * Returns the x of the right wall, from the plan's left edge.
     */
    public function right(): Length
    {
        return $this->left->plus($this->width);
    }

    /**
     * Returns the y of the bottom wall, from the plan's top edge.
     */
    public function bottom(): Length
    {
        return $this->top->plus($this->depth);
    }
}
