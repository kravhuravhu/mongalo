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

class EventController extends Controller
{
    protected CacheService $cacheService;
    protected AdminNotificationService $notificationService;
    protected PhoneService $phoneService;

    public function __construct(
        CacheService $cacheService,
        AdminNotificationService $notificationService,
        PhoneService $phoneService,
    ) {
        $this->cacheService        = $cacheService;
        $this->notificationService = $notificationService;
        $this->phoneService        = $phoneService;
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

        $event = Event::findOrFail($request->event_id);

        // ─── RESOLVE OCCURRENCE (RECURRING EVENTS) ───
        $occurrence = null;
        if ($event->is_recurring) {
            $occurrence = $request->occurrence_date ?: optional($event->nextOccurrence())->format('Y-m-d');
            if (!$occurrence || !$event->isOccurrence($occurrence)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please choose a valid date for this event.',
                ], 422);
            }
        }

        // ─── CHECK CAPACITY ───
        if ($event->capacity) {
            $activeCount = EventRegistration::where('event_id', $event->id)
                ->when($occurrence, fn ($q) => $q->where('occurrence_date', $occurrence))
                ->whereNotIn('payment_status', ['failed', 'refunded'])
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                })
                ->count();

            if ($activeCount >= $event->capacity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sorry, this event has reached full capacity.',
                ], 422);
            }
        }

        // ─── CHECK FOR DUPLICATE REGISTRATION ───
        $existing = EventRegistration::where('event_id', $request->event_id)
            ->where('email', $request->email)
            ->where('occurrence_date', $occurrence)
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->first();
        if ($existing) {
            Log::info('Duplicate registration attempt', [
                'event_id' => $request->event_id,
                'email' => $request->email,
                'existing_registration_id' => $existing->registration_id,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'You are already registered for this event. Check your email for confirmation.',
                'existing' => true,
                'registration_id' => $existing->registration_id,
                'registration_data' => [
                    'registration_id' => $existing->registration_id,
                    'name' => $existing->name,
                    'email' => $existing->email,
                    'phone' => $existing->phone,
                    'payment_status' => $existing->payment_status,
                    'event_id' => $event->id,
                    'event_slug' => $event->slug,
                ],
            ], 409);
        }
        $isFree = $event->is_free ?? true;
        $amount = $event->price ?? 0;
        // ─── CREATE REGISTRATION ───
        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $validatedPhone['formatted'],
            'registration_id' => EventRegistration::generateRegistrationId(),
            'payment_status' => $isFree ? 'free' : 'pending',
            'occurrence_date' => $occurrence,
        ]);
        // ─── EVENT COPY CARRYING THE CHOSEN OCCURRENCE DATE ───
        $mailEvent = $event;
        if ($occurrence) {
            $mailEvent = $event->replicate();
            $mailEvent->id = $event->id;
            $mailEvent->date = Carbon::parse($occurrence);
        }
        // ─── CLEAR EVENT CACHE ───
        $event->clearModelCache('event');
        // ─── SEND CONFIRMATION EMAIL ───
        try {
            Mail::to($registration->email)->send(new EventRegistrationConfirmation($registration, $mailEvent));
        } catch (\Exception $e) {
            Log::error('Failed to send registration email: ' . $e->getMessage());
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
            'message' => $isFree 
                ? 'Registration successful! You are registered for this event.' 
                : 'Registration successful! Please complete payment using the details below.',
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
            'email' => $request->email,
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