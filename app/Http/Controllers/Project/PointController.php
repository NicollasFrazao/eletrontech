<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Application\Project\EditPoints;
use App\Application\Project\ElementReference;
use App\Application\Project\RoomReference;
use App\Domain\Project\ProjectError;
use App\Http\Controllers\Account\SignedInAccount;
use App\Http\Requests\Project\PointRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The floor-plan editor adding, moving and removing the electrical points of a room of one of the signed-in
 * person's projects; a point is named by its position in the room, from 0. A change the project refuses answers
 * 422 with the rule; another person's project, or a room or point it lacks, 404.
 */
final readonly class PointController
{
    public function __construct(
        private EditPoints $points,
    ) {}

    /**
     * Adds an electrical point of a kind inside the room.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When the project refuses the point.
     * @throws NotFoundHttpException When the project is not the person's or has no such room.
     */
    public function store(PointRequest $request, int $project, string $room): Response
    {
        try {
            $owner = SignedInAccount::id($request);
            $this->points->add($owner, new RoomReference($project, $room), $request->kind(), $request->placement());
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent(Response::HTTP_CREATED);
    }

    /**
     * Moves an electrical point to another place inside the room.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When the project refuses the new place.
     * @throws NotFoundHttpException When the project is not the person's or has no such room or point.
     */
    public function update(PointRequest $request, int $project, string $room, int $position): Response
    {
        try {
            $point = new ElementReference($project, $room, $position);
            $this->points->move(SignedInAccount::id($request), $point, $request->placement());
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent();
    }

    /**
     * Removes an electrical point from the room.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the project is not the person's or has no such room or point.
     * @throws ValidationException Never: removing a point breaks no rule.
     */
    public function destroy(Request $request, int $project, string $room, int $position): Response
    {
        try {
            $this->points->remove(SignedInAccount::id($request), new ElementReference($project, $room, $position));
        } catch (ProjectError $projectError) {
            throw ProjectRefusal::of($projectError);
        }

        return response()->noContent();
    }
}
