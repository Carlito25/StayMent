<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AddonIncome;
use App\Models\Reservation;
use Illuminate\Http\Request;

class AddonIncomeController extends Controller
{
    public function store(Request $request, string $reservationId)
    {
        $reservation = Reservation::findOrFail($reservationId);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        return response()->json($reservation->addons()->create($data), 201);
    }

    public function destroy(string $reservationId, string $addonId)
    {
        AddonIncome::where('reservation_id', $reservationId)->findOrFail($addonId)->delete();

        return response()->noContent();
    }
}
