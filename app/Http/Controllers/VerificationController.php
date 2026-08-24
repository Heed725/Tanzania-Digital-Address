<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function __construct(private readonly VerificationService $verificationService) {}

    public function store(Request $request, Address $address): RedirectResponse
    {
        app(\App\Services\SensitiveActionService::class)->ensureAllowed($request->user(),'require_identity_for_address_verification');
        $this->authorize('requestVerification', $address);
        if (!auth()->user()->phone_verified_at) {
            return back()->with('error', 'Thibitisha namba yako ya simu kabla ya kuomba uthibitisho wa anwani.');
        }
        $validated = $request->validate([
            'request_note' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'array', 'max:3'],
            'evidence.*' => ['file', 'max:5120', 'mimetypes:image/jpeg,image/png,application/pdf'],
        ]);
        $this->verificationService->submitRequest($address, auth()->id(), $validated['request_note'], $request->file('evidence', []));
        return back()->with('success', 'Uthibitisho unasubiri.');
    }
}
