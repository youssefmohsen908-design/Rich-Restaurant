<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{

    public function contactStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\\-\\s]{7,30}$/'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ]);

        Complaint::create([
            'user_id' => $request->user()?->id,
            'customer_name' => trim($data['name']),
            'phone' => trim($data['phone']),
            'subject' => 'رسالة تواصل من الموقع',
            'message' => trim($data['message']),
            'status' => 'open',
        ]);

        return redirect()->route('contact')->with('contact_success', true);
    }

    public function index(): View
    {
        return view('complaints.index', ['complaints' => Complaint::where('user_id', auth()->id())->latest()->get()]);
    }

    public function store(StoreComplaintRequest $r): RedirectResponse
    {
        Complaint::create(['user_id' => auth()->id(), ...$r->validated(), 'status' => 'open']);

        return back()->with('success', __('messages.complaint_sent'));
    }
}
