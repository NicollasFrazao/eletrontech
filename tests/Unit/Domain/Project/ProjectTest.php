<?php

declare(strict_types=1);

use App\Domain\Account\AccountId;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Project\ElectricalPoint;
use App\Domain\Project\ElectricalPointKind;
use App\Domain\Project\Footprint;
use App\Domain\Project\Frame;
use App\Domain\Project\FrameDoesNotFit;
use App\Domain\Project\FrameKind;
use App\Domain\Project\FrameNotFound;
use App\Domain\Project\InvalidProjectData;
use App\Domain\Project\PlanSize;
use App\Domain\Project\PointNotFound;
use App\Domain\Project\PointOutsideRoom;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectField;
use App\Domain\Project\Room;
use App\Domain\Project\RoomNameTaken;
use App\Domain\Project\RoomNotFound;
use App\Domain\Project\RoomOutsidePlan;
use App\Domain\Project\RoomsOverlap;
use App\Domain\Project\Wall;
use App\Domain\Quantity\Area;
use App\Domain\Quantity\Length;
use Brick\Math\BigRational;

/**
 * Creates a length in centimetres, the unit the floor plan is drawn in.
 */
function cm(int $centimetres): Length
{
    return Length::fromMetres(BigRational::of($centimetres)->dividedBy(100));
}

/**
 * Creates a room with its top-left corner at (left, top), every measure in centimetres.
 */
function roomAt(string $name, int $left, int $top, int $width, int $depth): Room
{
    return Room::named($name, RoomType::LivingRoom, Footprint::of(cm($left), cm($top), cm($width), cm($depth)));
}

/**
 * Creates an empty plan of 10 m by 8 m.
 */
function emptyPlan(): Project
{
    return Project::start('House', new AccountId(1), PlanSize::of(cm(1000), cm(800)));
}

/**
 * Creates a plan of 10 m by 8 m with one room of 5 m by 4 m in its top-left corner.
 */
function planWithLivingRoom(): Project
{
    return emptyPlan()->withRoom(roomAt('Living room', 0, 0, 500, 400));
}

/**
 * Asserts that a change of the project is refused with one kind of domain error.
 *
 * @param  class-string<Throwable>  $error
 */
function expectChangeRefused(Closure $change, string $error): void
{
    expect($change)->toThrow($error);
}

describe('a small valid house', function (): void {
    it('accepts five rooms sharing walls, their doors and windows and their electrical points', function (): void {
        $house = emptyPlan()
            ->withRoom(roomAt('Living room', 0, 0, 500, 400))
            ->withRoom(roomAt('Kitchen', 500, 0, 500, 400))
            ->withRoom(roomAt('Bedroom', 0, 400, 500, 400))
            ->withRoom(roomAt('Bathroom', 500, 400, 250, 400))
            ->withRoom(roomAt('Laundry', 750, 400, 250, 400))
            ->withFrame('Living room', Frame::of(FrameKind::Door, Wall::Top, cm(200), cm(90)))
            ->withFrame('Living room', Frame::of(FrameKind::Window, Wall::Left, cm(100), cm(150)))
            ->withFrame('Living room', Frame::of(FrameKind::Door, Wall::Right, cm(0), cm(80)))
            ->withFrame('Kitchen', Frame::of(FrameKind::Window, Wall::Right, cm(250), cm(150)))
            ->withFrame('Bedroom', Frame::of(FrameKind::Door, Wall::Top, cm(410), cm(90)))
            ->withFrame('Bathroom', Frame::of(FrameKind::Window, Wall::Bottom, cm(100), cm(60)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::LightPoint, cm(250), cm(200)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::Switch, cm(300), cm(0)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::GeneralPurposeOutlet, cm(0), cm(50)))
            ->withPoint('Bathroom', new ElectricalPoint(ElectricalPointKind::SpecificPurposeOutlet, cm(250), cm(400)))
            ->withPoint('Kitchen', new ElectricalPoint(ElectricalPointKind::GeneralPurposeOutlet, cm(500), cm(400)));

        expect(array_map(static fn (Room $room): string => $room->name, $house->rooms))
            ->toBe(['Living room', 'Kitchen', 'Bedroom', 'Bathroom', 'Laundry'])
            ->and($house->room('Living room')->frames)->toHaveCount(3)
            ->and($house->room('Living room')->points)->toHaveCount(3)
            ->and($house->room('Bathroom')->points)->toHaveCount(1)
            ->and($house->room('Laundry')->frames)->toBe([])
            ->and($house->room('Kitchen')->footprint->area()->isEqualTo(Area::fromSquareMetres(20)))->toBeTrue()
            ->and($house->owner->value)->toBe(1);
    });

    it('leaves the project it changed as it was', function (): void {
        $empty = emptyPlan();
        $empty->withRoom(roomAt('Kitchen', 0, 0, 300, 300));

        expect($empty->rooms)->toBe([]);
    });
});

