<?php

declare(strict_types=1);

use App\Application\Project\EditFrames;
use App\Application\Project\EditPoints;
use App\Application\Project\EditRooms;
use App\Application\Project\ElementReference;
use App\Application\Project\FootprintInput;
use App\Application\Project\FrameInput;
use App\Application\Project\FramePlacement;
use App\Application\Project\ManageProjects;
use App\Application\Project\PointPlacement;
use App\Application\Project\ProjectInput;
use App\Application\Project\ProjectOverview;
use App\Application\Project\RoomInput;
use App\Application\Project\RoomReference;
use App\Application\Project\ShowProjects;
use App\Domain\Account\AccountId;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Project\ElectricalPointKind;
use App\Domain\Project\FrameDoesNotFit;
use App\Domain\Project\FrameKind;
use App\Domain\Project\FrameNotFound;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\PointNotFound;
use App\Domain\Project\PointOutsideRoom;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectField;
use App\Domain\Project\ProjectId;
use App\Domain\Project\ProjectNotFound;
use App\Domain\Project\Room;
use App\Domain\Project\RoomNotFound;
use App\Domain\Project\RoomsOverlap;
use App\Domain\Project\Wall;
use App\Domain\Quantity\Length;
use Tests\Support\Project\InMemoryProjectRepository;
use Tests\Support\Project\ProjectKit;

beforeEach(function (): void {
    $this->projects = new InMemoryProjectRepository;
    $this->ana = new AccountId(1);
    $this->id = ProjectKit::house($this->projects, $this->ana);
    $this->show = new ShowProjects($this->projects, ProjectKit::measure());
});

describe('creating and opening', function (): void {
    it('creates a project from its name and dimensions in centimetres, and opens it with what was added', function (): void {
        $house = $this->show->open($this->ana, $this->id);

        expect($house->name)->toBe('House')
            ->and($house->plan->width->isEqualTo(Length::fromMetres(10)))->toBeTrue()
            ->and($house->plan->depth->isEqualTo(Length::fromMetres(8)))->toBeTrue()
            ->and(array_map(static fn (Room $room): string => $room->name, $house->rooms))
            ->toBe(['Living room', 'Kitchen', 'Bathroom'])
            ->and($house->room('Bathroom')->footprint->width->isEqualTo(Length::fromMetres('2.505')))->toBeTrue()
            ->and($house->room('Living room')->frames)->toHaveCount(2)
            ->and($house->room('Living room')->points)->toHaveCount(2)
            ->and($house->room('Kitchen')->points[0]->kind)->toBe(ElectricalPointKind::SpecificPurposeOutlet);
    });

    it('refuses a dimension that is not a number or not above zero, naming the field', function (
        string $width,
        string $depth,
        ProjectField $field,
    ): void {
        expect(fn (): ProjectId => new ManageProjects($this->projects)->create($this->ana, new ProjectInput('Shed', $width, $depth)))
            ->toThrow(function (InvalidProjectData $error) use ($field): void {
                expect($error->field)->toBe($field);
            });
    })->with([
        'width not a number' => ['ten', '300', ProjectField::PlanWidth],
        'depth not a number' => ['300', '', ProjectField::PlanDepth],
        'zero width' => ['0', '300', ProjectField::PlanWidth],
    ]);

    it("lists the owner's projects by name, and none of another person's", function (): void {
        $manage = new ManageProjects($this->projects);
        $manage->create($this->ana, new ProjectInput('Beach house', '800', '600'));
        $manage->create(new AccountId(2), new ProjectInput('Bruno office', '800', '600'));

        expect(array_map(static fn (ProjectOverview $line): string => $line->summary->name, $this->show->list($this->ana)))
            ->toBe(['Beach house', 'House'])
            ->and($this->show->list($this->ana)[1]->summary->id->value)->toBe($this->id)
            ->and($this->show->list(new AccountId(3)))->toBe([]);
    });
});

describe('renaming and deleting', function (): void {
    it('renames a project and keeps its rooms', function (): void {
        new ManageProjects($this->projects)->rename($this->ana, $this->id, '  Town house ');

        $renamed = $this->show->open($this->ana, $this->id);

        expect($renamed->name)->toBe('Town house')->and($renamed->rooms)->toHaveCount(3);
    });

    it('deletes a project, which then is not found', function (): void {
        new ManageProjects($this->projects)->delete($this->ana, $this->id);

        expect(fn () => $this->show->open($this->ana, $this->id))->toThrow(ProjectNotFound::class)
            ->and($this->show->list($this->ana))->toBe([]);
    });

    it('refuses an id that no project can have', function (): void {
        expect(fn () => $this->show->open($this->ana, 0))->toThrow(ProjectNotFound::class);
    });
});

