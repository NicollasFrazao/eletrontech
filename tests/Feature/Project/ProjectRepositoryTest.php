<?php

declare(strict_types=1);

use App\Application\Project\EditFrames;
use App\Application\Project\EditPoints;
use App\Application\Project\EditRooms;
use App\Application\Project\ElementReference;
use App\Application\Project\FootprintInput;
use App\Application\Project\FramePlacement;
use App\Application\Project\ManageProjects;
use App\Application\Project\PointPlacement;
use App\Application\Project\ProjectInput;
use App\Application\Project\RoomReference;
use App\Application\Project\ShowProjects;
use App\Domain\Account\AccountId;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Project\ElectricalPoint;
use App\Domain\Project\ElectricalPointKind;
use App\Domain\Project\Footprint;
use App\Domain\Project\Frame;
use App\Domain\Project\FrameKind;
use App\Domain\Project\PlanSize;
use App\Domain\Project\Project;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Account\SignedUp;
use Tests\Support\Project\ProjectKit;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->projects = app(ProjectRepository::class);
    $this->ana = new AccountId(SignedUp::verified()->id);
    $this->bruno = new AccountId(SignedUp::verified('bruno@example.com', '111.444.777-35')->id);
});

it('saves a project and reopens it unchanged, element by element', function (): void {
    $third = Length::fromMetres(BigRational::of('1/3'));
    $project = Project::start('Studio', $this->ana, PlanSize::of(Length::fromMetres('12.5'), Length::fromMetres(8)))
        ->withRoom(Room::named('Hall', RoomType::ServiceArea, Footprint::of(Length::zero(), Length::zero(), Length::fromMetres(1), $third)))
        ->withRoom(Room::named('Studio', RoomType::Bedroom, Footprint::of(
            Length::fromMetres(1),
            Length::zero(),
            Length::fromMetres('11.5'),
            Length::fromMetres(8),
        )))
        ->withFrame('Studio', Frame::of(FrameKind::Window, Wall::Right, Length::fromMetres('0.75'), Length::fromMetres('1.2')))
        ->withFrame('Studio', Frame::of(FrameKind::Door, Wall::Left, Length::zero(), Length::fromMetres('0.8')))
        ->withPoint('Hall', new ElectricalPoint(ElectricalPointKind::LightPoint, Length::fromMetres('0.5'), $third->dividedBy(2)))
        ->withPoint('Studio', new ElectricalPoint(
            ElectricalPointKind::GeneralPurposeOutlet,
            Length::fromMetres('11.5'),
            Length::fromMetres(4),
        ));

    $id = $this->projects->add($project);

    expect(ProjectKit::described($this->projects->get($this->ana, $id)))->toBe(ProjectKit::described($project))
        ->and(RoomRecord::query()->where('name', 'Hall')->value('depth'))->toBe('1/3');
});

it('saves every change made through the use cases, and reopens the same project', function (): void {
    $id = ProjectKit::house($this->projects, $this->ana);
    new EditRooms($this->projects)->place($this->ana, new RoomReference($id, 'Bathroom'), new FootprintInput('0', '400', '300', '400'));
    new EditFrames($this->projects)->move($this->ana, new ElementReference($id, 'Living room', 1), new FramePlacement(Wall::Bottom, '0'));
    new EditFrames($this->projects)->remove($this->ana, new ElementReference($id, 'Living room', 0));
    new EditPoints($this->projects)->move($this->ana, new ElementReference($id, 'Living room', 0), new PointPlacement('10.25', '0'));
    new EditPoints($this->projects)->remove($this->ana, new ElementReference($id, 'Kitchen', 0));
    new ManageProjects($this->projects)->rename($this->ana, $id, 'Town house');

    $reopened = new ShowProjects($this->projects, ProjectKit::measure())->open($this->ana, $id);
    $livingRoom = $reopened->room('Living room');

    expect($reopened->name)->toBe('Town house')
        ->and($reopened->room('Bathroom')->footprint->width->isEqualTo(Length::fromMetres(3)))->toBeTrue()
        ->and($livingRoom->frames)->toHaveCount(1)
        ->and([$livingRoom->frames[0]->kind, $livingRoom->frames[0]->wall])->toBe([FrameKind::Window, Wall::Bottom])
        ->and($livingRoom->points[0]->fromLeft->isEqualTo(Length::fromMetres('0.1025')))->toBeTrue()
        ->and($reopened->room('Kitchen')->points)->toBe([])
        ->and(FrameRecord::query()->count())->toBe(2)
        ->and(PointRecord::query()->count())->toBe(2);
});