describe('the project', function (): void {
    it('keeps its name without outer spaces and the plan in exact lengths', function (): void {
        $project = Project::start('  My house ', new AccountId(7), PlanSize::of(cm(1250), cm(830)));

        expect($project->name)->toBe('My house')
            ->and($project->plan->width->isEqualTo(Length::fromMetres('12.5')))->toBeTrue()
            ->and($project->plan->depth->isEqualTo(Length::fromMetres('8.3')))->toBeTrue()
            ->and($project->renamed('Beach house')->name)->toBe('Beach house');
    });

    it('accepts a name of 1 and of 100 characters', function (string $name): void {
        expect(Project::start($name, new AccountId(1), PlanSize::of(cm(100), cm(100)))->name)->toBe($name);
    })->with([
        'one' => ['a'],
        'a hundred, multi-byte' => [str_repeat('ç', 100)],
    ]);

    it('refuses an empty or too long name and a plan that is not greater than zero, naming the field', function (
        string $name,
        int $width,
        int $depth,
        ProjectField $field,
    ): void {
        expect(fn (): Project => Project::start($name, new AccountId(1), PlanSize::of(cm($width), cm($depth))))
            ->toThrow(function (InvalidProjectData $error) use ($field): void {
                expect($error->field)->toBe($field);
            });
    })->with([
        'empty name' => ['   ', 100, 100, ProjectField::Name],
        'name of 101 characters' => [str_repeat('a', 101), 100, 100, ProjectField::Name],
        'zero width' => ['House', 0, 100, ProjectField::PlanWidth],
        'negative depth' => ['House', 100, -1, ProjectField::PlanDepth],
    ]);

    it('refuses an empty name on renaming', function (): void {
        expectChangeRefused(fn (): Project => emptyPlan()->renamed(''), InvalidProjectData::class);
    });
});

