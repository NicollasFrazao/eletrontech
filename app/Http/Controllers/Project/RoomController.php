<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Application\Project\EditRooms;
use App\Application\Project\RoomReference;
use App\Domain\Project\ProjectError;
use App\Http\Controllers\Account\SignedInAccount;
use App\Http\Requests\Project\RoomRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The floor-plan editor adding, moving and removing the rooms of one of the signed-in person's projects. A
 * change the project refuses answers 422 with the rule; another person's project, or a room it lacks, 404.
 */
final readonly class RoomController
{
    public function __construct(
        private EditRooms $rooms,
    ) {}

    /**
     * Adds an empty room to the plan.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When the project refuses the room.
     * @throws NotFoundHttpException When the project is not the person's.
     */
    public function store(RoomRequest $request, int $project): Response
    {
        try {
            $this->rooms->add(SignedInAccount::id($request), $project, $request->name(), $request->footprint());
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent(Response::HTTP_CREATED);
    }

    /**
     * Moves or resizes a room, its doors, windows and points along with it.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When the project refuses the new footprint.
     * @throws NotFoundHttpException When the project is not the person's or has no such room.
     */
    public function update(RoomRequest $request, int $project, string $room): Response
    {
        try {
            $this->rooms->place(SignedInAccount::id($request), new RoomReference($project, $room), $request->footprint());
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent();
    }

    /**
     * Removes a room with its doors, windows and points.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the project is not the person's or has no such room.
     * @throws ValidationException Never: removing a room breaks no rule.
     */
    public function destroy(Request $request, int $project, string $room): Response
    {
        try {
            $this->rooms->remove(SignedInAccount::id($request), new RoomReference($project, $room));
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent();
    }
}
