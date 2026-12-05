<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * Whether a frame (esquadria) is a door or a window.
 *
 * @api The floor-plan editor (E6, #9) chooses the kind of each frame.
 */
enum FrameKind: string
{
    case Door = 'door';
    case Window = 'window';
}
