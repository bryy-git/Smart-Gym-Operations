<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamAccessController extends Controller
{
    public function index(): View
    {
        return view('settings.team-access', ['team' => User::query()->whereIn('role', ['Admin', 'Staff'])->orderBy('role')->orderBy('first_name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['first_name' => ['required','string','max:100'], 'last_name' => ['required','string','max:100'], 'email' => ['required','email','max:190','unique:users,email'], 'role' => ['required', Rule::in(['Admin','Staff'])], 'password' => ['required','string','min:8']]);
        User::query()->create([...$data, 'password' => Hash::make($data['password']), 'account_status' => 'Active']);
        return back()->with('status', 'Team account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['Admin', 'Staff'], true), 404);
        if ($request->input('account_status') === 'Inactive') {
            $request->merge(['account_status' => 'Disabled']);
        }
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'role' => ['required', Rule::in(['Admin', 'Staff'])],
            'account_status' => ['required', Rule::in(['Active', 'Disabled'])],
        ]);
        $user->update($data);
        return back()->with('status', 'Team account updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['Admin', 'Staff'], true), 404);
        abort_if($user->user_id === $request->user()->user_id, 422, 'You cannot delete your own account.');
        $user->delete();
        return back()->with('status', 'Team account deleted.');
    }
}
