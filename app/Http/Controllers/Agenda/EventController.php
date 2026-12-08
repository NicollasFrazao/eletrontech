<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agenda;

use App\Application\Agenda\ExportEvents;
use App\Application\Agenda\RecordEvent;
use App\Application\Agenda\ShowAgenda;
use App\Domain\Agenda\EventNotFound;
use App\Domain\Agenda\ExportFormat;
use App\Domain\Agenda\InvalidEvent;
use App\Http\Controllers\Account\SignedInAccount;
use App\Http\Controllers\Files\Attachment;
use App\Http\Requests\Agenda\EventRequest;
use DateTimeImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The signed-in person's events (the 2015 `Eventos.php`): a month, a search, adding, editing and deleting
 * one, and downloading them all as a document. Another person's event is not found.
 */
final readonly class EventController
{
    public function __construct(
        private ShowAgenda $agenda,
        private RecordEvent $record,
        private ExportEvents $export,
    ) {}

    /**
     * Shows the events of a month (`?month=YYYY-MM`, this month by default), or those a search finds; with
     * `?format=pdf|txt`, every event as a document to download.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the month is not "YYYY-MM" or the format is not one of the list.
     */
    public function index(Request $request): View|Response
    {
        $owner = SignedInAccount::id($request);

        if ($request->has('format')) {
            $format = ExportFormat::tryFrom($request->string('format')->toString()) ?? throw new NotFoundHttpException;

            return Attachment::of($this->export->handle($owner, $format));
        }

        $month = $request->string('month', Date::now()->format('Y-m'))->toString();
        $search = $request->string('search')->toString();

        try {
            $events = trim($search) === '' ? $this->agenda->month($owner, $month) : $this->agenda->search($owner, $search);
        } catch (InvalidArgumentException $invalidArgumentException) {
            throw new NotFoundHttpException($invalidArgumentException->getMessage(), $invalidArgumentException);
        }

        $first = new DateTimeImmutable($month.'-01');

        return view('agenda.index', [
            'events' => $events,
            'month' => $first,
            'previous' => $first->modify('-1 month')->format('Y-m'),
            'next' => $first->modify('+1 month')->format('Y-m'),
            'search' => $search,
        ]);
    }

    /**
     * Adds an event.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When a value is refused.
     */
    public function store(EventRequest $request): RedirectResponse
    {
        try {
            $this->record->add(SignedInAccount::id($request), $request->toInput());
        } catch (InvalidEvent $invalidEvent) {
            throw ValidationException::withMessages([$invalidEvent->field->value => __("agenda.errors.{$invalidEvent->field->value}")]);
        }

        return back()->with('status', __('agenda.status.added'));
    }

    /**
     * Shows the form to edit one event.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the event is not the person's.
     */
    public function edit(Request $request, int $event): View
    {
        try {
            return view('agenda.edit', ['event' => $this->agenda->event(SignedInAccount::id($request), $event)]);
        } catch (EventNotFound $eventNotFound) {
            throw new NotFoundHttpException($eventNotFound->getMessage(), $eventNotFound);
        }
    }

    /**
     * Saves new details for one event.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws ValidationException When a value is refused.
     * @throws NotFoundHttpException When the event is not the person's.
     */
    public function update(EventRequest $request, int $event): RedirectResponse
    {
        try {
            $this->record->update(SignedInAccount::id($request), $event, $request->toInput());
        } catch (InvalidEvent $error) {
            throw ValidationException::withMessages([$error->field->value => __("agenda.errors.{$error->field->value}")]);
        } catch (EventNotFound $error) {
            throw new NotFoundHttpException($error->getMessage(), $error);
        }

        return redirect()->route('agenda.events.index')->with('status', __('agenda.status.updated'));
    }

    /**
     * Deletes one event.
     *
     * @throws AuthenticationException When nobody is signed in.
     * @throws NotFoundHttpException When the event is not the person's.
     */
    public function destroy(Request $request, int $event): RedirectResponse
    {
        try {
            $this->record->delete(SignedInAccount::id($request), $event);
        } catch (EventNotFound $eventNotFound) {
            throw new NotFoundHttpException($eventNotFound->getMessage(), $eventNotFound);
        }

        return redirect()->route('agenda.events.index')->with('status', __('agenda.status.deleted'));
    }
}
