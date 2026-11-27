<?php

namespace App\Http\Controllers\Api;

use App\Models\FixExpense;
use Illuminate\Validation\Rule;

class FixExpenseController extends CrudController
{
    protected string $model = FixExpense::class;
    protected string $orderBy = 'name';
    protected string $orderDir = 'asc';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'frequency' => ['required', Rule::in(FixExpense::FREQUENCIES)],
        ];
    }
    // destroy() soft-deletes: deleted_at is the "cancelled on" cutoff used by the dashboard.
}
