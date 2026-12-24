<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\EventRegistrationConfirmation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    public function index(Request $request)
    {
        // Avoid one query per row for all-time registrations.
        $query = Event::query()->withCount('registrations');
        
        // ─── SEARCH ───
        if ($request->search) {
            
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%')
                  ->orWhere('location', 'like', '%' . $search . '%');
            });
        }
        
        // ─── FILTER ───
        if ($request->filter === 'upcoming') {
            $query->live();
        } elseif ($request->filter === 'past') {
            $query->archived();
        }
        // ─── SORT BY LATEST ───
        $query->orderBy('date', 'desc');
        $events = $query->paginate(20);
        
        // ─── GET COUNTS FOR DISPLAY ───
        $upcomingCount = Event::live()->count();
        $pastCount = Event::archived()->count();
        
        // ─── AJAX REQUEST ───
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.events._table', compact('events'))->render(),
                'total' => $events->total(),
                'upcomingCount' => $upcomingCount,
                'pastCount' => $pastCount,
            ]);
        }
        return view('admin.events.index', compact('events', 'upcomingCount', 'pastCount'));
    }

    public function create()
    {
        return view('admin.events.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|max:255',
            'description' => 'nullable',
            'date' => 'required|date',
            'time' => 'required',
            'location' => 'required|max:255',
            'capacity' => 'nullable|integer|min:1',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            ...$this->inRules(),
        ]);

        $isPast = $this->resolveIsPast($request);

        $event = Event::create([
            'title' => $request->title,
            'slug' => Event::generateUniqueSlug($request->title),
            'description' => $request->description,
            'date' => $request->date,
            'time' => $request->time,
            'location' => $request->location,
            'capacity' => $request->capacity,
            'is_past' => $isPast,
            'is_free' => $request->has('is_free'),
            'price' => $request->has('is_free') ? 0 : ($request->price ?? 0),
            'sort_order' => Event::count() + 1,
            ...$this->inFields($request),
        ]);

        Log::info('Event created by admin', [
            'event_id' => $event->id,
            'event_title' => $event->title,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        return redirect()->route('admin.events.index')->with('success', 'Event created successfully!');
    }

    public function edit(Event $event)
    {
        return view('admin.events.edit', compact('event'));
    }
    
    public function update(Request $request, Event $event)
    {
        $request->validate([
            'title' => 'required|max:255',
            'description' => 'nullable',
            'date' => 'required|date',
            'time' => 'required',
            'location' => 'required|max:255',
            'capacity' => 'nullable|integer|min:1',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            ...$this->inRules(),
        ]);
        
        $isPast = $this->resolveIsPast($request);

        $event->update([
            'title' => $request->title,
            'slug' => Event::generateUniqueSlug($request->title, $event->id),
            'description' => $request->description,
            'date' => $request->date,
            'time' => $request->time,
            'location' => $request->location,
            'capacity' => $request->capacity,
            'is_past' => $isPast,
            'is_free' => $request->has('is_free'),
            'price' => $request->has('is_free') ? 0 : ($request->price ?? 0),
            ...$this->inFields($request, $event),
        ]);

        Log::info('Event updated by admin', [
            'event_id' => $event->id,
            'event_title' => $event->title,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);
        return redirect()->route('admin.events.index')->with('success', 'Event updated successfully!');
    }

    public function registrations(Event $event)
    {
        if (!request()->ajax()) {
            return view('admin.events.livewire-registrations', compact('event'));
        }
        if (!$event) {
            return redirect()->route('admin.events.index')->with('error', 'Event not found.');
        }

        // ─── LOAD REGISTRATIONS WITH EAGER LOADING ───
        $registrations = $event->registrations()
            ->with('event')  // ─── FIX: Eager load to prevent N+1 ───
            ->orderBy('created_at', 'desc')
            ->get();

        // ─── FALLBACK ───
        if ($registrations->count() === 0) {
            $registrations = EventRegistration::where('event_id', $event->id)
                ->with('event')
                ->orderBy('created_at', 'desc')
                ->get();
        }
        return view('admin.events.registrations', compact('event', 'registrations'));
    }
    
    public function updateRegistration(Request $request, EventRegistration $registration)
    {
        // Cancelled places may have been reassigned. Do not silently restore one.
        if ($registration->payment_status === 'cancelled') {
            return back()->with('error', 'This booking was cancelled. The customer must register again.');
        }
        // Pending registrations already occupy seats only while still active.
        // Reopening failed, refunded or expired bookings could overbook an event.
        if ($registration->payment_status !== 'pending'
            || ($registration->expires_at && Carbon::parse($registration->expires_at)->lte(now()))) {
            return back()->with('error', 'Only active pending bookings may be confirmed. Ask the customer to register again.');
        }
        // ─── Determine new status ───
        $status = $request->input('status', 'paid');
        
        // If event is free, set to free
        if ($registration->event->is_free) {
            $status = 'free';
        } elseif ($status !== 'paid') {
            return back()->with('error', 'Only a pending paid booking can be marked as paid.');
        }

        $oldStatus = $registration->payment_status;
        $registration->update([
            'payment_status' => $status,
        ]);

        Log::info('Registration status updated by admin', [
            'registration_id' => $registration->registration_id,
            'event_id' => $registration->event_id,
            'old_status' => $oldStatus,
            'new_status' => $status,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        // ─── CLEAR SESSION FOR THIS EVENT ───
        $sessionKey = 'pending_registration_' . $registration->event_id;
        if (session()->has($sessionKey)) {
            // Update session with new status instead of clearing
            $sessionData = session($sessionKey);
            $sessionData['payment_status'] = $status;
            
            session()->put($sessionKey, $sessionData);
            
            Log::info('Session updated for registration', [
                'session_key' => $sessionKey,
                'registration_id' => $registration->registration_id,
                'new_status' => $status,
            ]);
        }

        return redirect()->route('admin.events.registrations', $registration->event_id)
            ->with('success', 'Registration marked as ' . ucfirst($status) . '!');
    }

    public function resendConfirmation(EventRegistration $registration, Request $request)
    {
        if ($registration->payment_status === 'cancelled') {
            return back()->with('error', 'A cancelled booking cannot be confirmed again.');
        }
        if (in_array($registration->payment_status, ['failed', 'refunded'], true)
            || ($registration->expires_at && Carbon::parse($registration->expires_at)->lte(now()))) {
            return back()->with('error', 'Only active bookings can receive a new confirmation email.');
        }
        $event = $registration->event;
        $mailEvent = \App\Support\BookingMailEvent::forRegistration($registration);

        try {
            app(\App\Services\NotificationAttemptTracker::class)->send(
                $registration->email, new EventRegistrationConfirmation($registration, $mailEvent),
                'event_confirmation_resend', 'event_registration', $registration->id
            );
            Log::info('Confirmation email resent by admin', [
                'registration_id' => $registration->registration_id,
                'admin_id' => session('admin_id'),
            ]);
            return redirect()->route('admin.events.registrations', $event->id)
                ->with('success', 'Confirmation email resent successfully!');
        } catch (\Throwable) {
            // Transport diagnostics may contain email addresses or credentials.
            Log::error('Failed to resend confirmation email', [
                'registration_id' => $registration->registration_id,
            ]);
            return redirect()->route('admin.events.registrations', $event->id)
                ->with('error', 'Failed to send email. Please try again.');
        }
    }

    public function destroy(Event $event, Request $request)
    {
        Log::info('Event deleted by admin', [
            'event_id' => $event->id,
            'event_title' => $event->title,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted successfully!');
    }

    /* ─── iN EVENT FIELD RULES ─── */
    protected function inRules(): array
    {
        return [
            'category' => 'required|string|max:60',
            'custom_category' => 'nullable|string|max:60',
            'poster_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'recurrence' => 'required|in:none,daily,weekly,monthly,yearly',
            'recurrence_interval' => 'nullable|integer|min:1|max:52',
            'recurrence_weekdays' => 'nullable|array',
            'recurrence_weekdays.*' => 'integer|between:0,6',
            'recurrence_ends_on' => 'nullable|date|after_or_equal:date',
        ];
    }

    /* ─── RECURRING EVENTS STAY LIVE UNTIL THEIR END DATE ─── */
    protected function resolveIsPast(Request $request)
    {
        if ($request->recurrence && $request->recurrence !== 'none') {
            return $request->recurrence_ends_on ? Carbon::parse($request->recurrence_ends_on)->isPast() : false;
        }
        return $request->is_past ?? Carbon::parse($request->date)->isPast();
    }

    /* ─── iN EVENT FIELDS + POSTER UPLOAD ─── */
    protected function inFields(Request $request, ?Event $event = null): array
    {
        $recurring = $request->recurrence && $request->recurrence !== 'none';
        $category = trim((string) $request->input('category', 'other'));
        if ($category === 'other' && $request->filled('custom_category')) {
            $category = Str::slug($request->input('custom_category'), '_') ?: 'other';
        }
        
        $fields = [
            'category' => $category,
            'recurrence' => $request->recurrence,
            'recurrence_interval' => $recurring ? max(1, (int) $request->recurrence_interval) : 1,
            'recurrence_weekdays' => ($recurring && $request->recurrence === 'weekly' && $request->recurrence_weekdays)
                ? array_values(array_map('intval', $request->recurrence_weekdays))
                : null,
            'recurrence_ends_on' => $recurring ? $request->recurrence_ends_on : null,
        ];
        
        if ($request->hasFile('poster_image')) {
            if ($event && $event->poster_image) {
                Storage::disk('public')->delete('events/posters/' . $event->poster_image);
            }
            $fields['poster_image'] = basename($request->file('poster_image')->store('events/posters', 'public'));
        } elseif ($event && $request->boolean('remove_poster') && $event->poster_image) {
            Storage::disk('public')->delete('events/posters/' . $event->poster_image);
            $fields['poster_image'] = null;
        }
        return $fields;
    }
}