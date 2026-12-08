<?php

declare(strict_types=1);

namespace App\Domain\Project;

/**
 * A door or window would start before its wall or end beyond it.
 */
final class FrameDoesNotFit extends ProjectError
{
    /**
     * Creates the error for the room and the wall the frame was placed on.
     */
    public static function on(string $room, Wall $wall): self
    {
        return new self("The frame does not fit on the {$wall->value} wall of the room \"{$room}\".");
    }
}
