<?php

declare(strict_types=1);

use App\Application\Project\ManageProjects;
use App\Application\Project\ProjectInput;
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
use Illuminate\Support\Facades\DB;
use Tests\Support\Account\SignedUp;
use Tests\Support\Project\ProjectKit;

/*
 * E6 (#119, #134): the list of a person's projects with the form that creates one, and the editor that draws a saved
 * plan. The editor's script is a Vite asset, which CI does not build, so the pages are rendered without Vite.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->ana = SignedUp::verified();
    $this->project = ProjectKit::house(app(ProjectRepository::class), new AccountId($this->ana->id));
});

/**
 * Lists both pages, for a project id.
 *
 * @return array<string, Closure(int): string>
 */
function projectPages(): array
{
    return [
        'the list' => fn (int $project): string => '/projects',
        'the editor' => fn (int $project): string => "/projects/{$project}/editor",
    ];
}

it('sends a guest to sign in', function (Closure $uri): void {
    $this->get($uri($this->project))->assertRedirect('/login');
})->with(projectPages());

it('sends an unverified account to verify its email', function (Closure $uri): void {
    $this->actingAs(SignedUp::unverified('bruno@example.com', '111.444.777-35'))
        ->get($uri($this->project))
        ->assertRedirect('/email/verify');
})->with(projectPages());

it("lists only the owner's projects, each with a link to its editor", function (): void {
    $bruno = SignedUp::verified('bruno@example.com', '111.444.777-35');
    app(ManageProjects::class)->create(new AccountId($bruno->id), new ProjectInput('Cabin', '300', '200'));

    $this->actingAs($this->ana)->get('/projects')
        ->assertOk()
        ->assertSee('<strong>House</strong>', false)
        ->assertSee('href="'.route('projects.editor', $this->project).'"', false)
        ->assertDontSee('Cabin')
        ->assertDontSee('You have no projects yet.');
});

it("shows on each project's line the totals of its rooms' results, or that it has no rooms (#135)", function (): void {
    app(ManageProjects::class)->create(new AccountId($this->ana->id), new ProjectInput('Shed', '300', '200'));

    // The house's rooms: a 5 m by 4 m living room and kitchen, and a 2.505 m by 4 m bathroom.
    $this->actingAs($this->ana)->get('/projects')
        ->assertOk()
        ->assertSeeText('3 rooms: floor area 50.02 m², perimeter 49.01 m, ')
        ->assertSeeText('minimum general-purpose outlets 11 (3100 VA), minimum lighting load 720 VA')
        ->assertSeeInOrder(['<strong>House</strong>', '3 rooms', '<strong>Shed</strong>', 'No rooms yet'], false);
});

it('says so when the person has no projects', function (): void {
    $this->actingAs(SignedUp::verified('bruno@example.com', '111.444.777-35'))->get('/projects')
        ->assertOk()
        ->assertSee('You have no projects yet.');
});

it('links the list from the home page of a signed-in person', function (): void {
    $this->actingAs($this->ana)->get('/')->assertOk()->assertSee('href="'.route('projects.index').'"', false);
});

it('creates a project with its dimensions and opens its editor', function (): void {
    $response = $this->actingAs($this->ana)->post('/projects', ['name' => 'Flat', 'plan_width' => '650.5', 'plan_depth' => '420']);

    $id = DB::table('projects')->where('name', 'Flat')->value('id');
    $response->assertRedirect("/projects/{$id}/editor")->assertSessionHas('status', 'Project created.');

    $this->actingAs($this->ana)->getJson("/projects/{$id}")
        ->assertOk()
        ->assertJsonPath('data.plan', ['width' => '650.5', 'depth' => '420'])
        ->assertJsonPath('data.rooms', []);
});

