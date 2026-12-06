<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Application\Project\EditFrames;
use App\Application\Project\ElementReference;
use App\Application\Project\RoomReference;
use App\Domain\Project\ProjectError;
use App\Http\Controllers\Account\SignedInAccount;
use App\Http\Requests\Project\FrameRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The floor-plan editor adding, moving and removing the doors and windows of a room of one of the signed-in
 * person's projects; a frame is named by its position in the room, from 0. A change the project refuses answers
 * 422 with the rule; another person's project, or a room or frame it lacks, 404.
 */
final readonly class FrameController
{
    public function __construct(
        private EditFrames $frames,
    ) {}

    /**
     * Adds a door or window on a wall of the room.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When the project refuses the frame.
     * @throws NotFoundHttpException When the project is not the person's or has no such room.
     */
    public function store(FrameRequest $request, int $project, string $room): Response
    {
        try {
            $this->frames->add(SignedInAccount::id($request), new RoomReference($project, $room), $request->toInput());
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent(Response::HTTP_CREATED);
    }

    /**
     * Moves a door or window to another place on the room's walls.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When the project refuses the new place.
     * @throws NotFoundHttpException When the project is not the person's or has no such room or frame.
     */
    public function update(FrameRequest $request, int $project, string $room, int $position): Response
    {
        try {
            $frame = new ElementReference($project, $room, $position);
            $this->frames->move(SignedInAccount::id($request), $frame, $request->placement());
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent();
    }

    /**
     * Removes a door or window from the room.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the project is not the person's or has no such room or frame.
     * @throws ValidationException Never: removing a frame breaks no rule.
     */
    public function destroy(Request $request, int $project, string $room, int $position): Response
    {
        try {
            $this->frames->remove(SignedInAccount::id($request), new ElementReference($project, $room, $position));
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent();
    }
}
