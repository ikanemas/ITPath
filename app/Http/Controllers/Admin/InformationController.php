<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderInformationRequest;
use App\Http\Requests\Admin\SaveInformationRequest;
use App\Models\Information;
use App\Services\ArticleRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InformationController extends Controller
{
    public function index(): View
    {
        return view('admin.information.index', ['sections' => Information::query()->inDisplayOrder()->get()]);
    }

    public function preview(Request $request, ArticleRenderer $renderer): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:20000']]);

        return response()->json(['html' => $renderer->render($data['body'])]);
    }

    public function reorder(ReorderInformationRequest $request): RedirectResponse
    {
        $ids = array_map('intval', $request->validated('order'));

        DB::transaction(function () use ($ids): void {
            $sections = Information::query()->lockForUpdate()->get()->keyBy('id');

            if (count($ids) !== $sections->count() || array_diff($sections->keys()->all(), $ids)) {
                throw ValidationException::withMessages(['order' => 'The section list changed. Refresh and try again.']);
            }

            foreach ($ids as $position => $id) {
                $section = $sections->get($id);
                $section->position = $position;
                $section->save();
            }
        });

        return to_route('admin.information.index')->with('status', 'Section order saved.');
    }

    public function create(): View
    {
        return view('admin.information.form', ['information' => new Information]);
    }

    public function store(SaveInformationRequest $request): RedirectResponse
    {
        $information = Information::query()->create($request->validated());

        return to_route('admin.information.edit', $information)->with('status', 'Information section created.');
    }

    public function edit(Information $information): View
    {
        return view('admin.information.form', ['information' => $information]);
    }

    public function update(SaveInformationRequest $request, Information $information): RedirectResponse
    {
        $information->update($request->validated());

        return to_route('admin.information.edit', $information)->with('status', 'Information section updated.');
    }

    public function destroy(Information $information): RedirectResponse
    {
        if (in_array($information->slug, ['riasec', 'understanding-results', 'emasco'], true)) {
            throw ValidationException::withMessages(['information' => 'Core information sections cannot be deleted.']);
        }

        $information->delete();

        return to_route('admin.information.index')->with('status', 'Information section deleted.');
    }
}