it('saves the type of each room, and reads a room saved before room types as a living room', function (): void {
    $id = ProjectKit::house($this->projects, $this->ana);
    new EditRooms($this->projects)->retype($this->ana, new RoomReference($id, 'Kitchen'), 'pantry');
    RoomRecord::query()->insert([
        'project_id' => $id,
        'position' => 3,
        'name' => 'Old room',
        'from_left' => '5',
        'from_top' => '4',
        'width' => '1',
        'depth' => '1',
    ]);

    $reopened = new ShowProjects($this->projects, ProjectKit::measure())->open($this->ana, $id);

    expect(array_map(static fn (Room $room): RoomType => $room->type, $reopened->rooms))
        ->toBe([RoomType::LivingRoom, RoomType::Pantry, RoomType::Bathroom, RoomType::LivingRoom])
        ->and(RoomRecord::query()->orderBy('position')->pluck('room_type')->all())
        ->toBe(['living_room', 'pantry', 'bathroom', 'living_room']);
});

it("lists the owner's projects by name, and finds, changes and deletes none of another person's", function (): void {
    $id = ProjectKit::house($this->projects, $this->ana);
    $beach = new ManageProjects($this->projects)->create($this->ana, new ProjectInput('Beach house', '800', '600'));
    new ManageProjects($this->projects)->create($this->bruno, new ProjectInput('Office', '800', '600'));
    $house = new ProjectId($id);
    $theirs = $this->projects->get($this->ana, $house)->renamed('Stolen')->withoutRoom('Kitchen');
    $brunosCopy = Project::start('Stolen', $this->bruno, PlanSize::of(Length::fromMetres(1), Length::fromMetres(1)));

    $listed = array_map(
        static fn (ProjectSummary $summary): array => [$summary->id->value, $summary->name],
        $this->projects->summaries($this->ana),
    );

    expect($listed)
        ->toBe([[$beach->value, 'Beach house'], [$id, 'House']])
        ->and(fn () => $this->projects->get($this->bruno, $house))->toThrow(ProjectNotFound::class)
        ->and(fn () => $this->projects->update($house, $brunosCopy))->toThrow(ProjectNotFound::class)
        ->and(fn () => $this->projects->delete($this->bruno, $house))->toThrow(ProjectNotFound::class)
        ->and(fn () => $this->projects->get($this->ana, new ProjectId(999)))->toThrow(ProjectNotFound::class)
        ->and($this->projects->get($this->ana, $house)->name)->toBe('House');

    $this->projects->update($house, $theirs);

    expect($this->projects->get($this->ana, $house)->rooms)->toHaveCount(2);
});

it("lists each of the owner's projects with its rooms whole, none of another person's, in a fixed number of queries", function (): void {
    $house = ProjectKit::house($this->projects, $this->ana);
    $beach = new ManageProjects($this->projects)->create($this->ana, new ProjectInput('Beach house', '800', '600'))->value;
    ProjectKit::house($this->projects, $this->bruno);
    $brunos = new ManageProjects($this->projects)->create($this->bruno, new ProjectInput('Office', '800', '600'))->value;

    DB::enableQueryLog();
    $summaries = $this->projects->summaries($this->ana);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $listed = array_map(
        static fn (ProjectSummary $summary): array => [$summary->id->value, $summary->name, count($summary->rooms)],
        $summaries,
    );
    $reopened = $this->projects->get($this->ana, new ProjectId($house));

    expect($listed)->toBe([[$beach, 'Beach house', 0], [$house, 'House', 3]])
        ->and($listed)->not->toContain([$brunos, 'Office', 0])
        ->and(ProjectKit::described(array_reduce(
            $summaries[1]->rooms,
            static fn (Project $project, Room $room): Project => $project->withRoom($room),
            Project::start('House', $this->ana, $reopened->plan),
        )))
        ->toBe(ProjectKit::described($reopened))
        // The projects, their rooms, the rooms' frames and the rooms' points: one query each, however many projects.
        ->and($queries)->toBe(4);
});

it('deletes a project with its rooms, frames and points', function (): void {
    $id = new ProjectId(ProjectKit::house($this->projects, $this->ana));

    $this->projects->delete($this->ana, $id);

    expect(ProjectRecord::query()->count())->toBe(0)
        ->and(RoomRecord::query()->count())->toBe(0)
        ->and(FrameRecord::query()->count())->toBe(0)
        ->and(PointRecord::query()->count())->toBe(0)
        ->and(fn () => $this->projects->get($this->ana, $id))->toThrow(ProjectNotFound::class);
});

it('refuses to read back rows the rules refuse', function (): void {
    $id = new ProjectId(ProjectKit::house($this->projects, $this->ana));
    RoomRecord::query()->where('name', 'Kitchen')->update(['from_left' => '4']);

    expect(fn () => $this->projects->get($this->ana, $id))->toThrow(UnexpectedValueException::class);
});
