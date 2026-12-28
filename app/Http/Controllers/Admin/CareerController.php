<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCareerRequest;
use App\Models\Career;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CareerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $filters['search'] ?? '';

        return view('admin.careers.index', [
            'search' => $search,
            'careers' => Career::query()->with(['interestProfile', 'mapping'])
                ->when($search !== '', fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('onet_soc_code', 'like', '%'.$search.'%')
                    ->orWhereRelation('mapping', 'emasco_code', 'like', '%'.$search.'%')))
                ->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.careers.form', ['career' => new Career(['is_active' => true])]);
    }

    public function store(SaveCareerRequest $request): RedirectResponse
    {
        $career = $this->save($request, new Career);

        return to_route('admin.careers.edit', $career)->with('status', 'Career created.');
    }

    public function edit(Career $career): View
    {
        return view('admin.careers.form', ['career' => $career->load(['interestProfile', 'mapping'])]);
    }

    public function update(SaveCareerRequest $request, Career $career): RedirectResponse
    {
        $this->save($request, $career);

        return to_route('admin.careers.edit', $career)->with('status', 'Career updated.');
    }

    private function save(SaveCareerRequest $request, Career $career): Career
    {
        return DB::transaction(function () use ($request, $career): Career {
            $career->fill($request->safe()->only(['name', 'onet_soc_code', 'description', 'is_active']))->save();
            $career->interestProfile()->updateOrCreate([], $request->safe()->only([
                'realistic', 'investigative', 'artistic', 'social', 'enterprising', 'conventional', 'onet_version', 'source_reference',
            ]));

            if ($request->filled('emasco_code')) {
                $career->mapping()->updateOrCreate([], $request->safe()->only(['emasco_code', 'emasco_title', 'mapping_notes']));
            } else {
                $career->mapping()->delete();
            }

            return $career;
        });
    }
}
