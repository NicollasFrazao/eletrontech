<?php

declare(strict_types=1);

use App\Domain\Account\AccountId;
use App\Domain\Calculator\Electrical\RoomType;
use App\Domain\Project\Footprint;
use App\Domain\Project\PlanSize;
use App\Domain\Project\Project;
use App\Domain\Project\ProjectRepository;
use App\Domain\Project\Room;
use App\Domain\Quantity\Length;
use Brick\Math\BigRational;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Account\SignedUp;
use Tests\Support\Project\ProjectKit;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->ana = SignedUp::verified();
    $this->project = ProjectKit::house(app(ProjectRepository::class), new AccountId($this->ana->id));
    $this->opened = fn (): array => $this->actingAs($this->ana)->getJson("/projects/{$this->project}")->assertOk()->json('data');
});

/**
 * Returns the fields of a new room of 1 cm by 1 cm in the free corner of the house, with some of them changed.
 *
 * @param  array<string, string>  $changed
 *
 * @return array<string, string>
 */
function newRoom(array $changed = []): array
{
    $room = ['room_name' => 'Bedroom', 'room_type' => 'bedroom', 'room_left' => '500', 'room_top' => '400', 'room_width' => '1'];

    return [...$room, 'room_depth' => '1', ...$changed];
}

/**
 * Lists every change route, with a change the house accepts.
 *
 * @return array<string, array{string, string, array<string, string>}>
 */
function validChanges(): array
{
    $room = ['room_left' => '500', 'room_top' => '400', 'room_width' => '500', 'room_depth' => '400'];
    $frame = ['kind' => 'door', 'wall' => 'left', 'frame_offset' => '100', 'frame_width' => '80'];

    return [
        'add a room' => ['POST', '/rooms', ['room_name' => 'Bedroom', 'room_type' => 'bedroom', ...$room]],
        'move a room' => ['PUT', '/rooms/Bathroom', [...$room, 'room_left' => '0', 'room_width' => '300']],
        'retype a room' => ['PUT', '/rooms/Kitchen', ['room_type' => 'pantry']],
        'remove a room' => ['DELETE', '/rooms/Kitchen', []],
        'add a frame' => ['POST', '/rooms/Kitchen/frames', $frame],
        'move a frame' => ['PUT', '/rooms/Living%20room/frames/1', ['wall' => 'bottom', 'frame_offset' => '0']],
        'remove a frame' => ['DELETE', '/rooms/Living%20room/frames/0', []],
        'add a point' => ['POST', '/rooms/Bathroom/points', ['kind' => 'switch', 'point_left' => '0', 'point_top' => '200']],
        'move a point' => ['PUT', '/rooms/Living%20room/points/0', ['point_left' => '10.25', 'point_top' => '0']],
        'remove a point' => ['DELETE', '/rooms/Kitchen/points/0', []],
    ];
}

it('returns the project with every element, each measure in centimetres', function (): void {
    $this->actingAs($this->ana)->getJson("/projects/{$this->project}")
        ->assertOk()
        ->assertJsonPath('data.id', $this->project)
        ->assertJsonPath('data.name', 'House')
        ->assertJsonPath('data.plan', ['width' => '1000', 'depth' => '800'])
        ->assertJsonCount(3, 'data.rooms')
        ->assertJsonPath('data.rooms.2', [
            'name' => 'Bathroom',
            'type' => 'bathroom',
            'left' => '0',
            'top' => '400',
            'width' => '250.5',
            'depth' => '400',
            'frames' => [['position' => 0, 'kind' => 'window', 'wall' => 'bottom', 'offset' => '100', 'width' => '60']],
            'points' => [],
            'results' => [
                'area' => ['value' => '10.02', 'unit' => 'm²', 'is_exact' => true],
                'perimeter' => ['value' => '13.01', 'unit' => 'm', 'is_exact' => true],
                'outlets' => ['value' => '1', 'unit' => null, 'is_exact' => true],
                'outlet_load' => ['value' => '600', 'unit' => 'VA', 'is_exact' => true],
                'lighting_load' => ['value' => '160', 'unit' => 'VA', 'is_exact' => true],
            ],
        ])
        ->assertJsonPath('data.rooms.0.frames.1', [
            'position' => 1, 'kind' => 'window', 'wall' => 'left', 'offset' => '100', 'width' => '150',
        ])
        ->assertJsonPath('data.rooms.0.points.1', ['position' => 1, 'kind' => 'switch', 'from_left' => '300', 'from_top' => '0']);
});

