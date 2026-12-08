<?php

declare(strict_types=1);

namespace App\Http\Controllers\Project;

use App\Application\Project\ManageProjects;
use App\Application\Project\MeasureRooms;
use App\Application\Project\ShowProjects;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\ProjectNotFound;
use App\Http\Controllers\Account\SignedInAccount;
use App\Http\Requests\Project\ProjectRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The pages of the floor-plan editor: the signed-in person's projects with the form that creates one, and the
 * editor that draws one of them. Another person's project is not found.
 */
final readonly class ProjectPageController
{
    public function __construct(
        private ShowProjects $projects,
        private ManageProjects $manage,
        private MeasureRooms $measure,
    ) {}

    /**
     * Lists the person's projects, by name, each with the totals of its rooms' results and a link to its editor,
     * and the form that creates one.
     *
     * @throws AuthenticationException When nobody is signed in.
     */
    public function index(Request $request): View
    {
        return view('projects.index', ['projects' => $this->projects->list(SignedInAccount::id($request))]);
    }

    /**
     * Creates a project with an empty plan of the given size and opens its editor.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When the name or a dimension is refused, on its field.
     */
    public function store(ProjectRequest $request): RedirectResponse
    {
        try {
            $id = $this->manage->create(SignedInAccount::id($request), $request->toInput());
        } catch (InvalidProjectData $invalidProjectData) {
            throw ProjectRefusal::of($invalidProjectData);
        }

        return redirect()->route('projects.editor', $id->value)->with('status', __('projects.status.created'));
    }

    /**
     * Shows the editor of one of the person's projects, which draws its saved plan with each room's results, and
     * the NBR 5410 room types a room can have.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the project is not the person's, or not there.
     */
    public function editor(Request $request, int $project): View
    {
        try {
            $opened = $this->projects->open(SignedInAccount::id($request), $project);
        } catch (ProjectNotFound $projectNotFound) {
            throw new NotFoundHttpException($projectNotFound->getMessage(), $projectNotFound);
        }

        return view('projects.editor', [
            'project' => ProjectDocument::of($project, $opened, $this->measure->handle($opened)),
            'roomTypes' => array_column(RoomType::cases(), 'value'),
        ]);
    }
}
