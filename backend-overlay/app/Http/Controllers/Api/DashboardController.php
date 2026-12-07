<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AddonIncome;
use App\Models\Expense;
use App\Models\Reservation;
use App\Services\FixExpenseCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use App\Models\Income;

class DashboardController extends Controller
{
    public function summary(Request $request, FixExpenseCalculator $fix)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = CarbonImmutable::createFromFormat('Y-m-d', ($request->query('month') ?? now()->format('Y-m')).'-01')->startOfMonth();
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        // Income is attributed to the month of check-in; cancelled and pending (unverified payment) bookings are excluded.
        $reservations = Reservation::whereBetween('datetime_of_check_in', [$start, $end])
            ->whereNotIn('status', ['pending']);

        $reservationIncome = (float) (clone $reservations)->sum('total_amount_paid');
        $addonIncome = (float) Income::whereBetween('income_date', [$start->toDateString(), $end->toDateString()])->sum('amount');
        $actualExpenses = (float) Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->sum('amount');
        $actualItems = Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('expense_date')
            ->get(['id', 'expense_date', 'name', 'amount']);        
        $fixed = $fix->forMonth($month);

        $income = round($reservationIncome + $addonIncome, 2);
        $expenses = round($actualExpenses + $fixed['total'], 2);

        $incomeItems = Income::whereBetween('income_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('income_date')
            ->get(['id', 'income_date', 'name', 'amount', 'notes']);

        $addonIncome = (float) $incomeItems->sum('amount');

        $reservationItems = Reservation::whereBetween('datetime_of_check_in', [$start, $end])
            ->orderBy('datetime_of_check_in')
            ->get(['id', 'first_name', 'last_name', 'datetime_of_check_in', 'total_amount_paid', 'status']);

        return [
            'month' => $month->format('Y-m'),
            'income' => ['reservations' => round($reservationIncome, 2), 'addons' => round($addonIncome, 2), 'total' => $income],
            'expenses' => ['actual' => round($actualExpenses, 2), 'fixed' => $fixed['total'], 'total' => $expenses],
            'fixed_items' => $fixed['items'],
            'actual_items' => $actualItems,
            'net' => round($income - $expenses, 2),
            'reservation_counts' => Reservation::whereBetween('datetime_of_check_in', [$start, $end])
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'needs_attention' => [
                'pending_approval' => Reservation::where('status', 'pending')->count(),
                'sd_unpaid' => Reservation::where('status', 'on-going')->where('payment_type_made', 'downpayment + security_deposit')->where('is_sd_paid', false)->count(),
                'gaf_incomplete' => Reservation::where('status', 'on-going')->where('is_gaf_complete', false)->count(),
                'passcode_incomplete' => Reservation::where('status', 'on-going')->where('is_passcode_complete', false)->count(),
            ],
            'income_items' => $incomeItems,
            'reservation_items' => $reservationItems,
        ];
    }
}
