<?php

namespace App\Http\Controllers\Api;

use App\Models\Expense;

class ExpenseController extends CrudController
{
    protected string $model = Expense::class;
    protected string $orderBy = 'expense_date';

    protected function rules(): array
    {
        return [
            'expense_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'reference_no' => ['nullable', 'string', 'max:255'],
        ];
    }
}
