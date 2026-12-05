<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * The values of a project a person types, named as the editor's forms will name them.
 */
enum ProjectField: string
{
    case Name = 'name';
    case PlanWidth = 'plan_width';
    case PlanDepth = 'plan_depth';
    case RoomName = 'room_name';
    case RoomWidth = 'room_width';
    case RoomDepth = 'room_depth';
    case FrameWidth = 'frame_width';
}
