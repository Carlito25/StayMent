<?php

namespace App\Http\Controllers\Api;

use App\Models\Rate;

class RateController extends CrudController
{
    protected string $model = Rate::class;
    protected string $orderBy = 'name';
    protected string $orderDir = 'asc';

    protected function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'rates' => ['required', 'numeric', 'min:0']];
    }
}
