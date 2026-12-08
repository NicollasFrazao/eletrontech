<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Account\AccountId;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Project\ElectricalPoint;
use App\Domain\Project\ElectricalPointKind;
use App\Domain\Project\Footprint;
use App\Domain\Project\Frame;
use App\Domain\Project\FrameKind;
use App\Domain\Project\PlanSize;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectError;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\ProjectSummary;
use App\Domain\Project\Room;
use App\Domain\Project\Wall;
use App\Domain\Quantity\Length;
use App\Infrastructure\Persistence\Eloquent\FrameRecord;
use App\Infrastructure\Persistence\Eloquent\PointRecord;
use App\Infrastructure\Persistence\Eloquent\ProjectRecord;
use App\Infrastructure\Persistence\Eloquent\RoomRecord;
use Brick\Math\BigRational;
use Brick\Math\Exception\MathException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use UnexpectedValueException;
use ValueError;

/**
 * The projects kept in `projects`, `project_rooms`, `project_frames` and `project_points`; every query is
 * limited to the owner's rows.
 *
 * A project is written whole: saving replaces its rooms, frames and points in one transaction, and reading it
 * back goes through the aggregate again, so a stored project obeys the same rules as a new one.
 */
final readonly class EloquentProjectRepository implements ProjectRepository
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {}

    /**
     * Writes the project and its elements in one transaction.
     *
     * @throws UnexpectedValueException When the database gives the row an id below 1.
     */
    public function add(Project $project): ProjectId
    {
        $record = $this->connection->transaction(function () use ($project): ProjectRecord {
            $record = ProjectRecord::query()->create(['user_id' => $project->owner->value, ...$this->columns($project)]);
            $this->writeRooms($record, $project);

            return $record;
        });

        return $this->id($record);
    }

    /**
     * Finds the owner's project with its rooms, frames and points.
     *
     * @throws ProjectNotFound When it is not the owner's.
     * @throws UnexpectedValueException When the rows hold a project the rules refuse.
     */
    public function get(AccountId $owner, ProjectId $id): Project
    {
        $record = $this->owned($owner)->with(['rooms.frames', 'rooms.points'])->find($id->value)
            ?? throw ProjectNotFound::withId($id->value);

        return $this->project($record);
    }

    /**
     * Rewrites the owner's row and replaces its elements, in one transaction.
     *
     * @throws ProjectNotFound When the row is not the project owner's.
     */
    public function update(ProjectId $id, Project $project): void
    {
        $record = $this->record($project->owner, $id);

        $this->connection->transaction(function () use ($record, $project): void {
            $record->update($this->columns($project));
            // The frames and points go with their rooms (ON DELETE CASCADE).
            $record->rooms()->delete();
            $this->writeRooms($record, $project);
        });
    }

    /**
     * Deletes the owner's row; its elements go with it (ON DELETE CASCADE).
     *
     * @throws ProjectNotFound When it is not the owner's.
     */
    public function delete(AccountId $owner, ProjectId $id): void
    {
        $this->record($owner, $id)->delete();
    }

    /**
     * Lists the owner's projects, by name then by id, each with its rooms read through the aggregate; the rooms,
     * frames and points of all of them are loaded eagerly, one query each.
     *
     * @return list<ProjectSummary>
     *
     * @throws UnexpectedValueException When the rows hold a project the rules refuse.
     */
    public function summaries(AccountId $owner): array
    {
        return array_values(
            $this->owned($owner)
                ->with(['rooms.frames', 'rooms.points'])
                ->orderBy('name')
                ->orderBy('id')
                ->get()
                ->map($this->summary(...))
                ->all(),
        );
    }

    /**
     * The owner's rows.
     *
     * @return Builder<ProjectRecord>
     */
    private function owned(AccountId $owner): Builder
    {
        return ProjectRecord::query()->where('user_id', $owner->value);
    }

    /**
     * The owner's row with that id.
     *
     * @throws ProjectNotFound When it is not the owner's.
     */
    private function record(AccountId $owner, ProjectId $id): ProjectRecord
    {
        return $this->owned($owner)->find($id->value) ?? throw ProjectNotFound::withId($id->value);
    }

    /**
     * The columns of the project itself.
     *
     * @return array{name: string, plan_width: string, plan_depth: string}
     */
    private function columns(Project $project): array
    {
        return [
            'name' => $project->name,
            'plan_width' => self::metres($project->plan->width),
            'plan_depth' => self::metres($project->plan->depth),
        ];
    }

    /**
     * Inserts the rows of the project's rooms, frames and points, each with its position.
     */
    private function writeRooms(ProjectRecord $record, Project $project): void
    {
        foreach ($project->rooms as $position => $room) {
            $roomRecord = $record->rooms()->create([
                'position' => $position,
                'name' => $room->name,
                'room_type' => $room->type->value,
                'from_left' => self::metres($room->footprint->left),
                'from_top' => self::metres($room->footprint->top),
                'width' => self::metres($room->footprint->width),
                'depth' => self::metres($room->footprint->depth),
            ]);
            $roomRecord->frames()->createMany(array_map(static fn (Frame $frame, int $index): array => [
                'position' => $index,
                'kind' => $frame->kind->value,
                'wall' => $frame->wall->value,
                'offset' => self::metres($frame->offset),
                'width' => self::metres($frame->width),
            ], $room->frames, array_keys($room->frames)));
            $roomRecord->points()->createMany(array_map(static fn (ElectricalPoint $point, int $index): array => [
                'position' => $index,
                'kind' => $point->kind->value,
                'from_left' => self::metres($point->fromLeft),
                'from_top' => self::metres($point->fromTop),
            ], $room->points, array_keys($room->points)));
        }
    }

    /**
     * The project the rows stand for, built through the aggregate so its rules hold.
     *
     * @throws UnexpectedValueException When the rows hold a project the rules refuse.
     */
    private function project(ProjectRecord $record): Project
    {
        try {
            $project = Project::start(
                $record->name,
                new AccountId($record->user_id),
                PlanSize::of($this->length($record->plan_width), $this->length($record->plan_depth)),
            );

            foreach ($record->rooms as $room) {
                $project = $project->withRoom($this->room($room));
            }

            return $project;
        } catch (ProjectError|MathException|ValueError $error) {
            throw new UnexpectedValueException("The project {$record->id} holds a value no change writes.", 0, $error);
        }
    }

    /**
     * The room a row stands for, with its frames and points.
     *
     * @throws ProjectError When the rows hold a room the rules refuse.
     * @throws MathException When a length is not a number.
     * @throws ValueError When the room type, a kind or a wall is unknown.
     */
    private function room(RoomRecord $record): Room
    {
        $room = Room::named($record->name, RoomType::from($record->room_type), Footprint::of(
            $this->length($record->from_left),
            $this->length($record->from_top),
            $this->length($record->width),
            $this->length($record->depth),
        ));

        foreach ($record->frames as $frame) {
            $room = $room->withFrame($this->frame($frame));
        }

        foreach ($record->points as $point) {
            $room = $room->withPoint($this->point($point));
        }

        return $room;
    }

    /**
     * The door or window a row stands for.
     *
     * @throws ProjectError When the width is not above zero.
     * @throws MathException When a length is not a number.
     * @throws ValueError When the kind or the wall is unknown.
     */
    private function frame(FrameRecord $record): Frame
    {
        return Frame::of(
            FrameKind::from($record->kind),
            Wall::from($record->wall),
            $this->length($record->offset),
            $this->length($record->width),
        );
    }

    /**
     * The electrical point a row stands for.
     *
     * @throws MathException When a length is not a number.
     * @throws ValueError When the kind is unknown.
     */
    private function point(PointRecord $record): ElectricalPoint
    {
        return new ElectricalPoint(
            ElectricalPointKind::from($record->kind),
            $this->length($record->from_left),
            $this->length($record->from_top),
        );
    }

    /**
     * The id of a new row.
     *
     * @throws UnexpectedValueException When the database gives the row an id below 1.
     */
    private function id(ProjectRecord $record): ProjectId
    {
        try {
            return new ProjectId($record->id);
        } catch (ProjectNotFound $projectNotFound) {
            throw new UnexpectedValueException('The database gave a project an id below 1.', 0, $projectNotFound);
        }
    }

    /**
     * The line of the list a row stands for, with its rooms.
     *
     * @throws UnexpectedValueException When the row's id is below 1, or the rows hold a project the rules refuse.
     */
    private function summary(ProjectRecord $record): ProjectSummary
    {
        return new ProjectSummary($this->id($record), $record->name, $this->project($record)->rooms);
    }

    /**
     * The exact number of metres as a reduced fraction, "5/2" or "3".
     */
    private static function metres(Length $length): string
    {
        return $length->toMetres()->toString();
    }

    /**
     * The length a column holds.
     *
     * @throws MathException When the text is not a number.
     */
    private function length(string $metres): Length
    {
        return Length::fromMetres(BigRational::of($metres));
    }
}
