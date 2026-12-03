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
        $today = Carbon::today();

        // ─── LIVE EVENTS: UPCOMING OR STILL-REPEATING ───
        $events = Event::where('is_past', false)
            ->where(function ($query) use ($today) {
                $query->where('date', '>=', $today)
                    ->orWhere(function ($recurring) use ($today) {
                        $recurring->where('recurrence', '!=', 'none')
                            ->where(function ($ends) use ($today) {
                                $ends->whereNull('recurrence_ends_on')
                                    ->orWhere('recurrence_ends_on', '>=', $today);
                            });
                    });
            })
            ->get();

        // ─── ONE PROGRAM PER EVENT, WITH ITS NEXT DATES ───
        $programs = $events->map(function ($event) use ($today) {
            $occurrences = $event->occurrencesFrom($today, 8);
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

        $tabs = collect($brand['event_categories'])->filter(function ($category, $key) use ($programs) {
            return ($category['pinned'] ?? false)
                || $programs->contains(fn ($program) => $program['event']->category === $key);
        });

        $category = $request->get('cat', 'all');
        if ($category !== 'all' && $category !== 'invite' && !$tabs->has($category)) {
            $category = 'all';
        }

        // ─── PAST EVENTS (ARCHIVE) ───
        $pastEvents = Event::where(function ($q) use ($today) {
                $q->where('is_past', true)
                  ->orWhere(function ($q2) use ($today) {
                      $q2->where(function ($r) {
                              $r->whereNull('recurrence')->orWhere('recurrence', 'none');
                          })
                         ->where('date', '<', $today);
                  });
            })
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