describe('rooms', function (): void {
    it('moves a room with its frames and points, and removes one with them', function (): void {
        $rooms = new EditRooms($this->projects);
        $rooms->place($this->ana, new RoomReference($this->id, 'Bathroom'), new FootprintInput('500', '400', '300', '400'));
        $rooms->remove($this->ana, new RoomReference($this->id, 'Kitchen'));

        $house = $this->show->open($this->ana, $this->id);

        expect(array_map(static fn (Room $room): string => $room->name, $house->rooms))->toBe(['Living room', 'Bathroom'])
            ->and($house->room('Bathroom')->footprint->left->isEqualTo(Length::fromMetres(5)))->toBeTrue()
            ->and($house->room('Bathroom')->frames)->toHaveCount(1);
    });

    it('adds a room of an NBR 5410 type, and retypes one keeping its frames and points', function (): void {
        $rooms = new EditRooms($this->projects);
        $hall = new RoomInput('Hall', 'service_area', new FootprintInput('500', '400', '200', '200'));
        $rooms->add($this->ana, $this->id, $hall);
        $rooms->retype($this->ana, new RoomReference($this->id, 'Living room'), 'bedroom');

        $house = $this->show->open($this->ana, $this->id);

        expect(array_map(static fn (Room $room): RoomType => $room->type, $house->rooms))
            ->toBe([RoomType::Bedroom, RoomType::Kitchen, RoomType::Bathroom, RoomType::ServiceArea])
            ->and($house->room('Living room')->frames)->toHaveCount(2)
            ->and($house->room('Living room')->points)->toHaveCount(2);
    });

    it('refuses a room type that is not of the list on its field, and stores nothing', function (Closure $change): void {
        $before = ProjectKit::described($this->show->open($this->ana, $this->id));

        expect(fn () => $change(new EditRooms($this->projects), $this->ana, $this->id))
            ->toThrow(function (InvalidProjectData $error): void {
                expect($error->field)->toBe(ProjectField::RoomType);
            })
            ->and(ProjectKit::described($this->show->open($this->ana, $this->id)))->toBe($before);
    })->with([
        'a new room' => [static fn (EditRooms $rooms, AccountId $ana, int $id) => $rooms
            ->add($ana, $id, new RoomInput('Hall', 'hall', new FootprintInput('500', '400', '200', '200')))],
        'an empty type' => [static fn (EditRooms $rooms, AccountId $ana, int $id) => $rooms
            ->add($ana, $id, new RoomInput('Hall', '', new FootprintInput('500', '400', '200', '200')))],
        'a retype' => [static fn (EditRooms $rooms, AccountId $ana, int $id) => $rooms
            ->retype($ana, new RoomReference($id, 'Kitchen'), 'Kitchen')],
    ]);

    it('refuses to retype a room the project does not have', function (): void {
        $garage = new RoomReference($this->id, 'Garage');

        expect(fn () => new EditRooms($this->projects)->retype($this->ana, $garage, 'garage'))->toThrow(RoomNotFound::class);
    });

    it('stores nothing when a room is refused', function (): void {
        $before = ProjectKit::described($this->show->open($this->ana, $this->id));
        $rooms = new EditRooms($this->projects);
        $hall = static fn (string $left): RoomInput => new RoomInput('Hall', 'service_area', new FootprintInput($left, '0', '200', '200'));

        expect(fn () => $rooms->add($this->ana, $this->id, $hall('400')))
            ->toThrow(RoomsOverlap::class)
            ->and(fn () => $rooms->add($this->ana, $this->id, $hall('x')))
            ->toThrow(InvalidProjectData::class)
            ->and(fn () => $rooms->remove($this->ana, new RoomReference($this->id, 'Garage')))
            ->toThrow(RoomNotFound::class)
            ->and(ProjectKit::described($this->show->open($this->ana, $this->id)))->toBe($before);
    });
});

describe('frames', function (): void {
    it('moves a door to another wall keeping its kind and width, and removes a window', function (): void {
        $frames = new EditFrames($this->projects);
        $frames->move($this->ana, new ElementReference($this->id, 'Living room', 0), new FramePlacement(Wall::Right, '10'));
        $frames->remove($this->ana, new ElementReference($this->id, 'Living room', 1));

        $door = $this->show->open($this->ana, $this->id)->room('Living room')->frames;

        expect($door)->toHaveCount(1)
            ->and($door[0]->kind)->toBe(FrameKind::Door)
            ->and($door[0]->wall)->toBe(Wall::Right)
            ->and($door[0]->offset->isEqualTo(Length::fromMetres('0.1')))->toBeTrue()
            ->and($door[0]->width->isEqualTo(Length::fromMetres('0.9')))->toBeTrue();
    });

    it('refuses a frame that does not fit, a position with no frame and a measure that is not a number', function (): void {
        $frames = new EditFrames($this->projects);
        $livingRoom = new RoomReference($this->id, 'Living room');

        expect(fn () => $frames->add($this->ana, $livingRoom, new FrameInput(FrameKind::Door, Wall::Top, '450', '90')))
            ->toThrow(FrameDoesNotFit::class)
            ->and(fn () => $frames->move(
                $this->ana,
                new ElementReference($this->id, 'Living room', 0),
                new FramePlacement(Wall::Left, '350'),
            ))
            ->toThrow(FrameDoesNotFit::class)
            ->and(fn () => $frames->remove($this->ana, new ElementReference($this->id, 'Kitchen', 0)))
            ->toThrow(FrameNotFound::class)
            ->and(fn () => $frames->add($this->ana, $livingRoom, new FrameInput(FrameKind::Door, Wall::Top, 'a', '90')))
            ->toThrow(function (InvalidProjectData $error): void {
                expect($error->field)->toBe(ProjectField::FrameOffset);
            });
    });
});