it("carries each room's area, perimeter, outlets and lighting load, as the calculators give them", function (): void {
    $this->actingAs($this->ana)->getJson("/projects/{$this->project}")
        ->assertOk()
        ->assertJsonPath('data.rooms.1.results', [
            'area' => ['value' => '20', 'unit' => 'm²', 'is_exact' => true],
            'perimeter' => ['value' => '18', 'unit' => 'm', 'is_exact' => true],
            'outlets' => ['value' => '6', 'unit' => null, 'is_exact' => true],
            'outlet_load' => ['value' => '2100', 'unit' => 'VA', 'is_exact' => true],
            'lighting_load' => ['value' => '280', 'unit' => 'VA', 'is_exact' => true],
        ]);

    $this->actingAs($this->ana)
        ->putJson("/projects/{$this->project}/rooms/Kitchen", ['room_type' => 'bedroom'])
        ->assertSuccessful();

    $this->actingAs($this->ana)->getJson("/projects/{$this->project}")
        ->assertJsonPath('data.rooms.1.results.outlets.value', '4')
        ->assertJsonPath('data.rooms.1.results.outlet_load.value', '400');
});

it('rounds to four decimal places a measure that has no exact decimal form', function (): void {
    $third = Length::fromMetres(BigRational::of('1/3'));
    $project = Project::start('Shed', new AccountId($this->ana->id), PlanSize::of(Length::fromMetres(2), Length::fromMetres(1)))
        ->withRoom(Room::named('Store', RoomType::Pantry, Footprint::of(
            Length::zero(),
            Length::zero(),
            $third,
            Length::fromMetres('0.5'),
        )));
    $id = app(ProjectRepository::class)->add($project)->value;

    $this->actingAs($this->ana)->getJson("/projects/{$id}")
        ->assertOk()
        ->assertJsonPath('data.rooms.0.width', '33.3333')
        ->assertJsonPath('data.rooms.0.depth', '50')
        ->assertJsonPath('data.rooms.0.results.perimeter', ['value' => '1.66666666667', 'unit' => 'm', 'is_exact' => false]);
});

