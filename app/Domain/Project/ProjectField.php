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
    case RoomType = 'room_type';
    case RoomLeft = 'room_left';
    case RoomTop = 'room_top';
    case RoomWidth = 'room_width';
    case RoomDepth = 'room_depth';
    case FrameOffset = 'frame_offset';
    case FrameWidth = 'frame_width';
    case PointLeft = 'point_left';
    case PointTop = 'point_top';
}
