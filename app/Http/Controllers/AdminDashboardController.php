<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\AddressVerificationRequest;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\VerificationEvidence;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use App\Models\SmsMessage;
use App\Models\AddressTransferRequest;
use App\Models\AddressCorrectionRequest;
use App\Models\IdentityProfile;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly VerificationService $verificationService) {}

    public function index(): View
    {
        return view('admin.dashboard', ['metrics' => [
            'registered' => Address::where('status', 'active')->count(),
            'claimed' => Address::whereNotNull('user_id')->count(),
            'unclaimed' => Address::whereNull('user_id')->count(),
            'pending' => AddressVerificationRequest::where('status', 'pending')->count(),
            'verified' => Address::where('verification_status', 'verified')->count(),
            'rejected' => AddressVerificationRequest::where('status', 'rejected')->count(),
            'users' => User::count(),
            'verified_phone_users' => User::whereNotNull('phone_verified_at')->count(),
            'unverified_phone_users' => User::whereNull('phone_verified_at')->count(),
            'sms_queued' => SmsMessage::where('status', 'queued')->count(),
            'sms_sent' => SmsMessage::where('status', 'sent')->count(),
            'sms_delivered' => SmsMessage::where('status', 'delivered')->count(),
            'sms_failed' => SmsMessage::where('status', 'failed')->count(),
            'active_addresses' => Address::where('status', 'active')->count(),
            'residential' => Address::where('address_type', 'residential')->count(),
            'business' => Address::where('address_type', 'business')->count(),
            'office' => Address::where('address_type', 'office')->count(),
            'pending_transfers' => AddressTransferRequest::whereIn('status', ['pending', 'accepted'])->count(),
            'pending_corrections' => AddressCorrectionRequest::where('status', 'pending')->count(),
            'archived' => Address::where('status', 'archived')->count(),
            'superseded' => Address::where('status', 'superseded')->count(),
            'pending_identities' => IdentityProfile::where('verification_status', 'pending')->count(),
            'high_risk_users' => User::where('risk_level', 'high')->count(),
        ]]);
    }

    public function verifications(Request $request): View
    {
        $query = AddressVerificationRequest::with(['address', 'requester']);
        $status = $request->input('status', 'pending');
        if ($status !== 'all') $query->where('status', $status);
        if ($request->filled('search')) $query->whereHas('address', fn ($q) => $q->where('digital_address', 'like', '%'.$request->input('search').'%'));
        return view('admin.verifications', ['requests' => $query->latest()->paginate(15)->withQueryString(), 'status' => $status]);
    }

    public function showVerification(AddressVerificationRequest $verificationRequest): View
    {
        return view('admin.verification-show', ['request' => $verificationRequest->load(['address.auditLogs', 'address.verificationRequests', 'evidence', 'requester', 'reviewer'])]);
    }

    public function evidence(AddressVerificationRequest $verificationRequest, VerificationEvidence $evidence): Response
    {
        abort_unless($evidence->verification_request_id === $verificationRequest->id, 404);
        abort_unless(Storage::disk('local')->exists($evidence->stored_path), 404);
        $safeName = str_replace(["\r", "\n", '"'], '_', basename($evidence->original_name));
        return response(Storage::disk('local')->get($evidence->stored_path), 200, [
            'Content-Type' => $evidence->mime_type,
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, AddressVerificationRequest $verificationRequest): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $validated = $request->validate(['admin_note' => ['nullable', 'string', 'max:2000']]);
        $this->verificationService->approve($verificationRequest, auth()->id(), $validated['admin_note'] ?? null);
        return back()->with('success', 'Anwani imethibitishwa.');
    }

    public function reject(Request $request, AddressVerificationRequest $verificationRequest): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $validated = $request->validate(['admin_note' => ['required', 'string', 'max:2000']]);
        $this->verificationService->reject($verificationRequest, auth()->id(), $validated['admin_note']);
        return back()->with('success', 'Ombi limekataliwa.');
    }
}
