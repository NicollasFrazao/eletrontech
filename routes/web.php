<?php

declare(strict_types=1);

use App\Http\Controllers\Account\EmailVerificationController;
use App\Http\Controllers\Account\PasswordResetController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ProfileImageController;
use App\Http\Controllers\Account\RegistrationController;
use App\Http\Controllers\Account\SessionController;
use App\Http\Controllers\Agenda\EventController;
use App\Http\Controllers\Feedback\FeedbackController;
use App\Http\Controllers\Files\FileController;
use App\Http\Controllers\Files\FolderController;
use App\Http\Controllers\InstallableApp\ManifestController;
use App\Http\Controllers\Project\FrameController;
use App\Http\Controllers\Project\PointController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\Project\ProjectPageController;
use App\Http\Controllers\Project\RoomController;
use App\Http\Controllers\Shop\LicenceController;
use App\Http\Controllers\Shop\PurchaseController;
use App\Http\Controllers\Shop\ShopController;
use App\Http\Controllers\Tools\CalculatorController;
use App\Http\Controllers\Tools\UnitConverterController;
use App\Providers\LicensingServiceProvider;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// About (E9, #113): what EletronTech is, its version (from `config('app.version')`) and its authorship.
Route::view('/about', 'about')->name('about');

// The installable app (E9, #101): the manifest a phone reads to install it, and the page the service worker shows
// when there is no network. The worker itself is the static `public/sw.js`, so that its scope is the whole site.
Route::get('/manifest.webmanifest', [ManifestController::class, 'show'])->name('manifest');
Route::view('/offline', 'offline')->name('offline');

// Tools (E1 to E3). The forms and the list are open; using a tool needs a licence that covers it (E5).
Route::get('/tools/unit-converter', [UnitConverterController::class, 'show'])->name('tools.unit-converter');
Route::get('/tools/calculators', [CalculatorController::class, 'index'])->name('tools.calculators');
Route::get('/tools/calculators/{calculator}', [CalculatorController::class, 'show'])->name('tools.calculators.show');

Route::middleware(['auth', 'verified'])->group(function (): void {
    // A computation is named by its result (api-conventions, "Actions without verbs"): it stores nothing and
    // answers 200 with the page.
    Route::post('/tools/unit-converter/conversions', [UnitConverterController::class, 'convert'])
        ->middleware('can:'.LicensingServiceProvider::USE_TOOL.",'".UnitConverterController::TOOL."'")
        ->name('tools.unit-converter.conversions.store');
    Route::post('/tools/calculators/{calculator}/results', [CalculatorController::class, 'calculate'])
        ->middleware('can:'.LicensingServiceProvider::USE_TOOL.',calculator')
        ->name('tools.calculators.results.store');
});

// Accounts (E4): sign-up, sign-in, email confirmation, password recovery and the profile. The authentication routes
// keep the paths Laravel names them by (ADR 0015).
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'verified'])->prefix('profile')->group(function (): void {
    Route::get('/', [ProfileController::class, 'show'])->name('profile');
    Route::put('/details', [ProfileController::class, 'updateDetails'])->name('profile.details');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/preferences', [ProfileController::class, 'updatePreferences'])->name('profile.preferences');
    Route::delete('/', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/images/{kind}', [ProfileImageController::class, 'update'])
        ->middleware('throttle:12,1')
        ->name('profile.images.update');
    Route::get('/images/{kind}', [ProfileImageController::class, 'show'])->name('profile.images.show');
});

// The shop and the licence (E5): packages are bought with the password; nothing is charged.
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/licence', [LicenceController::class, 'show'])->name('licence');
    Route::get('/shop', [ShopController::class, 'index'])->name('shop');
    Route::get('/shop/packages/{package}', [ShopController::class, 'show'])->whereNumber('package')->name('shop.package');
    Route::get('/shop/custom', [ShopController::class, 'custom'])->name('shop.custom');
    Route::post('/shop/purchases', [PurchaseController::class, 'store'])->middleware('throttle:6,1')->name('shop.purchases');
});