describe('a room lies inside the plan', function (): void {
    it('accepts a room that fills the plan, touching every edge', function (): void {
        expect(emptyPlan()->withRoom(roomAt('Hall', 0, 0, 1000, 800))->rooms)->toHaveCount(1);
    });

    it('refuses a room that reaches beyond an edge of the plan', function (int $left, int $top, int $width, int $depth): void {
        $room = roomAt('Hall', $left, $top, $width, $depth);

        expectChangeRefused(fn (): Project => emptyPlan()->withRoom($room), RoomOutsidePlan::class);
    })->with([
        'beyond the left edge' => [-1, 0, 100, 100],
        'beyond the top edge' => [0, -1, 100, 100],
        'beyond the right edge by 1 cm' => [901, 0, 100, 100],
        'beyond the bottom edge by 1 cm' => [0, 701, 100, 100],
        'larger than the plan' => [0, 0, 1001, 800],
    ]);

    it('refuses a room without a width or a depth, naming the field', function (int $width, int $depth, ProjectField $field): void {
        expect(fn (): Room => roomAt('Hall', 0, 0, $width, $depth))
            ->toThrow(function (InvalidProjectData $error) use ($field): void {
                expect($error->field)->toBe($field);
            });
    })->with([
        'zero width' => [0, 100, ProjectField::RoomWidth],
        'negative depth' => [100, -100, ProjectField::RoomDepth],
    ]);

    it('refuses an empty or too long room name, or one no address can name', function (string $name): void {
        expectChangeRefused(fn (): Room => roomAt($name, 0, 0, 100, 100), InvalidProjectData::class);
    })->with([
        'empty' => [' '],
        '51 characters' => [str_repeat('a', 51)],
        'a slash' => ['Bed/Bath'],
        'a dot' => [' . '],
        'two dots' => ['..'],
    ]);

    it('accepts a room name with dots among other characters', function (): void {
        expect(roomAt('St. Mark room...', 0, 0, 100, 100)->name)->toBe('St. Mark room...');
    });

    it('accepts a smaller plan that still holds every room', function (): void {
        $resized = planWithLivingRoom()->resized(PlanSize::of(cm(500), cm(400)));

        expect($resized->plan->width->isEqualTo(cm(500)))->toBeTrue()
            ->and($resized->rooms)->toHaveCount(1);
    });

    it('refuses a smaller plan that would leave a room outside, and a plan without size', function (
        int $width,
        int $depth,
        string $error,
    ): void {
        expectChangeRefused(fn (): Project => planWithLivingRoom()->resized(PlanSize::of(cm($width), cm($depth))), $error);
    })->with([
        'narrower than the room' => [499, 800, RoomOutsidePlan::class],
        'shallower than the room' => [1000, 399, RoomOutsidePlan::class],
        'zero width' => [0, 800, InvalidProjectData::class],
        'zero depth' => [1000, 0, InvalidProjectData::class],
    ]);
});

describe('rooms do not overlap', function (): void {
    it('accepts rooms that share a wall or only a corner', function (int $left, int $top): void {
        expect(planWithLivingRoom()->withRoom(roomAt('Kitchen', $left, $top, 300, 300))->rooms)->toHaveCount(2);
    })->with([
        'right wall' => [500, 0],
        'bottom wall' => [0, 400],
        'bottom-right corner' => [500, 400],
    ]);

    it('refuses a room that overlaps another one, even by 1 cm', function (int $left, int $top, int $width, int $depth): void {
        $room = roomAt('Kitchen', $left, $top, $width, $depth);

        expectChangeRefused(fn (): Project => planWithLivingRoom()->withRoom($room), RoomsOverlap::class);
    })->with([
        'by 1 cm across the right wall' => [499, 0, 300, 300],
        'by 1 cm across the bottom wall' => [0, 399, 300, 300],
        'inside it' => [100, 100, 100, 100],
        'around it' => [0, 0, 600, 500],
        'the same rectangle' => [0, 0, 500, 400],
    ]);

    it('refuses a second room with the same name, whatever its case', function (): void {
        $room = roomAt('living ROOM', 600, 0, 100, 100);

        expectChangeRefused(fn (): Project => planWithLivingRoom()->withRoom($room), RoomNameTaken::class);
    });
});

