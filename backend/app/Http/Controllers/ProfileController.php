<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        return view('profile.show', ['user' => auth()->user()]);
    }

    public function update(UpdateProfileRequest $r): RedirectResponse
    {
        $data = $r->validated();
        $r->user()->update($data);
        if (! empty($data['country'])) {
            session(['country' => $data['country']]);
        }

        return back()->with('success', __('messages.profile_saved'));
    }

    public function orders(): View
    {
        return view('profile.orders', ['orders' => auth()->user()->orders()->latest()->paginate(10)]);
    }

    public function destroy(Request $r): RedirectResponse
    {
        $r->validate(['password' => 'required|current_password']);
        $u = $r->user();

        if ($u->isStaff()) {
            return back()->withErrors(['password' => __('messages.staff_cannot_delete')]);
        }

        // Orders, items and payment history are financial records: the database sets
        // orders.user_id to NULL on delete (see migration 2026_02_01_000000), so they are kept.
        auth()->logout();
        $u->delete();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }
}
