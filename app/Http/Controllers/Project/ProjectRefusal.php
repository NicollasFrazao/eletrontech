<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Domain\Project\FrameDoesNotFit;
use App\Domain\Project\FrameNotFound;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\PointNotFound;
use App\Domain\Project\PointOutsideRoom;
use App\Domain\Project\ProjectError;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\RoomNameTaken;
use App\Domain\Project\RoomNotFound;
use App\Domain\Project\RoomOutsidePlan;
use App\Domain\Project\RoomsOverlap;
use Illuminate\Validation\ValidationException;
use LogicException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Turns a change the project refused into the answer the floor-plan editor shows: a broken rule becomes a 422
 * with the rule in words on the field it concerns, and a project, room, frame or point that is not the person's,
 * or not there, becomes a 404.
 */
final class ProjectRefusal
{
    /**
     * Returns the HTTP error for the refusal.
     *
     * @throws LogicException When the refusal is one this class does not know, so a new rule cannot pass as a 404.
     */
    public static function of(ProjectError $error): ValidationException|NotFoundHttpException
    {
        if (self::isNotFound($error)) {
            return new NotFoundHttpException($error->getMessage(), $error);
        }

        [$field, $rule] = self::fieldAndRule($error);

        return ValidationException::withMessages([$field => __('projects.errors.'.$rule)]);
    }

    /**
     * Whether the refusal concerns what the address names: a project, room, frame or point that is not there.
     */
    private static function isNotFound(ProjectError $error): bool
    {
        return $error instanceof ProjectNotFound
            || $error instanceof RoomNotFound
            || $error instanceof FrameNotFound
            || $error instanceof PointNotFound;
    }

    /**
     * The field of the editor the broken rule concerns, and the key of the rule's words in
     * `lang/<locale>/projects.php`, under `errors`.
     *
     * @return array{string, string}
     *
     * @throws LogicException When the rule is not listed here.
     */
    private static function fieldAndRule(ProjectError $error): array
    {
        return match (true) {
            $error instanceof InvalidProjectData => [$error->field->value, $error->field->value],
            $error instanceof RoomNameTaken => ['room_name', 'room_name_taken'],
            $error instanceof RoomOutsidePlan => ['room', 'room_outside_plan'],
            $error instanceof RoomsOverlap => ['room', 'rooms_overlap'],
            $error instanceof FrameDoesNotFit => ['frame', 'frame_does_not_fit'],
            $error instanceof PointOutsideRoom => ['point', 'point_outside_room'],
            default => throw new LogicException('No answer for the project refusal '.$error::class.'.', 0, $error),
        };
    }
}