it('shows a refused field on that field, keeps the input and stores nothing', function (
    array $input,
    string $field,
    string $message,
): void {
    $sent = [...['name' => 'Flat', 'plan_width' => '650', 'plan_depth' => '420'], ...$input];

    $this->actingAs($this->ana)
        ->from('/projects')
        ->post('/projects', $sent)
        ->assertRedirect('/projects')
        ->assertSessionHasErrors([$field => $message]);

    $this->actingAs($this->ana)
        ->from('/projects')
        ->followingRedirects()
        ->post('/projects', $sent)
        ->assertOk()
        ->assertSee('aria-invalid="true" aria-describedby="'.$field.'-error"', false)
        ->assertSee('<p class="error" id="'.$field.'-error">'.e($message).'</p>', false)
        ->assertSee('value="'.e($sent['name']).'"', false)
        ->assertSee('value="'.e($sent['plan_width']).'"', false)
        ->assertSee('value="'.e($sent['plan_depth']).'"', false);

    expect(DB::table('projects')->count())->toBe(1);
})->with([
    'a name too long' => [['name' => str_repeat('a', 101)], 'name', 'Type a project name of up to 100 characters.'],
    'a width of zero' => [['plan_width' => '0'], 'plan_width', 'Type the width of the plan in centimetres, greater than zero.'],
    'a negative width' => [['plan_width' => '-5'], 'plan_width', 'Type the width of the plan in centimetres, greater than zero.'],
    'a depth not a number' => [['plan_depth' => 'deep'], 'plan_depth', 'Type the depth of the plan in centimetres, greater than zero.'],
    'no name' => [['name' => ''], 'name', 'The name field is required.'],
]);

it('draws the saved plan for the owner, with a legend and a text outline', function (): void {
    $this->actingAs($this->ana)->get("/projects/{$this->project}/editor")
        ->assertOk()
        ->assertSee('<h1>House</h1>', false)
        ->assertSee('<main class="wide">', false)
        ->assertSee('data-project-url="'.route('projects.show', $this->project).'"', false)
        ->assertSee('Plan of 1000 cm by 800 cm.')
        ->assertSeeInOrder(['Legend', 'Door', 'Window', 'General-purpose outlet', 'Specific-purpose outlet', 'Switch', 'Light point'])
        ->assertSeeInOrder([
            'Living room (Living room): 500 cm by 400 cm, 0 cm from the left and 0 cm from the top of the plan.',
            'Door on the top wall, 90 cm wide, starting 200 cm along it.',
            'Window on the left wall, 150 cm wide, starting 100 cm along it.',
            'Light point, 250 cm from the left wall and 200 cm from the top wall.',
            'Switch, 300 cm from the left wall and 0 cm from the top wall.',
            'Kitchen (Kitchen): 500 cm by 400 cm, 500 cm from the left and 0 cm from the top of the plan.',
            'No doors or windows.',
            'Specific-purpose outlet, 500 cm from the left wall and 400 cm from the top wall.',
            'Bathroom (Bathroom): 250.5 cm by 400 cm, 0 cm from the left and 400 cm from the top of the plan.',
            'Window on the bottom wall, 60 cm wide, starting 100 cm along it.',
            'No electrical points.',
        ]);
});

it("shows each room's area, perimeter, outlets and lighting load, with the panel for the selected room", function (): void {
    $this->actingAs($this->ana)->get("/projects/{$this->project}/editor")
        ->assertOk()
        ->assertSeeInOrder([
            '<h3 id="room-results-heading">Results of the room</h3>',
            '<p id="room-results-name" role="status">Select a room, or a door, window or point in it, to see its results.</p>',
            '<dl id="room-results-values"></dl>',
        ], false)
        ->assertSeeInOrder([
            'Living room (Living room)',
            'Results: floor area 20 m², perimeter 18 m, minimum general-purpose outlets 4 (400 VA), minimum lighting load 280 VA.',
            'Kitchen (Kitchen)',
            'Results: floor area 20 m², perimeter 18 m, minimum general-purpose outlets 6 (2100 VA), minimum lighting load 280 VA.',
            'Bathroom (Bathroom)',
            'Results: floor area 10.02 m², perimeter 13.01 m, minimum general-purpose outlets 1 (600 VA), minimum lighting load 160 VA.',
        ])
        ->assertSee('"results":{"heading":"Results of the room",', false)
        ->assertSee('"lighting_load":"Minimum lighting load"', false);
});

it('marks a result that rounding changed as approximate', function (): void {
    $third = Length::fromMetres(BigRational::of('1/3'));
    $shed = Project::start('Shed', new AccountId($this->ana->id), PlanSize::of(Length::fromMetres(2), Length::fromMetres(1)))
        ->withRoom(Room::named('Store', RoomType::Pantry, Footprint::of(
            Length::zero(),
            Length::zero(),
            $third,
            Length::fromMetres('0.5'),
        )));
    $id = app(ProjectRepository::class)->add($shed)->value;

    $this->actingAs($this->ana)->get("/projects/{$id}/editor")
        ->assertOk()
        ->assertSee('Results: floor area ≈ 0.166666666667 m², perimeter ≈ 1.66666666667 m,');
});

