<?php

namespace App\Http\Controllers;

use App\Services\PhoneNumberService;
use App\Services\PhoneVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AccountSecurityController extends Controller
{
    public function __construct(
        private readonly PhoneNumberService $phoneNumberService,
        private readonly PhoneVerificationService $phoneVerificationService,
    ) {}

    public function show(): View
    {
        return view('account.security', ['user' => auth()->user()]);
    }

    public function updatePhone(Request $request): RedirectResponse
    {
        try {
            $phone = $this->phoneNumberService->normalizeTanzaniaPhone($request->string('phone')->toString());
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['phone' => $exception->getMessage()])->withInput();
        }
        if (\App\Models\User::where('phone', $phone)->where('id', '<>', auth()->id())->exists()) {
            return back()->withErrors(['phone' => 'Namba hii ya simu tayari inatumika.'])->withInput();
        }
        auth()->user()->update(['phone' => $phone, 'phone_verified_at' => null]);
        return back()->with('success', 'Namba imehifadhiwa. Tuma OTP ili kuithibitisha.');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'string', 'max:24']]);
        try {
            $phone = $this->phoneNumberService->normalizeTanzaniaPhone($request->string('phone')->toString());
            $this->phoneVerificationService->send(auth()->user(), $phone);
            auth()->user()->update(['phone' => $phone, 'phone_verified_at' => null]);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['phone' => $exception->getMessage()])->withInput();
        }
        return back()->with('success', 'OTP imetumwa kwenye namba yako.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'digits:6']]);
        try {
            $this->phoneVerificationService->verify(auth()->user(), $validated['code']);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            throw $exception;
        }
        return back()->with('success', 'Namba yako ya simu imethibitishwa.');
    }
}
