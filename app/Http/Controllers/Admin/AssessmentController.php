<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['completed', 'in_progress'])],
        ]);
        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? '';

        return view('admin.assessments.index', [
            'search' => $search,
            'status' => $status,
            'attempts' => Attempt::query()->with(['user', 'result'])
                ->when($status !== '', fn (Builder $query): Builder => $query->where('status', $status))
                ->when($search !== '', fn (Builder $query): Builder => $query->whereHas('user', fn (Builder $query): Builder => $query
                    ->where(fn (Builder $query): Builder => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))))
                ->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function show(Attempt $attempt): View
    {
        return view('admin.assessments.show', [
            'attempt' => $attempt->load(['user', 'result', 'recommendations' => fn (HasMany $query): HasMany => $query->orderBy('rank')->with('career')]),
        ]);
    }
}