it('makes every change of the editor', function (
    string $method,
    string $path,
    array $payload,
    int $status,
    string $read,
    mixed $value,
): void {
    $this->actingAs($this->ana)->json($method, "/projects/{$this->project}{$path}", $payload)->assertNoContent($status);

    expect(data_get(($this->opened)(), $read))->toBe($value);
})->with([
    'add a room' => [...validChanges()['add a room'], 201, 'rooms.3', [
        'name' => 'Bedroom', 'type' => 'bedroom', 'left' => '500', 'top' => '400', 'width' => '500', 'depth' => '400',
        'frames' => [], 'points' => [], 'results' => [
            'area' => ['value' => '20', 'unit' => 'm²', 'is_exact' => true],
            'perimeter' => ['value' => '18', 'unit' => 'm', 'is_exact' => true],
            'outlets' => ['value' => '4', 'unit' => null, 'is_exact' => true],
            'outlet_load' => ['value' => '400', 'unit' => 'VA', 'is_exact' => true],
            'lighting_load' => ['value' => '280', 'unit' => 'VA', 'is_exact' => true],
        ],
    ]],
    'move a room' => [...validChanges()['move a room'], 204, 'rooms.2.width', '300'],
    'retype a room' => [...validChanges()['retype a room'], 204, 'rooms.*.type', ['living_room', 'pantry', 'bathroom']],
    'remove a room' => [...validChanges()['remove a room'], 204, 'rooms.*.name', ['Living room', 'Bathroom']],
    'add a frame' => [...validChanges()['add a frame'], 201, 'rooms.1.frames', [
        ['position' => 0, 'kind' => 'door', 'wall' => 'left', 'offset' => '100', 'width' => '80'],
    ]],
    'move a frame' => [...validChanges()['move a frame'], 204, 'rooms.0.frames.1', [
        'position' => 1, 'kind' => 'window', 'wall' => 'bottom', 'offset' => '0', 'width' => '150',
    ]],
    'remove a frame' => [...validChanges()['remove a frame'], 204, 'rooms.0.frames', [
        ['position' => 0, 'kind' => 'window', 'wall' => 'left', 'offset' => '100', 'width' => '150'],
    ]],
    'add a point' => [...validChanges()['add a point'], 201, 'rooms.2.points', [
        ['position' => 0, 'kind' => 'switch', 'from_left' => '0', 'from_top' => '200'],
    ]],
    'move a point' => [...validChanges()['move a point'], 204, 'rooms.0.points.0', [
        'position' => 0, 'kind' => 'light_point', 'from_left' => '10.25', 'from_top' => '0',
    ]],
    'remove a point' => [...validChanges()['remove a point'], 204, 'rooms.1.points', []],
]);

it('answers 422 with the broken rule on its field, and changes nothing', function (
    string $method,
    string $path,
    array $payload,
    string $field,
    string $message,
): void {
    $before = ($this->opened)();

    $this->actingAs($this->ana)->json($method, "/projects/{$this->project}{$path}", $payload)
        ->assertUnprocessable()
        ->assertJsonPath("errors.{$field}", [$message]);

    expect(($this->opened)())->toBe($before);
})->with([
    'a room over another' => [
        'POST', '/rooms', newRoom(['room_left' => '600', 'room_top' => '0', 'room_width' => '100', 'room_depth' => '100']),
        'room', 'The room overlaps another room; rooms may share a wall, not floor.',
    ],
    'a room name taken' => [
        'POST', '/rooms', newRoom(['room_name' => ' kitchen ']),
        'room_name', 'Another room of this project already has this name.',
    ],
    'a room name with a slash' => [
        'POST', '/rooms', newRoom(['room_name' => 'Bed/Bath']),
        'room_name', 'Type a room name of up to 50 characters, without a slash, and not a dot or two alone.',
    ],
    'a room named by two dots' => [
        'POST', '/rooms', newRoom(['room_name' => '..']),
        'room_name', 'Type a room name of up to 50 characters, without a slash, and not a dot or two alone.',
    ],
    'a room without width' => [
        'POST', '/rooms', newRoom(['room_width' => '0', 'room_depth' => '100']),
        'room_width', 'Type the width of the room in centimetres, greater than zero.',
    ],
    'a room of a type not in the list' => [
        'POST', '/rooms', newRoom(['room_name' => 'Hall', 'room_type' => 'hall']),
        'room_type', 'Choose one of the room types.',
    ],
    'a room retyped to a type not in the list' => [
        'PUT', '/rooms/Kitchen', ['room_type' => 'Kitchen'],
        'room_type', 'Choose one of the room types.',
    ],
    'a room beyond the plan' => [
        'PUT', '/rooms/Bathroom', ['room_left' => '0', 'room_top' => '400', 'room_width' => '250.5', 'room_depth' => '400.01'],
        'room', 'The room must lie inside the plan.',
    ],
    'a room that leaves its frame off a wall' => [
        'PUT', '/rooms/Bathroom', ['room_left' => '0', 'room_top' => '400', 'room_width' => '150', 'room_depth' => '400'],
        'frame', 'The door or window must start on its wall and end before the wall does.',
    ],
    'a frame beyond its wall' => [
        'POST', '/rooms/Living%20room/frames', ['kind' => 'door', 'wall' => 'top', 'frame_offset' => '450', 'frame_width' => '90'],
        'frame', 'The door or window must start on its wall and end before the wall does.',
    ],
    'a frame moved before its wall' => [
        'PUT', '/rooms/Living%20room/frames/0', ['wall' => 'top', 'frame_offset' => '-1'],
        'frame', 'The door or window must start on its wall and end before the wall does.',
    ],
    'a point outside its room' => [
        'POST', '/rooms/Bathroom/points', ['kind' => 'switch', 'point_left' => '300', 'point_top' => '0'],
        'point', 'The point must lie inside its room, or on one of its walls.',
    ],
    'a point moved to no number' => [
        'PUT', '/rooms/Living%20room/points/0', ['point_left' => 'abc', 'point_top' => '0'],
        'point_left', 'Type the distance from the left wall of the room in centimetres.',
    ],
]);

