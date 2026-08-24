<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use App\Services\PhoneNumberService;
use App\Models\User;
use InvalidArgumentException;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            $candidate = User::where('email', $credentials['email'])->first();
            app(\App\Services\RiskAssessmentService::class)->recordSecurityEvent($candidate, 'login_failed', 'low', [], $request->ip());
            return back()->withErrors(['email' => 'Barua pepe au nywila si sahihi.'])->withInput($request->only('email'));
        }

        $request->session()->regenerate();
        return redirect()->intended('/');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, PhoneNumberService $phoneNumberService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:24'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        try {
            $phone = $phoneNumberService->normalizeTanzaniaPhone($validated['phone'] ?? null);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['phone' => $exception->getMessage()])->withInput();
        }
        if ($phone && User::where('phone', $phone)->exists()) {
            return back()->withErrors(['phone' => 'Namba hii ya simu tayari inatumika.'])->withInput();
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'user',
            'phone' => $phone,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->intended('/')->with('success', 'Akaunti yako imetengenezwa.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
