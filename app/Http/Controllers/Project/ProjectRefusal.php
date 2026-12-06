<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Domain\Project\FrameDoesNotFit;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\PointOutsideRoom;
use App\Domain\Project\ProjectError;
use App\Domain\Project\RoomNameTaken;
use App\Domain\Project\RoomOutsidePlan;
use App\Domain\Project\RoomsOverlap;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Turns a change the project refused into the answer the floor-plan editor shows: a broken rule becomes a 422
 * with the rule in words on the field it concerns, and a project, room, frame or point that is not the person's,
 * or not there, becomes a 404.
 */
final class ProjectRefusal
{
    /**
     * The HTTP error for the refusal.
     */
    public static function of(ProjectError $error): ValidationException|NotFoundHttpException
    {
        $field = self::field($error);

        if ($field === null) {
            return new NotFoundHttpException($error->getMessage(), $error);
        }

        return ValidationException::withMessages([$field => __('projects.errors.'.self::rule($error))]);
    }

    /**
     * The field of the editor the refusal concerns, or null when it concerns what the address names.
     */
    private static function field(ProjectError $error): ?string
    {
        return match (true) {
            $error instanceof InvalidProjectData => $error->field->value,
            $error instanceof RoomNameTaken => 'room_name',
            $error instanceof RoomOutsidePlan, $error instanceof RoomsOverlap => 'room',
            $error instanceof FrameDoesNotFit => 'frame',
            $error instanceof PointOutsideRoom => 'point',
            default => null,
        };
    }

    /**
     * The key of the rule's words in `lang/<locale>/projects.php`, under `errors`.
     */
    private static function rule(ProjectError $error): string
    {
        return match (true) {
            $error instanceof InvalidProjectData => $error->field->value,
            $error instanceof RoomNameTaken => 'room_name_taken',
            $error instanceof RoomOutsidePlan => 'room_outside_plan',
            $error instanceof RoomsOverlap => 'rooms_overlap',
            $error instanceof FrameDoesNotFit => 'frame_does_not_fit',
            default => 'point_outside_room',
        };
    }
}
