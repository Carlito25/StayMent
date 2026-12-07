<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Public: which dates are taken. Deliberately returns dates only, never guest details. */
class AvailabilityController extends Controller
{
    /** Hours between a check-out and the room being ready for the next guest. */
    private const TURNOVER_HOURS = 2;

    public function index(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = CarbonImmutable::createFromFormat('Y-m-d', ($request->query('month') ?? now()->format('Y-m')).'-01')->startOfMonth();
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $booked = [];
        $freeFrom = []; // check-out date => time the room is available again

        Reservation::whereNotNull('approved_at')
            ->whereIn('status', ['on-going', 'completed'])
            ->where('datetime_of_check_in', '<=', $end)
            ->where('datetime_of_check_out', '>=', $start)
            ->get(['datetime_of_check_in', 'datetime_of_check_out'])
            ->each(function ($r) use (&$booked, &$freeFrom, $start, $end) {
                $inAt = CarbonImmutable::parse($r->datetime_of_check_in);
                $outAt = CarbonImmutable::parse($r->datetime_of_check_out);
                $in = $inAt->startOfDay();
                $out = $outAt->startOfDay();

                for ($d = $in < $start ? $start : $in; $d <= $out && $d <= $end; $d = $d->addDay()) {
                    // The check-out day is free again, unless it is also the check-in day.
                    if ($d->equalTo($out) && ! $d->equalTo($in)) {
                        // Remember when it opens up (check-out + turnover), latest one wins.
                        $ready = $outAt->addHours(self::TURNOVER_HOURS);
                        if ($ready->isSameDay($outAt)) {
                            $key = $d->toDateString();
                            $time = $ready->format('H:i');
                            if (! isset($freeFrom[$key]) || $time > $freeFrom[$key]) {
                                $freeFrom[$key] = $time;
                            }
                        }

                        continue;
                    }
                    $booked[$d->toDateString()] = true;
                }
            });

        // A date that another guest checks in on or stays through is not "available at" anything.
        $freeFrom = array_diff_key($freeFrom, $booked);
        ksort($freeFrom);

        $dates = array_keys($booked);
        sort($dates);

        return [
            'month' => $month->format('Y-m'),
            'booked' => $dates,
            'available_from' => (object) $freeFrom, // {} instead of [] when empty
        ];
    }
}