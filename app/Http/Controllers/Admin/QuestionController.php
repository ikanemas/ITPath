<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQuestionRequest;
use App\Models\SFIP60;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['area' => ['nullable', Rule::in(['R', 'I', 'A', 'S', 'E', 'C'])]]);
        $area = $filters['area'] ?? '';

        return view('admin.questions.index', [
            'area' => $area,
            'questions' => SFIP60::query()->when($area !== '', fn (Builder $query): Builder => $query->where('riasec_type', $area))
                ->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function edit(SFIP60 $question): View
    {
        return view('admin.questions.edit', ['question' => $question]);
    }

    public function update(UpdateQuestionRequest $request, SFIP60 $question): RedirectResponse
    {
        $question->update($request->validated());

        return to_route('admin.questions.index', ['area' => $question->riasec_type])->with('status', 'Question updated.');
    }
}