// Events and the file manager (E7): each person's own; another person's are not found.
Route::middleware(['auth', 'verified'])->group(function (): void {
    // The collection is the events; `?format=pdf|txt` downloads them as a document.
    Route::permanentRedirect('/agenda', '/agenda/events');
    Route::get('/agenda/events', [EventController::class, 'index'])->middleware('throttle:60,1')->name('agenda.events.index');
    Route::post('/agenda/events', [EventController::class, 'store'])->name('agenda.events.store');
    Route::get('/agenda/events/{event}/edit', [EventController::class, 'edit'])->whereNumber('event')->name('agenda.events.edit');
    Route::put('/agenda/events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('agenda.events.update');
    Route::delete('/agenda/events/{event}', [EventController::class, 'destroy'])->whereNumber('event')->name('agenda.events.destroy');

    Route::get('/files', [FolderController::class, 'show'])->name('files.root');
    Route::get('/files/folders/{folder}', [FolderController::class, 'show'])->whereNumber('folder')->name('files.folder');
    Route::post('/files/folders', [FolderController::class, 'store'])->name('files.folders.store');
    Route::get('/files/folders/{folder}/archive', [FolderController::class, 'archive'])
        ->whereNumber('folder')
        ->name('files.folders.archive');
    Route::delete('/files/folders/{folder}', [FolderController::class, 'destroy'])->whereNumber('folder')->name('files.folders.destroy');
    Route::post('/files', [FileController::class, 'store'])->middleware('throttle:30,1')->name('files.store');
    Route::get('/files/{file}', [FileController::class, 'show'])->whereNumber('file')->name('files.show');
    Route::get('/files/{file}/content', [FileController::class, 'content'])->whereNumber('file')->name('files.content');
    Route::delete('/files/{file}', [FileController::class, 'destroy'])->whereNumber('file')->name('files.destroy');
});

// Feedback (E9, #63): kept with the account and the date, and read by the administrators in the admin panel.
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/feedback', [FeedbackController::class, 'create'])->name('feedback');
    Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:6,1')->name('feedback.store');
});

// The floor-plan editor's pages (E6, #119): the person's projects with the form that creates one, and the editor
// that draws a saved plan with Konva.js (ADR 0014). Another person's project is not found.
Route::middleware(['auth', 'verified'])->prefix('/projects')->name('projects.')->group(function (): void {
    Route::get('/', [ProjectPageController::class, 'index'])->name('index');
    Route::post('/', [ProjectPageController::class, 'store'])->name('store');
    Route::get('/{project}/editor', [ProjectPageController::class, 'editor'])->whereNumber('project')->name('editor');
});

// The floor-plan editor's JSON API (E6, #104): a project with every element, and one route per change. A change
// the project refuses answers 422 with the rule; another person's project is not found. A room is named by its
// name, a door, window or point by its position in the room, from 0.
Route::middleware(['auth', 'verified'])
    ->prefix('/projects/{project}')
    ->whereNumber('project')
    ->name('projects.')
    ->group(function (): void {
        Route::get('/', [ProjectController::class, 'show'])->name('show');
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
        Route::post('/rooms/{room}/frames', [FrameController::class, 'store'])->name('frames.store');
        Route::put('/rooms/{room}/frames/{position}', [FrameController::class, 'update'])
            ->whereNumber('position')
            ->name('frames.update');
        Route::delete('/rooms/{room}/frames/{position}', [FrameController::class, 'destroy'])
            ->whereNumber('position')
            ->name('frames.destroy');
        Route::post('/rooms/{room}/points', [PointController::class, 'store'])->name('points.store');
        Route::put('/rooms/{room}/points/{position}', [PointController::class, 'update'])
            ->whereNumber('position')
            ->name('points.update');
        Route::delete('/rooms/{room}/points/{position}', [PointController::class, 'destroy'])
            ->whereNumber('position')
            ->name('points.destroy');
    });
