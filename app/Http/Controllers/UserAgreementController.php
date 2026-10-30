<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptUserAgreementRequest;
use App\Services\UserAgreementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserAgreementController extends Controller
{
    public function show(Request $request, UserAgreementService $agreements): View|RedirectResponse
    {
        if ($agreements->hasCurrentAgreement($request->user())) {
            return redirect()->intended(route('dashboard'));
        }

        return view('agreements.show', [
            'versions' => $agreements->currentVersions(),
        ]);
    }

    public function store(
        AcceptUserAgreementRequest $request,
        UserAgreementService $agreements
    ): RedirectResponse {
        $agreements->acknowledge($request->user());

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Thank you. Your acknowledgment has been recorded.');
    }

    public function decline(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'You have been logged out. No acknowledgment was recorded.');
    }
}