it('gives the owner the editing controls, each labelled, and lists the keyboard shortcuts', function (): void {
    $this->actingAs($this->ana)->get("/projects/{$this->project}/editor")
        ->assertOk()
        ->assertSee('<meta name="csrf-token" content="', false)
        ->assertSee('<div id="plan" class="plan" tabindex="0" role="application"', false)
        ->assertSee('aria-label="Floor plan editor. Tab selects the next element, the arrow keys move it."', false)
        ->assertSee('aria-describedby="plan-selection plan-shortcuts"', false)
        ->assertSee('<p id="plan-alert" class="error" role="alert"></p>', false)
        ->assertSee('<p id="plan-selection" role="status">Nothing selected.</p>', false)
        ->assertSee('<button type="button" id="plan-undo" disabled>Undo</button>', false)
        ->assertSee('<button type="button" id="plan-redo" disabled>Redo</button>', false)
        ->assertSee('<button type="button" id="plan-remove" disabled>Remove the selected element</button>', false)
        ->assertSeeInOrder([
            'Add a room', 'for="room-name">Room name', 'for="room-type">Room type',
            'for="room-left">Distance from the left of the plan (cm)',
            'for="room-top">Distance from the top of the plan (cm)', 'for="room-width">Room width (cm)',
            'for="room-depth">Room depth (cm)', 'Add the room',
            'Change a room', 'for="edit-room-name">Room to change', 'for="edit-room-type">Room type', 'Change the room type',
            'Add a door or window', 'for="frame-room">Room of the door or window', 'for="frame-kind">Door or window',
            'for="frame-wall">Wall', 'for="frame-offset">Distance along the wall (cm)',
            'for="frame-width">Width of the door or window (cm)', 'Add the door or window',
            'Add an electrical point', 'for="point-room">Room of the point', 'for="point-kind">Kind of point',
            'for="point-left">Distance from the left wall of the room (cm)',
            'for="point-top">Distance from the top wall of the room (cm)', 'Add the point',
        ], false)
        ->assertSee('<option value="Living room">Living room</option>', false)
        ->assertSee('<option value="light_point">Light point</option>', false)
        ->assertSeeInOrder([
            '<select id="room-type" name="type">', '<option value="service_area">Service area</option>',
            '<option value="living_room">Living room</option>', '<option value="veranda">Veranda</option>', '</select>',
            '<select id="edit-room-type" name="type">', '<option value="living_room" selected>Living room</option>',
        ], false)
        ->assertSeeInOrder([
            'Keyboard shortcuts',
            'Tab and Shift+Tab, on the plan: select the next or the previous element.',
            'Arrow keys: move the selected element by 10 cm',
            'Delete: remove the selected element.',
            'Escape: clear the selection.',
            'Ctrl+Z: undo the last change.',
            'Ctrl+Shift+Z or Ctrl+Y: redo the last undone change.',
        ])
        ->assertSee('<ul id="plan-outline">', false)
        ->assertSee('"element_frame":":kind on the :wall wall of :room"', false)
        ->assertSee('"room_types":{"service_area":"Service area",', false);
});

it('says so when the plan has no rooms yet', function (): void {
    $this->actingAs($this->ana)->post('/projects', ['name' => 'Flat', 'plan_width' => '600', 'plan_depth' => '400']);
    $id = DB::table('projects')->where('name', 'Flat')->value('id');

    $this->actingAs($this->ana)->get("/projects/{$id}/editor")->assertOk()->assertSee('The plan has no rooms yet.');
});

it("answers 404 for another person's project, or a missing one", function (Closure $id): void {
    $this->actingAs(SignedUp::verified('bruno@example.com', '111.444.777-35'))
        ->get('/projects/'.$id($this->project).'/editor')
        ->assertNotFound();
})->with([
    "another person's" => fn (int $project): int => $project,
    'a missing one' => fn (int $project): int => $project + 1,
    'the id 0' => fn (int $project): int => 0,
]);