describe('moving, renaming and removing a room', function (): void {
    it('moves a room with its frames and points, which keep their place in it', function (): void {
        $moved = planWithLivingRoom()
            ->withFrame('Living room', Frame::of(FrameKind::Door, Wall::Bottom, cm(400), cm(100)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::Switch, cm(500), cm(400)))
            ->withRoomPlacedOn('Living room', Footprint::of(cm(500), cm(400), cm(500), cm(400)));
        $room = $moved->room('Living room');

        expect($room->footprint->left->isEqualTo(cm(500)))->toBeTrue()
            ->and($room->frames)->toHaveCount(1)
            ->and($room->points)->toHaveCount(1);
    });

    it('lets a room grow over the place it already covers', function (): void {
        $grown = planWithLivingRoom()->withRoomPlacedOn('Living room', Footprint::of(cm(0), cm(0), cm(600), cm(400)));

        expect($grown->room('Living room')->footprint->width->isEqualTo(cm(600)))->toBeTrue();
    });

    it('refuses to move a room outside the plan or over another room', function (int $left, int $top, string $error): void {
        $plan = planWithLivingRoom()->withRoom(roomAt('Kitchen', 500, 0, 500, 400));

        expectChangeRefused(
            fn (): Project => $plan->withRoomPlacedOn('Kitchen', Footprint::of(cm($left), cm($top), cm(500), cm(400))),
            $error,
        );
    })->with([
        'outside the plan' => [501, 0, RoomOutsidePlan::class],
        'over the living room' => [499, 0, RoomsOverlap::class],
    ]);

    it('refuses to shrink a room so a frame or a point no longer fits', function (string $error): void {
        $plan = planWithLivingRoom()
            ->withFrame('Living room', Frame::of(FrameKind::Window, Wall::Top, cm(350), cm(150)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::LightPoint, cm(250), cm(350)));
        $footprint = $error === FrameDoesNotFit::class
            ? Footprint::of(cm(0), cm(0), cm(499), cm(400))
            : Footprint::of(cm(0), cm(0), cm(500), cm(349));

        expectChangeRefused(fn (): Project => $plan->withRoomPlacedOn('Living room', $footprint), $error);
    })->with([
        'the window on the top wall' => [FrameDoesNotFit::class],
        'the light point' => [PointOutsideRoom::class],
    ]);

    it('renames a room, refusing a name another room has', function (): void {
        $plan = planWithLivingRoom()->withRoom(roomAt('Kitchen', 500, 0, 500, 400));

        expect($plan->withRoomRenamed('living room', 'Lounge')->room('Lounge')->name)->toBe('Lounge')
            ->and($plan->withRoomRenamed('Kitchen', 'KITCHEN')->room('kitchen')->name)->toBe('KITCHEN');
        expectChangeRefused(fn (): Project => $plan->withRoomRenamed('Kitchen', 'Living Room'), RoomNameTaken::class);
    });

    it('gives a room its NBR 5410 type, and retypes it keeping its name, footprint, frames and points', function (): void {
        $plan = planWithLivingRoom()
            ->withFrame('Living room', Frame::of(FrameKind::Door, Wall::Top, cm(200), cm(90)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::LightPoint, cm(250), cm(200)));
        $retyped = $plan->withRoomTyped('living ROOM', RoomType::Bedroom);
        $bedroom = $retyped->room('Living room');

        expect($plan->room('Living room')->type)->toBe(RoomType::LivingRoom)
            ->and($bedroom->type)->toBe(RoomType::Bedroom)
            ->and($bedroom->name)->toBe('Living room')
            ->and($bedroom->footprint)->toBe($plan->room('Living room')->footprint)
            ->and($bedroom->frames)->toBe($plan->room('Living room')->frames)
            ->and($bedroom->points)->toBe($plan->room('Living room')->points);
    });

    it('keeps the type of a room that is moved or renamed, and of one given a frame or a point', function (): void {
        $plan = planWithLivingRoom()->withRoomTyped('Living room', RoomType::Kitchen)
            ->withRoomPlacedOn('Living room', Footprint::of(cm(100), cm(100), cm(500), cm(400)))
            ->withRoomRenamed('Living room', 'Kitchen')
            ->withFrame('Kitchen', Frame::of(FrameKind::Window, Wall::Left, cm(100), cm(150)))
            ->withPoint('Kitchen', new ElectricalPoint(ElectricalPointKind::Switch, cm(0), cm(0)));

        expect($plan->room('Kitchen')->type)->toBe(RoomType::Kitchen)
            ->and(Room::named('Hall', RoomType::ServiceArea, Footprint::of(cm(0), cm(0), cm(1), cm(1)))->type)
            ->toBe(RoomType::ServiceArea);
    });

    it('removes a room with its frames and points, freeing its place', function (): void {
        $plan = planWithLivingRoom()
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::LightPoint, cm(250), cm(200)))
            ->withoutRoom('Living room');

        expect($plan->rooms)->toBe([])
            ->and($plan->withRoom(roomAt('Kitchen', 0, 0, 500, 400))->rooms)->toHaveCount(1);
    });

    it('refuses a change to a room the project does not have', function (Closure $change): void {
        expectChangeRefused(fn (): Project => $change(planWithLivingRoom()), RoomNotFound::class);
    })->with([
        'read' => [fn (Project $plan): Project => $plan->withRoom($plan->room('Kitchen'))],
        'move' => [fn (Project $plan): Project => $plan->withRoomPlacedOn('Kitchen', Footprint::of(cm(0), cm(0), cm(1), cm(1)))],
        'rename' => [fn (Project $plan): Project => $plan->withRoomRenamed('Kitchen', 'Pantry')],
        'retype' => [fn (Project $plan): Project => $plan->withRoomTyped('Kitchen', RoomType::Pantry)],
        'remove' => [fn (Project $plan): Project => $plan->withoutRoom('Kitchen')],
        'frame' => [fn (Project $plan): Project => $plan->withFrame('Kitchen', Frame::of(FrameKind::Door, Wall::Top, cm(0), cm(80)))],
        'point' => [fn (Project $plan): Project => $plan->withPoint(
            'Kitchen',
            new ElectricalPoint(ElectricalPointKind::Switch, cm(0), cm(0)),
        )],
    ]);
});

