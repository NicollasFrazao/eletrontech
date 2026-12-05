<?php

declare(strict_types=1);

namespace App\Application\Project;

use App\Domain\Project\FrameKind;
use App\Domain\Project\Wall;

/**
 * A new door or window as the editor sends it: its kind, its wall, where it starts along the wall and its width,
 * in centimetres.
 *
 * @api The floor-plan editor of E6 (#9) sends it.
 */
final readonly class FrameInput
{
    public function __construct(
        public FrameKind $kind,
        public Wall $wall,
        public string $offset,
        public string $width,
    ) {}
}
