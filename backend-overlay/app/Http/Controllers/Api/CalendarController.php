<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    /** Approved reservations that touch the requested month. */
    public function index(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = CarbonImmutable::createFromFormat('Y-m-d', ($request->query('month') ?? now()->format('Y-m')).'-01')->startOfMonth();

        return Reservation::whereNotNull('approved_at')
            ->whereIn('status', ['on-going', 'completed'])
            ->where('datetime_of_check_in', '<=', $month->endOfMonth())
            ->where('datetime_of_check_out', '>=', $month->startOfMonth())
            ->orderBy('datetime_of_check_in')
            ->get()
            ->map(fn (Reservation $r) => [
                'id' => $r->id,
                'first_name' => $r->first_name,
                'last_name' => $r->last_name,
                'number_of_pax' => $r->number_of_pax,
                'status' => $r->status,
                // Plain local strings (no timezone conversion), so dates never shift.
                'check_in' => $r->datetime_of_check_in->format('Y-m-d H:i:s'),
                'check_out' => $r->datetime_of_check_out->format('Y-m-d H:i:s'),
            ])
            ->values();
    }
}