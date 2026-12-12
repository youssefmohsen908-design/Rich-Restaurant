<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate(['country' => ['required', 'string', 'in:' . implode(',', Money::codes())]]);
        session(['country' => $data['country']]);
        if ($user = $request->user()) {
            $user->update(['country' => $data['country']]);
        }

        return back();
    }
}
