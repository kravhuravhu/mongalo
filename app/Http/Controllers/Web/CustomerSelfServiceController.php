<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\CustomerAccessLink;
use App\Mail\CustomerBookingCancelled;
use App\Mail\EventRegistrationConfirmation;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Order;
use App\Services\CustomerBookingManagement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

class CustomerSelfServiceController extends Controller
{
    private const LINK_MINUTES = 30;
    private const GENERIC_MESSAGE = 'If the reference and email match our records, a secure link will be sent to that email address.';

    public function index()
    {
        return view('public.self-service.index');
    }

    public function requestOrderLink(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:90'],
            'email' => ['required', 'email', 'max:255'],
        ]);
        if (!$this->allowAccessRequest($data['email'])) {
            return back()->with('success', self::GENERIC_MESSAGE);
        }
        $order = Order::query()
            ->where('order_number', strtoupper(trim($data['reference'])))
            ->whereRaw('LOWER(buyer_email) = ?', [strtolower(trim($data['email']))])
            ->first();

        if ($order) {
            $url = URL::temporarySignedRoute('customer.order.view', now()->addMinutes(self::LINK_MINUTES), [
                'order' => $order->id,
            ]);
            $this->sendAccessEmail('order', $order->buyer_email, $order->buyer_name, $order->order_number, $url);
        }
        return back()->with('success', self::GENERIC_MESSAGE);
    }

    public function requestBookingLink(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:90'],
            'email' => ['required', 'email', 'max:255'],
        ]);
        if (!$this->allowAccessRequest($data['email'])) {
            return back()->with('success', self::GENERIC_MESSAGE);
        }
        $booking = EventRegistration::query()
            ->where('registration_id', strtoupper(trim($data['reference'])))
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($data['email']))])
            ->first();

        if ($booking) {
            $url = URL::temporarySignedRoute('customer.booking.view', now()->addMinutes(self::LINK_MINUTES), [
                'registration' => $booking->id,
            ]);
            $this->sendAccessEmail('booking', $booking->email, $booking->name, $booking->registration_id, $url);
        }
        return back()->with('success', self::GENERIC_MESSAGE);
    }

    public function order(Request $request, Order $order)
    {
        $order->loadMissing(['items', 'collectionBatch']);
        return $this->privateView('public.self-service.order', compact('order'));
    }

    public function booking(Request $request, EventRegistration $registration, CustomerBookingManagement $manager)
    {
        $registration->loadMissing('event');
        $event = $registration->event;
        abort_unless($event, 404);

        $canManage = $manager->canManage($event, $registration);
        $dates = $canManage && $event->is_recurring
            ? $event->occurrencesFrom(Carbon::tomorrow(), 8)
            : [];
        $cancelUrl = $canManage
            ? URL::temporarySignedRoute('customer.booking.cancel', now()->addMinutes(self::LINK_MINUTES), ['registration' => $registration->id])
            : null;
        $rescheduleUrl = $canManage && $event->is_recurring
            ? URL::temporarySignedRoute('customer.booking.reschedule', now()->addMinutes(self::LINK_MINUTES), ['registration' => $registration->id])
            : null;
        return $this->privateView('public.self-service.booking', compact(
            'registration', 'event', 'canManage', 'dates', 'cancelUrl', 'rescheduleUrl'
        ));
    }

    public function cancelBooking(Request $request, EventRegistration $registration, CustomerBookingManagement $manager)
    {
        $result = $manager->cancel($registration->id);
        if (isset($result['error'])) {
            return redirect($this->bookingViewUrl($registration))->with('error', $result['error']);
        }
        $this->sendCancellationEmail($result['registration'], $result['event']);
        return redirect($this->bookingViewUrl($registration))
            ->with('success', 'Your free-event booking has been cancelled and the place released.');
    }

    public function rescheduleBooking(Request $request, EventRegistration $registration, CustomerBookingManagement $manager)
    {
        $data = $request->validate(['occurrence_date' => ['required', 'date_format:Y-m-d']]);
        $result = $manager->reschedule($registration->id, $data['occurrence_date']);
        if (isset($result['error'])) {
            return redirect($this->bookingViewUrl($registration))->with('error', $result['error']);
        }

        $mailEvent = $result['event']->replicate();
        $mailEvent->id = $result['event']->id;
        $mailEvent->date = Carbon::parse($data['occurrence_date']);
        $message = 'Your booking date has been updated. A revised confirmation was emailed.';
        try {
            // Reuse the existing branded confirmation email.
            app(\App\Services\NotificationAttemptTracker::class)->send(
                $result['registration']->email,
                new EventRegistrationConfirmation($result['registration'], $mailEvent),
                'booking_rescheduled', 'event_registration', $registration->id
            );
        } catch (\Throwable) {
            Log::warning('Booking reschedule email failed', ['registration_id' => $registration->id]);
            $message = 'Your booking date was updated, but email delivery failed. Save your booking reference.';
        }
        return redirect($this->bookingViewUrl($registration))->with('success', $message);
    }

    private function allowAccessRequest(string $email): bool
    {
        // Bound mail volume per target address even if the request IP changes.
        $key = 'customer-link:' . hash_hmac('sha256', strtolower(trim($email)), (string) config('app.key'));
        if (RateLimiter::tooManyAttempts($key, 4)) {
            return false;
        }
        RateLimiter::hit($key, 3600);
        return true;
    }

    private function sendAccessEmail(string $kind, string $address, string $name, string $reference, string $url): void
    {
        try {
            app(\App\Services\NotificationAttemptTracker::class)->send(
                $address, new CustomerAccessLink($kind, $name, $reference, $url),
                $kind === 'order' ? 'customer_order_link' : 'customer_booking_link'
            );
        } catch (\Throwable) {
            // Do not leak account existence or mail infrastructure details.
            Log::warning('Customer access email unavailable', ['type' => $kind]);
        }
    }

    private function sendCancellationEmail(EventRegistration $booking, Event $event): void
    {
        try {
            app(\App\Services\NotificationAttemptTracker::class)->send(
                $booking->email, new CustomerBookingCancelled($booking, $event),
                'booking_cancelled', 'event_registration', $booking->id
            );
        } catch (\Throwable) {
            Log::warning('Booking cancellation email failed', ['registration_id' => $booking->id]);
        }
    }

    private function bookingViewUrl(EventRegistration $booking): string
    {
        return URL::temporarySignedRoute('customer.booking.view', now()->addMinutes(self::LINK_MINUTES), [
            'registration' => $booking->id,
        ]);
    }

    private function privateView(string $view, array $data)
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