describe('a frame sits on a wall of its room and fits in it', function (): void {
    it('accepts a frame from one end of a wall to the other', function (Wall $wall, int $width): void {
        $plan = planWithLivingRoom()->withFrame('Living room', Frame::of(FrameKind::Window, $wall, cm(0), cm($width)));

        expect($plan->room('Living room')->frames[0]->wall)->toBe($wall);
    })->with([
        'top, 5 m' => [Wall::Top, 500],
        'bottom, 5 m' => [Wall::Bottom, 500],
        'left, 4 m' => [Wall::Left, 400],
        'right, 4 m' => [Wall::Right, 400],
    ]);

    it('refuses a frame that starts before its wall or ends beyond it', function (Wall $wall, int $offset, int $width): void {
        expectChangeRefused(
            fn (): Project => planWithLivingRoom()->withFrame('Living room', Frame::of(FrameKind::Door, $wall, cm($offset), cm($width))),
            FrameDoesNotFit::class,
        );
    })->with([
        'before the top wall' => [Wall::Top, -1, 90],
        'beyond the top wall by 1 cm' => [Wall::Top, 411, 90],
        'beyond the bottom wall' => [Wall::Bottom, 450, 90],
        'beyond the left wall by 1 cm' => [Wall::Left, 311, 90],
        'longer than the right wall' => [Wall::Right, 0, 401],
    ]);

    it('refuses a frame without width', function (int $width): void {
        expect(fn (): Frame => Frame::of(FrameKind::Door, Wall::Top, cm(0), cm($width)))
            ->toThrow(function (InvalidProjectData $error): void {
                expect($error->field)->toBe(ProjectField::FrameWidth);
            });
    })->with([0, -80]);
});

describe('a point lies inside its room', function (): void {
    it('accepts a point inside the room, on a wall or in a corner', function (int $fromLeft, int $fromTop): void {
        $plan = planWithLivingRoom()
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::GeneralPurposeOutlet, cm($fromLeft), cm($fromTop)));

        expect($plan->room('Living room')->points)->toHaveCount(1);
    })->with([
        'in the middle' => [250, 200],
        'on the left wall' => [0, 200],
        'on the bottom wall' => [250, 400],
        'in the bottom-right corner' => [500, 400],
    ]);

    it('refuses a point outside its room, even by 1 cm', function (int $fromLeft, int $fromTop): void {
        expectChangeRefused(
            fn (): Project => planWithLivingRoom()
                ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::Switch, cm($fromLeft), cm($fromTop))),
            PointOutsideRoom::class,
        );
    })->with([
        'left of the room' => [-1, 200],
        'above the room' => [250, -1],
        'right of the room' => [501, 200],
        'below the room' => [250, 401],
    ]);
});