describe('points', function (): void {
    it('moves a point keeping its kind, and removes one', function (): void {
        $points = new EditPoints($this->projects);
        $points->move($this->ana, new ElementReference($this->id, 'Living room', 1), new PointPlacement('0', '125.5'));
        $points->remove($this->ana, new ElementReference($this->id, 'Living room', 0));

        $left = $this->show->open($this->ana, $this->id)->room('Living room')->points;

        expect($left)->toHaveCount(1)
            ->and($left[0]->kind)->toBe(ElectricalPointKind::Switch)
            ->and($left[0]->fromLeft->isZero())->toBeTrue()
            ->and($left[0]->fromTop->isEqualTo(Length::fromMetres('1.255')))->toBeTrue();
    });

    it('refuses a point outside its room, a position with no point and a measure that is not a number', function (): void {
        $points = new EditPoints($this->projects);

        expect(fn () => $points->move($this->ana, new ElementReference($this->id, 'Kitchen', 0), new PointPlacement('501', '0')))
            ->toThrow(PointOutsideRoom::class)
            ->and(fn () => $points->remove($this->ana, new ElementReference($this->id, 'Kitchen', 1)))
            ->toThrow(PointNotFound::class)
            ->and(fn () => $points->add(
                $this->ana,
                new RoomReference($this->id, 'Kitchen'),
                ElectricalPointKind::Switch,
                new PointPlacement('10', 'top'),
            ))
            ->toThrow(function (InvalidProjectData $error): void {
                expect($error->field)->toBe(ProjectField::PointTop);
            });
    });
});

describe('only the owner', function (): void {
    it("neither reads nor changes another person's project", function (Closure $change): void {
        $before = ProjectKit::described($this->show->open($this->ana, $this->id));

        expect(fn () => $change($this->projects, new AccountId(2), $this->id))->toThrow(ProjectNotFound::class)
            ->and(ProjectKit::described($this->show->open($this->ana, $this->id)))->toBe($before);
    })->with([
        'open' => [static fn ($projects, AccountId $bruno, int $id): Project => new ShowProjects($projects, ProjectKit::measure())
            ->open($bruno, $id)],
        'rename' => [static fn ($projects, AccountId $bruno, int $id) => new ManageProjects($projects)->rename($bruno, $id, 'Mine')],
        'delete' => [static fn ($projects, AccountId $bruno, int $id) => new ManageProjects($projects)->delete($bruno, $id)],
        'add a room' => [static fn ($projects, AccountId $bruno, int $id) => new EditRooms($projects)
            ->add($bruno, $id, new RoomInput('Hall', 'service_area', new FootprintInput('500', '400', '100', '100')))],
        'move a room' => [static fn ($projects, AccountId $bruno, int $id) => new EditRooms($projects)
            ->place($bruno, new RoomReference($id, 'Kitchen'), new FootprintInput('500', '0', '400', '400'))],
        'retype a room' => [static fn ($projects, AccountId $bruno, int $id) => new EditRooms($projects)
            ->retype($bruno, new RoomReference($id, 'Kitchen'), 'pantry')],
        'remove a room' => [static fn ($projects, AccountId $bruno, int $id) => new EditRooms($projects)
            ->remove($bruno, new RoomReference($id, 'Kitchen'))],
        'add a frame' => [static fn ($projects, AccountId $bruno, int $id) => new EditFrames($projects)
            ->add($bruno, new RoomReference($id, 'Kitchen'), new FrameInput(FrameKind::Door, Wall::Top, '0', '80'))],
        'move a frame' => [static fn ($projects, AccountId $bruno, int $id) => new EditFrames($projects)
            ->move($bruno, new ElementReference($id, 'Living room', 0), new FramePlacement(Wall::Top, '0'))],
        'remove a frame' => [static fn ($projects, AccountId $bruno, int $id) => new EditFrames($projects)
            ->remove($bruno, new ElementReference($id, 'Living room', 0))],
        'add a point' => [static fn ($projects, AccountId $bruno, int $id) => new EditPoints($projects)
            ->add($bruno, new RoomReference($id, 'Kitchen'), ElectricalPointKind::Switch, new PointPlacement('0', '0'))],
        'move a point' => [static fn ($projects, AccountId $bruno, int $id) => new EditPoints($projects)
            ->move($bruno, new ElementReference($id, 'Kitchen', 0), new PointPlacement('0', '0'))],
        'remove a point' => [static fn ($projects, AccountId $bruno, int $id) => new EditPoints($projects)
            ->remove($bruno, new ElementReference($id, 'Kitchen', 0))],
    ]);
});
