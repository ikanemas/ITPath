<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $filters['search'] ?? '';

        return view('admin.users.index', [
            'search' => $search,
            'users' => User::query()->withCount('attempts')
                ->when($search !== '', fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query
                    ->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')))
                ->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user) && ! $request->boolean('is_admin')) {
            throw ValidationException::withMessages(['is_admin' => 'You cannot remove your own administrator access.']);
        }

        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->forceFill(['is_admin' => $request->boolean('is_admin')])->save();

        return to_route('admin.users.index')->with('status', 'User updated.');
    }
}
