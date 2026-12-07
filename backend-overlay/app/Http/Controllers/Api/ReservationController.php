<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Arr;

class ReservationController extends Controller
{
    /** Public guest submission. Guests cannot set status or documentation flags. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'contact_number' => ['required', 'string', 'max:50'],
            'facebook_link' => ['nullable', 'string', 'max:255'],
            'rate_id' => ['required', 'exists:rates,id'],
            'datetime_of_check_in' => ['required', 'date', 'after:now'],
            'datetime_of_check_out' => ['required', 'date', 'after:datetime_of_check_in'],
            'number_of_pax' => ['required', Rule::in([1, 2, 3, 4])],
            'pool_access_count' => ['nullable', 'integer', 'min:0'],
            'payment_type_made' => ['required', Rule::in(Reservation::PAYMENT_TYPES)],
            'total_amount_paid' => ['required', 'numeric', 'min:0'],
            'with_surprise_package' => ['boolean'],
            'guests' => ['array', 'max:20'],
            'guests.*.guest_name' => ['required', 'string', 'max:255'],
            'parking' => ['array', 'max:10'],
            'parking.*.driver_name' => ['required', 'string', 'max:255'],
            'parking.*.vehicle_model' => ['required', 'string', 'max:255'],
            'parking.*.plate_number' => ['required', 'string', 'max:50'],
            'parking.*.color' => ['required', 'string', 'max:50'],
            'parking.*.cp_number' => ['required', 'string', 'max:50'],
            'status' => 'pending',
        ]);

        $reservation = DB::transaction(function () use ($data) {
            $parking = $data['parking'] ?? [];
            $reservation = Reservation::create([
                ...collect($data)->except(['guests', 'parking'])->all(),
                'parking_count' => count($parking) ?: null,
                'status' => 'pending',
            ]);
            $reservation->guests()->createMany($data['guests'] ?? []);
            $reservation->parking()->createMany($parking);

            return $reservation;
        });

        return response()->json(['id' => $reservation->id, 'status' => $reservation->status], 201);
    }

    public function index(Request $request)
    {
        $q = Reservation::with(['rate', 'parking'])->orderByDesc('datetime_of_check_in');

        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($month = $request->query('month')) { // YYYY-MM
            $q->whereRaw("to_char(datetime_of_check_in, 'YYYY-MM') = ?", [$month]);
        }
        if ($term = trim($request->query('q', ''))) {
            $like = '%' . preg_replace('/\s+/', ' ', $term) . '%';

            $q->where(fn ($w) => $w
                ->whereRaw("(first_name || ' ' || last_name) ilike ?", [$like])
                ->orWhereRaw("(last_name || ' ' || first_name) ilike ?", [$like])
                ->orWhere('email', 'ilike', $like));
        }

        return $q->paginate(25);
    }

    public function show(string $id)
    {
        return Reservation::with(['rate', 'guests', 'parking', 'addons'])->findOrFail($id);
    }

    public function update(Request $request, string $id)
    {
        $reservation = Reservation::findOrFail($id);

        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255'],
            'contact_number' => ['sometimes', 'string', 'max:50'],
            'facebook_link' => ['nullable', 'string', 'max:255'],
            'rate_id' => ['sometimes', 'exists:rates,id'],
            'datetime_of_check_in' => ['sometimes', 'date'],
            'datetime_of_check_out' => ['sometimes', 'date'],
            'number_of_pax' => ['sometimes', Rule::in([1, 2, 3, 4])],
            'pool_access_count' => ['nullable', 'integer', 'min:0'],
            'parking_count' => ['nullable', 'integer', 'min:0'],
            'payment_type_made' => ['sometimes', Rule::in(Reservation::PAYMENT_TYPES)],
            'total_amount_paid' => ['sometimes', 'numeric', 'min:0'],
            'with_surprise_package' => ['sometimes', 'boolean'],
            'is_sd_paid' => ['sometimes', 'boolean'],
            'is_gaf_complete' => ['sometimes', 'boolean'],
            'is_passcode_complete' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(Reservation::STATUSES)],

            // Vehicles: send the full list. Rows with an id are updated, rows without are created,
            // and existing vehicles missing from the list are removed.
            'parking' => ['sometimes', 'array', 'max:10'],
            'parking.*.id' => ['nullable', 'integer'],
            'parking.*.driver_name' => ['required', 'string', 'max:255'],
            'parking.*.vehicle_model' => ['required', 'string', 'max:255'],
            'parking.*.plate_number' => ['required', 'string', 'max:50'],
            'parking.*.color' => ['required', 'string', 'max:50'],
            'parking.*.cp_number' => ['required', 'string', 'max:50'],
        ]);

        $newStatus = $data['status'] ?? null;

        if ($newStatus === 'pending') {
            $data['approved_at'] = null;
        } elseif ($reservation->status === 'pending' && in_array($newStatus, ['on-going', 'completed'])) {
            $data['approved_at'] = now();
        }

        DB::transaction(function () use ($reservation, $data) {
            $parking = null;
            if (array_key_exists('parking', $data)) {
                $parking = $data['parking'];
                unset($data['parking']);
            }

            $reservation->update($data);

            if ($parking !== null) {
                $keep = collect($parking)->pluck('id')->filter()->all();
                $reservation->parking()->whereNotIn('id', $keep)->delete(); // soft delete

                foreach ($parking as $p) {
                    $fields = Arr::only($p, ['driver_name', 'vehicle_model', 'plate_number', 'color', 'cp_number']);
                    if (! empty($p['id'])) {
                        $reservation->parking()->where('id', $p['id'])->update($fields);
                    } else {
                        $reservation->parking()->create($fields);
                    }
                }

                $reservation->update(['parking_count' => count($parking) ?: null]);
            }
        });

        return $reservation->fresh(['rate', 'parking']);
    }

    public function destroy(string $id)
    {
        Reservation::findOrFail($id)->delete();

        return response()->noContent();
    }

    public function approve(string $id)
    {
        $reservation = Reservation::findOrFail($id);
        abort_unless($reservation->status === 'pending', 422, 'Only pending reservations can be approved.');

        $reservation->update(['status' => 'on-going', 'approved_at' => now()]);

        return $reservation->fresh('rate');
    }
}
