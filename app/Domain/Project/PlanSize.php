<?php

declare(strict_types=1);

namespace App\Domain\Project;

use App\Domain\Quantity\Length;

/**
 * The dimensions of the floor plan: its width (along x) and depth (along y), both greater than zero.
 *
 * @api The floor-plan editor of E6 (#9) reads the plan's size from the person.
 */
final readonly class PlanSize
{
    private function __construct(
        public Length $width,
        public Length $depth,
    ) {}

    /**
     * Creates the plan of a width and a depth.
     *
     * @throws InvalidProjectData When the width or the depth is not greater than zero.
     */
    public static function of(Length $width, Length $depth): self
    {
        if (! $width->isGreaterThan(Length::zero())) {
            throw InvalidProjectData::of(ProjectField::PlanWidth, 'greater than zero');
        }

        if (! $depth->isGreaterThan(Length::zero())) {
            throw InvalidProjectData::of(ProjectField::PlanDepth, 'greater than zero');
        }

        return new self($width, $depth);
    }

    /**
     * Tells whether a rectangle lies wholly inside the plan; touching its edges is inside.
     */
    public function holds(Footprint $footprint): bool
    {
        return ! $footprint->left->isNegative()
            && ! $footprint->top->isNegative()
            && ! $footprint->right()->isGreaterThan($this->width)
            && ! $footprint->bottom()->isGreaterThan($this->depth);
    }
}
