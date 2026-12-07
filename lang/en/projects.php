<?php

declare(strict_types=1);

return [
    // The rule a change of the floor plan broke, in words the editor shows on the field it concerns.
    'errors' => [
        'name' => 'Type a project name of up to 100 characters.',
        'plan_width' => 'Type the width of the plan in centimetres, greater than zero.',
        'plan_depth' => 'Type the depth of the plan in centimetres, greater than zero.',
        'room_name' => 'Type a room name of up to 50 characters, without a slash, and not a dot or two alone.',
        'room_left' => 'Type the distance from the left of the plan in centimetres.',
        'room_top' => 'Type the distance from the top of the plan in centimetres.',
        'room_width' => 'Type the width of the room in centimetres, greater than zero.',
        'room_depth' => 'Type the depth of the room in centimetres, greater than zero.',
        'frame_offset' => 'Type where the door or window starts along its wall, in centimetres.',
        'frame_width' => 'Type the width of the door or window in centimetres, greater than zero.',
        'point_left' => 'Type the distance from the left wall of the room in centimetres.',
        'point_top' => 'Type the distance from the top wall of the room in centimetres.',
        'room_name_taken' => 'Another room of this project already has this name.',
        'room_outside_plan' => 'The room must lie inside the plan.',
        'rooms_overlap' => 'The room overlaps another room; rooms may share a wall, not floor.',
        'frame_does_not_fit' => 'The door or window must start on its wall and end before the wall does.',
        'point_outside_room' => 'The point must lie inside its room, or on one of its walls.',
    ],
];
