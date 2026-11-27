<?php

namespace App\Services;

use App\Models\FixExpense;
use Carbon\CarbonImmutable;

/**
 * Dashboard-only calculation of recurring expenses (Guide §5).
 * Never writes to the `expenses` table.
 */
class FixExpenseCalculator
{
    /** Multiplier converting one occurrence to a monthly equivalent. */
    private const MONTHLY_FACTOR = [
        'weekly'    => 52 / 12,
        'bi_weekly' => 26 / 12,
        'monthly'   => 1,
        'quarterly' => 1 / 3,
        'yearly'    => 1 / 12,
    ];

    /** @return array{total: float, items: array<int, array<string, mixed>>} */
    public function forMonth(CarbonImmutable $month): array
    {
        $end = $month->endOfMonth();

        // Active during the month: created by month end AND (not deleted OR deleted after month end).
        $rows = FixExpense::withTrashed()
            ->where('created_at', '<=', $end)
            ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('deleted_at', '>', $end))
            ->orderBy('name')
            ->get();

        $items = $rows->map(fn (FixExpense $e) => [
            'id' => $e->id,
            'name' => $e->name,
            'frequency' => $e->frequency,
            'amount' => (float) $e->amount,
            'monthly_equivalent' => round($e->amount * self::MONTHLY_FACTOR[$e->frequency], 2),
        ])->all();

        return [
            'total' => round(array_sum(array_column($items, 'monthly_equivalent')), 2),
            'items' => $items,
        ];
    }
}