it('answers 422 to a change of the wrong shape, before the project sees it', function (
    string $method,
    string $path,
    array $payload,
    string $field,
): void {
    $this->actingAs($this->ana)->json($method, "/projects/{$this->project}{$path}", $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'a room without a name' => ['POST', '/rooms', ['room_left' => '0', 'room_top' => '0', 'room_width' => '1'], 'room_name'],
    'a room without a type' => [
        'POST', '/rooms', array_diff_key(newRoom(), ['room_type' => '']),
        'room_type',
    ],
    'a room changed with neither a type nor a footprint' => ['PUT', '/rooms/Kitchen', [], 'room_left'],
    'a room retyped and moved at once' => [
        'PUT', '/rooms/Kitchen', ['room_type' => 'pantry', 'room_left' => '500', 'room_top' => '0', 'room_width' => '400'],
        'room_type',
    ],
    'a frame on no wall' => ['POST', '/rooms/Kitchen/frames', ['kind' => 'door', 'wall' => 'ceiling', 'frame_offset' => '0'], 'wall'],
    'a point of no kind' => ['POST', '/rooms/Kitchen/points', ['kind' => 'socket', 'point_left' => '0', 'point_top' => '0'], 'kind'],
    'a point moved without a place' => ['PUT', '/rooms/Kitchen/points/0', [], 'point_top'],
]);

it('answers 404 for a room, frame or point the project lacks', function (string $method, string $path, array $payload): void {
    $this->actingAs($this->ana)->json($method, "/projects/{$this->project}{$path}", $payload)->assertNotFound();
})->with([
    'a room' => ['PUT', '/rooms/Garage', ['room_left' => '0', 'room_top' => '0', 'room_width' => '1', 'room_depth' => '1']],
    'a room to retype' => ['PUT', '/rooms/Garage', ['room_type' => 'garage']],
    'a frame' => ['DELETE', '/rooms/Kitchen/frames/0', []],
    'a point' => ['DELETE', '/rooms/Bathroom/points/9', []],
]);

it("answers 404 for another account's project, and changes nothing", function (string $method, string $path, array $payload): void {
    $before = ($this->opened)();
    $bruno = SignedUp::verified('bruno@example.com', '111.444.777-35');

    $this->actingAs($bruno)->json($method, "/projects/{$this->project}{$path}", $payload)->assertNotFound();

    expect(($this->opened)())->toBe($before);
})->with(['open the project' => ['GET', '', []], ...validChanges()]);

it('answers 404 for a project id no project can have', function (): void {
    $this->actingAs($this->ana)->getJson('/projects/0')->assertNotFound();
    $this->actingAs($this->ana)->deleteJson('/projects/0/rooms/Kitchen')->assertNotFound();
});

it('sends a guest to the login', function (string $method, string $path, array $payload): void {
    $this->call($method, "/projects/{$this->project}{$path}", $payload)->assertRedirect('/login');

    expect(($this->opened)()['rooms'])->toHaveCount(3);
})->with(['open the project' => ['GET', '', []], ...validChanges()]);
