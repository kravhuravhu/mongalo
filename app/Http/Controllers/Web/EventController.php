<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\EventRegistrationConfirmation;
use Illuminate\Support\Facades\Log;
use RyanChandler\LaravelCloudflareTurnstile\Rules\Turnstile;
use App\Mail\AdminEventRegistration;
use App\Services\AdminNotificationService;
use App\Services\PhoneService;
use App\Services\EventBookingService;
use App\Services\NotificationAttemptTracker;

class EventController extends Controller
{
    protected CacheService $cacheService;
    protected AdminNotificationService $notificationService;
    protected PhoneService $phoneService;
    protected EventBookingService $bookingService;

    public function __construct(
        CacheService $cacheService,
        AdminNotificationService $notificationService,
        PhoneService $phoneService,
        EventBookingService $bookingService,
    ) {
        $this->cacheService        = $cacheService;
        $this->notificationService = $notificationService;
        $this->phoneService        = $phoneService;
        $this->bookingService      = $bookingService;
    }

    public function index()
    {
        return redirect()->route('community', [], 301);
    }

    public function show($slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();
        return redirect()->route('community', ['open' => $event->slug], 301);
    }

    public function register(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'name' => 'required|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|max:50',
            'occurrence_date' => 'nullable|date_format:Y-m-d',
            'cf-turnstile-response' => ['required', new Turnstile],
        ], [], [
            'cf-turnstile-response' => 'human verification',
        ]);

        $validatedPhone = $this->phoneService->validatePhone($request->phone);
        if (!$validatedPhone['valid']) {
            return response()->json([
                'success' => false,
                'message' => $validatedPhone['message'],
                'field' => 'phone',
                'errors' => [
                    'phone' => [$validatedPhone['message']],
                ],
            ], 422);
        }

        // The event lock covers the duplicate check, capacity count and insert.
        // Send email only after the transaction commits successfully.
        $booking = $this->bookingService->register(
            (int) $request->event_id,
            trim($request->input('name')),
            strtolower(trim($request->input('email'))),
            $validatedPhone['formatted'],
            $request->input('occurrence_date')
        );
        if (isset($booking['error'])) {
            return response()->json([
                'success' => false,
                'message' => $booking['error'],
                'existing' => $booking['existing'] ?? false,
            ], $booking['status']);
        }
        $event = $booking['event'];
        $registration = $booking['registration'];
        $occurrence = $booking['occurrence'];
        $isFree = $event->is_free ?? true;
        $amount = $event->price ?? 0;
        // ─── EVENT COPY CARRYING THE CHOSEN OCCURRENCE DATE ───
        $mailEvent = $event;
        if ($occurrence) {
            $mailEvent = $event->replicate();
            $mailEvent->id = $event->id;
            $mailEvent->date = Carbon::parse($occurrence);
        }
        // ─── CLEAR EVENT CACHE ───
        $event->clearModelCache('event');
        // The existing branded emails remain the only templates used.
        $confirmationEmailAccepted = false;
        try {
            app(NotificationAttemptTracker::class)->send(
                $registration->email, new EventRegistrationConfirmation($registration, $mailEvent),
                'event_confirmation', 'event_registration', $registration->id
            );
            $confirmationEmailAccepted = true;
        } catch (\Throwable) {
            Log::warning('Event confirmation email delivery failed', [
                'event_id' => $event->id,
                'registration_id' => $registration->registration_id,
            ]);
        }
        // ─── SEND ADMIN NOTIFICATION ───
        $this->notificationService->notifyNewEventRegistration($registration, $mailEvent);
        // ─── BUILD RESPONSE WITH REGISTRATION DATA ───
        $response = [
            'success' => true,
            'registration_id' => $registration->registration_id,
            'show_whatsapp' => true,
            'event_title' => $event->title,
            'event_description' => $event->description,
            'event_location' => $event->location,
            'event_date' => $occurrence ?: $event->date->format('Y-m-d'),
            'occurrence_date' => $occurrence,
            'event_time' => $event->time,
            'is_free' => $isFree,
            'confirmation_email_accepted' => $confirmationEmailAccepted,
            'message' => ($isFree
                ? 'Registration successful! You are registered for this event.'
                : 'Registration successful! Please complete payment using the details below.')
                . ($confirmationEmailAccepted ? '' : ' Email confirmation is unavailable. Save your registration reference.'),
            // ─── REGISTRATION DATA FOR LOCALSTORAGE ───
            'registration_data' => [
                'registration_id' => $registration->registration_id,
                'name' => $registration->name,
                'email' => $registration->email,
                'phone' => $registration->phone,
                'amount' => $amount,
                'payment_status' => $registration->payment_status,
                'is_free' => $isFree,
                'event_id' => $event->id,
                'occurrence_date' => $occurrence,
                'event_slug' => $event->slug,
                'expires_at' => now()->addHours(48)->toIso8601String(),
            ],
        ];
        if (!$isFree) {
            $response['amount'] = $amount;
            $response['banking_details'] = [
                'bank' => config('app.bank_name', 'Nedbank'),
                'account_name' => config('app.bank_account_name', 'The Collective'),
                'account_number' => config('app.bank_account_number', '1234567890'),
                'branch_code' => config('app.bank_branch_code', '198765'),
                'reference' => $registration->registration_id,
            ];
            $response['registration_data']['banking_details'] = $response['banking_details'];
        }
        Log::info('Event registration created', [
            'event_id' => $event->id,
            'registration_id' => $registration->registration_id,
        ]);
        return response()->json($response);
    }

    /**
     * Notify admin of a new event registration.
     */
    public function notifyNewEventRegistration(
        EventRegistration $registration,
        Event $event
    ): void {
        try {
            Mail::to($this->adminEmail, $this->adminName)
                ->send(new AdminEventRegistration($registration, $event));
        } catch (\Throwable $e) {
            Log::error('Failed to send admin event-registration notification', [
                'registration_id' => $registration->registration_id,
                'event_id'        => $event->id,
                'error'           => $e->getMessage(),
            ]);
        }
    }

    public function clearRegistration(Request $request)
    {
        $eventId = $request->input('event_id');
        $eventSlug = $request->input('event_slug');
        
        // ─── ADD CACHE-BUSTING PARAMETER ───
        return redirect()->route('events.show', $eventSlug)
            ->with('success', 'Registration cleared. You can now register again.')
            ->with('_nocache', time());
    }
}