describe('moving and removing frames and points', function (): void {
    /**
     * Creates the living room with a door on its top wall and a window on its left wall, a light point and a switch.
     */
    function furnishedLivingRoom(): Project
    {
        return planWithLivingRoom()
            ->withFrame('Living room', Frame::of(FrameKind::Door, Wall::Top, cm(200), cm(90)))
            ->withFrame('Living room', Frame::of(FrameKind::Window, Wall::Left, cm(100), cm(150)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::LightPoint, cm(250), cm(200)))
            ->withPoint('Living room', new ElectricalPoint(ElectricalPointKind::Switch, cm(300), cm(0)));
    }

    it('moves a frame to another wall, keeping its kind, its width and its position', function (): void {
        $frames = furnishedLivingRoom()->withFrameMoved('Living room', 0, Wall::Bottom, cm(410))->room('Living room')->frames;

        expect($frames)->toHaveCount(2)
            ->and([$frames[0]->kind, $frames[0]->wall])->toBe([FrameKind::Door, Wall::Bottom])
            ->and($frames[0]->offset->isEqualTo(cm(410)))->toBeTrue()
            ->and($frames[0]->width->isEqualTo(cm(90)))->toBeTrue()
            ->and($frames[1]->kind)->toBe(FrameKind::Window);
    });

    it('removes a frame, the ones after it moving one position up', function (): void {
        $frames = furnishedLivingRoom()->withoutFrame('Living room', 0)->room('Living room')->frames;

        expect($frames)->toHaveCount(1)->and($frames[0]->kind)->toBe(FrameKind::Window);
    });

    it('moves a point, keeping its kind, and removes one', function (): void {
        $points = furnishedLivingRoom()
            ->withPointMoved('Living room', 1, cm(500), cm(400))
            ->withoutPoint('Living room', 0)
            ->room('Living room')->points;

        expect($points)->toHaveCount(1)
            ->and($points[0]->kind)->toBe(ElectricalPointKind::Switch)
            ->and($points[0]->fromLeft->isEqualTo(cm(500)))->toBeTrue()
            ->and($points[0]->fromTop->isEqualTo(cm(400)))->toBeTrue();
    });

    it('refuses a move that leaves the room and a position nothing is at', function (Closure $change, string $error): void {
        expectChangeRefused(static fn (): Project => $change(furnishedLivingRoom()), $error);
    })->with([
        'frame beyond its new wall' => [
            static fn (Project $p): Project => $p->withFrameMoved('Living room', 0, Wall::Left, cm(350)),
            FrameDoesNotFit::class,
        ],
        'frame before its wall' => [
            static fn (Project $p): Project => $p->withFrameMoved('Living room', 1, Wall::Top, cm(-1)),
            FrameDoesNotFit::class,
        ],
        'no frame to move' => [
            static fn (Project $p): Project => $p->withFrameMoved('Living room', 2, Wall::Top, cm(0)),
            FrameNotFound::class,
        ],
        'no frame to remove' => [
            static fn (Project $p): Project => $p->withoutFrame('Living room', -1),
            FrameNotFound::class,
        ],
        'point out of the room' => [
            static fn (Project $p): Project => $p->withPointMoved('Living room', 0, cm(501), cm(0)),
            PointOutsideRoom::class,
        ],
        'no point to move' => [
            static fn (Project $p): Project => $p->withPointMoved('Living room', 2, cm(0), cm(0)),
            PointNotFound::class,
        ],
        'no point to remove' => [
            static fn (Project $p): Project => $p->withoutPoint('Living room', 5),
            PointNotFound::class,
        ],
        'no such room' => [
            static fn (Project $p): Project => $p->withoutPoint('Kitchen', 0),
            RoomNotFound::class,
        ],
    ]);
});
