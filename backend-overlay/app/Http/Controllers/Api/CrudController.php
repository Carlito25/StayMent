<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Minimal CRUD for simple admin tables (rates, expenses, fix_expenses). */
abstract class CrudController extends Controller
{
    /** @var class-string<\Illuminate\Database\Eloquent\Model> */
    protected string $model;

    protected string $orderBy = 'id';
    protected string $orderDir = 'desc';

    abstract protected function rules(): array;

    public function index()
    {
        return $this->model::orderBy($this->orderBy, $this->orderDir)->get();
    }

    public function store(Request $request)
    {
        return response()->json($this->model::create($request->validate($this->rules())), 201);
    }

    public function show(string $id)
    {
        return $this->model::findOrFail($id);
    }

    public function update(Request $request, string $id)
    {
        $record = $this->model::findOrFail($id);
        $record->update($request->validate($this->rules()));

        return $record;
    }

    public function destroy(string $id)
    {
        $this->model::findOrFail($id)->delete();

        return response()->noContent();
    }
}
