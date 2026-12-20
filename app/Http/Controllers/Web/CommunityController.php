<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CommunityController extends Controller
{
    public function index(Request $request)
    {
        $brand = config('in.brands.community');
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();

        // ─── LIVE EVENTS: UPCOMING OR STILL-REPEATING ───
        $events = Event::live()->get();

        // ─── ONE PROGRAM PER EVENT, WITH ITS NEXT DATES ───
        $programs = $events->map(function ($event) use ($today, $now) {
            // Ask for one extra occurrence because today's occurrence may
            // already have started by the time the page is opened.
            $occurrences = collect($event->occurrencesFrom($today, 9))
                ->filter(function (Carbon $day) use ($event, $now) {
                    if (!$event->time) {
                        return $day->copy()->endOfDay()->gt($now);
                    }

                    return Carbon::parse($day->format('Y-m-d') . ' ' . $event->time)->gt($now);
                })
                ->take(8)
                ->values()
                ->all();
            if (empty($occurrences)) {
                return null;
            }
            return [
                'event'       => $event,
                'next'        => $occurrences[0],
                'occurrences' => $occurrences,
            ];
        })
            ->filter()
            ->sortBy(fn ($program) => $program['next']->format('Y-m-d') . ' ' . ($program['event']->time ?: '00:00'))
            ->values();

        $posterProgram = $programs->first(fn ($program) => (bool) $program['event']->poster_image);

        $configuredTabs = collect($brand['event_categories'])->filter(function ($category, $key) use ($programs) {
            return ($category['pinned'] ?? false)
                || $programs->contains(fn ($program) => $program['event']->category === $key);
        });

        $extraTabs = $programs
            ->pluck('event')
            ->filter(fn ($event) => $event->category && !$configuredTabs->has($event->category))
            ->unique('category')
            ->mapWithKeys(fn ($event) => [
                $event->category => ['label' => $event->category_label, 'pinned' => false],
            ]);

        $tabs = $configuredTabs->merge($extraTabs);

        $category = $request->get('cat', 'all');
        if ($category !== 'all' && $category !== 'invite' && !$tabs->has($category)) {
            $category = 'all';
        }

        // ─── PAST EVENTS (ARCHIVE) ───
        $pastEvents = Event::archived()
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get();

        $pastPrograms = $pastEvents->map(function ($event) {
            $start = $event->date->copy()->startOfDay();
            $last  = ($event->is_recurring && $event->recurrence_ends_on)
                ? $event->recurrence_ends_on->copy()->startOfDay()
                : $start;

            return ['event' => $event, 'last' => $last];
        });

        $pastTotal = $pastPrograms->count();

        return view('public.community.v160.index', compact(
            'brand',
            'programs',
            'posterProgram',
            'tabs',
            'category',
            'pastPrograms',
            'pastTotal'
        ));
    }
}