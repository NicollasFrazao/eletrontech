<?php

declare(strict_types=1);

namespace App\Application\Project;

/**
 * Where a room lies in the plan, as the editor sends it: its top-left corner, measured from the plan's top-left
 * corner, and its width and depth, all in centimetres.
 *
 * @api The floor-plan editor of E6 (#9) sends it.
 */
final readonly class FootprintInput
{
    public function __construct(
        public string $left,
        public string $top,
        public string $width,
        public string $depth,
    ) {}
}
