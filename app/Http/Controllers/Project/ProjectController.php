<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Application\Project\MeasureRooms;
use App\Application\Project\ShowProjects;
use App\Domain\Project\ProjectNotFound;
use App\Http\Controllers\Account\SignedInAccount;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The floor-plan editor's view of one of the signed-in person's projects, with every element. Another person's
 * project is not found.
 */
final readonly class ProjectController
{
    public function __construct(
        private ShowProjects $projects,
        private MeasureRooms $measure,
    ) {}

    /**
     * Returns the project with its rooms, frames and points, every measure in centimetres, and each room's results.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the project is not the person's.
     */
    public function show(Request $request, int $project): JsonResponse
    {
        try {
            $opened = $this->projects->open(SignedInAccount::id($request), $project);
        } catch (ProjectNotFound $projectNotFound) {
            throw new NotFoundHttpException($projectNotFound->getMessage(), $projectNotFound);
        }

        return response()->json(['data' => ProjectDocument::of($project, $opened, $this->measure->handle($opened))]);
    }
}
