<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Public: which dates are taken. Deliberately returns dates only, never guest details. */
class AvailabilityController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = CarbonImmutable::createFromFormat('Y-m-d', ($request->query('month') ?? now()->format('Y-m')).'-01')->startOfMonth();
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $booked = [];

        Reservation::whereNotNull('approved_at')
            ->whereIn('status', ['on-going', 'completed'])
            ->where('datetime_of_check_in', '<=', $end)
            ->where('datetime_of_check_out', '>=', $start)
            ->get(['datetime_of_check_in', 'datetime_of_check_out'])
            ->each(function ($r) use (&$booked, $start, $end) {
                $in = CarbonImmutable::parse($r->datetime_of_check_in)->startOfDay();
                $out = CarbonImmutable::parse($r->datetime_of_check_out)->startOfDay();

                for ($d = $in < $start ? $start : $in; $d <= $out && $d <= $end; $d = $d->addDay()) {
                    // The check-out day is free again, unless it is also the check-in day.
                    if ($d->equalTo($out) && ! $d->equalTo($in)) {
                        continue;
                    }
                    $booked[$d->toDateString()] = true;
                }
            });

        $dates = array_keys($booked);
        sort($dates);

        return ['month' => $month->format('Y-m'), 'booked' => $dates];
    }
}