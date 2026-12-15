<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Shared helpers for admin tables and actions. */
abstract class AdminController extends Controller
{
    /**
     * Reads the table state from the URL and applies a whitelisted sort.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $sortable
     * @param  'asc'|'desc'  $defaultDirection
     * @return array{search: string, sort: string, direction: 'asc'|'desc'}
     */
    protected function sortTable(Request $request, Builder $query, array $sortable, string $default, string $defaultDirection = 'desc'): array
    {
        $sort = in_array($request->query('sort'), $sortable, true) ? (string) $request->query('sort') : $default;
        $direction = $request->query('direction') === 'asc' ? 'asc' : ($request->has('direction') ? 'desc' : $defaultDirection);

        $query->orderBy($sort, $direction);

        return ['search' => trim((string) $request->query('search')), 'sort' => $sort, 'direction' => $direction];
    }

    protected function toast(string $message, string $type = 'success'): void
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);
    }
}
