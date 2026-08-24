<?php

namespace App\Http\Controllers;

use App\Models\IdentityProfile;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\AddressNotificationService;
use App\Services\IdentityService;
use App\Services\RiskAssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminIdentityRiskController extends Controller
{
    public function __construct(private readonly IdentityService $identities, private readonly RiskAssessmentService $risk, private readonly AddressNotificationService $notifications) {}

    public function identities(Request $r): View
    {
        $q = IdentityProfile::with('user');
        $status = $r->input('status', 'pending');
        if ($status !== 'all') {
            $q->where('verification_status', $status);
        }if ($r->filled('search')) {
            $q->where(function ($x) use ($r) {
                $x->where('full_name', 'like', '%'.$r->search.'%')->orWhere('user_id', $r->search);
            });
        }

return view('admin.identities.index', ['profiles' => $q->latest()->paginate(15)->withQueryString(), 'status' => $status]);
    }

    public function identity(IdentityProfile $profile): View
    {
        return view('admin.identities.show', ['profile' => $profile->load(['user', 'evidence']), 'risk' => $this->risk->assessUser($profile->user)]);
    }

    public function approve(IdentityProfile $profile): RedirectResponse
    {
        $this->identities->approve($profile, auth()->user());

        return back()->with('success', 'Utambulisho umethibitishwa.');
    }

    public function reject(Request $r, IdentityProfile $profile): RedirectResponse
    {
        $v = $r->validate(['rejection_reason' => ['required', 'string', 'max:1000'], 'internal_admin_note' => ['nullable', 'string', 'max:2000']]);
        $this->identities->reject($profile, $r->user(), $v['rejection_reason'], $v['internal_admin_note'] ?? null);

        return back()->with('success', 'Ombi limekataliwa.');
    }

    public function risk(Request $r): View
    {
        $users = User::whereIn('risk_level', ['medium', 'high'])->latest('risk_assessed_at')->paginate(20);

        return view('admin.risk.index', ['users' => $users, 'events' => SecurityEvent::with('user')->latest('created_at')->limit(25)->get()]);
    }

    public function riskUser(User $user): View
    {
        return view('admin.risk.show', ['target' => $user->load(['identityProfile', 'addresses', 'incomingTransfers', 'securityEvents']), 'risk' => $this->risk->assessUser($user)]);
    }

    public function suspend(Request $r, User $user): RedirectResponse
    {
        $v = $r->validate(['reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($user, $v) {
            $user->lockForUpdate()->find($user->id)?->update(['review_status' => 'suspended', 'suspension_reason' => $v['reason'], 'suspended_at' => now()]);
            SecurityEvent::create(['user_id' => $user->id, 'event_type' => 'account_suspended', 'risk_level' => $user->risk_level]);
        });
        $this->notifications->sendAccountSuspended($user);

        return back()->with('success', 'Akaunti imesimamishwa.');
    }

    public function unsuspend(Request $r, User $user): RedirectResponse
    {
        DB::transaction(function () use ($user) {
            $user->update(['review_status' => 'normal', 'suspension_reason' => null, 'suspended_at' => null]);
            SecurityEvent::create(['user_id' => $user->id, 'event_type' => 'account_unsuspended', 'risk_level' => 'low']);
        });

        return back()->with('success','Akaunti imerejeshwa.');
    }
}
