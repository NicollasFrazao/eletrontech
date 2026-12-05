<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * One of the four walls of a rectangular room, as the plan is drawn: x grows to the right, y downwards.
 *
 * @api The floor-plan editor (E6, #9) chooses the wall of each door and window.
 */
enum Wall: string
{
    case Top = 'top';
    case Right = 'right';
    case Bottom = 'bottom';
    case Left = 'left';
}
