<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Project\Wall;

/**
 * Where a door or window is moved to: its wall and where it starts along it, in centimetres.
 *
 * @api The floor-plan editor of E6 (#9) sends it.
 */
final readonly class FramePlacement
{
    public function __construct(
        public Wall $wall,
        public string $offset,
    ) {}
}
