<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveInformationRequest;
use App\Models\Information;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InformationController extends Controller
{
    public function index(): View
    {
        return view('admin.information.index', ['sections' => Information::query()->orderBy('id')->paginate(15)]);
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
