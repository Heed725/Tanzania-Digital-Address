<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\AddressAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\AddressVerificationRequest;
use App\Models\VerificationEvidence;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MyAddressController extends Controller
{
    public function index(): View
    {
        $query = auth()->user()->addresses();
        if (request()->filled('status')) $query->where('status', request('status'));
        if (request()->filled('type')) $query->where('address_type', request('type'));
        return view('addresses.index', ['addresses' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function show(Address $address): View
    {
        $this->authorize('view', $address);
        return view('addresses.show', ['address' => $address->load(['verificationRequests.evidence', 'auditLogs', 'transferRequests.recipient', 'correctionRequests', 'supersededBy'])]);
    }

    public function claim(Request $request, Address $address): RedirectResponse|JsonResponse
    {
        app(\App\Services\SensitiveActionService::class)->ensureAllowed($request->user());
        if (!$request->user()->can('claim', $address)) app(\App\Services\RiskAssessmentService::class)->recordSecurityEvent($request->user(), 'address_claim_failed', 'low', ['address_id' => $address->id], $request->ip());
        $this->authorize('claim', $address);
        if (!auth()->user()->phone_verified_at) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Thibitisha namba yako ya simu kabla ya kudai anwani.'], 403)
                : back()->with('error', 'Thibitisha namba yako ya simu kabla ya kudai anwani.');
        }
        $claimed = DB::transaction(function () use ($address) {
            $locked = Address::whereKey($address->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== null) return false;
            $locked->update(['user_id' => auth()->id()]);
            AddressAuditLog::create(['address_id' => $locked->id, 'user_id' => auth()->id(), 'action' => 'address_claimed']);
            return true;
        });

        $message = $claimed ? 'Anwani imedaiwa kikamilifu.' : 'Anwani hii tayari imedaiwa.';
        return $request->expectsJson()
            ? response()->json(['success' => $claimed, 'message' => $message], $claimed ? 200 : 409)
            : back()->with($claimed ? 'success' : 'error', $message);
    }

    public function claimDigital(string $digitalAddress): RedirectResponse
    {
        $address = Address::whereRaw('LOWER(digital_address) = ?', [strtolower($digitalAddress)])->firstOrFail();
        return $this->claim(request(), $address);
    }

    public function evidence(Address $address, AddressVerificationRequest $verificationRequest, VerificationEvidence $evidence): Response
    {
        $this->authorize('view', $address);
        abort_unless($verificationRequest->address_id === $address->id && $evidence->verification_request_id === $verificationRequest->id, 404);
        abort_unless(Storage::disk('local')->exists($evidence->stored_path), 404);
        $safeName = str_replace(["\r", "\n", '"'], '_', basename($evidence->original_name));
        return response(Storage::disk('local')->get($evidence->stored_path), 200, ['Content-Type' => $evidence->mime_type, 'Content-Disposition' => 'inline; filename="'.$safeName.'"', 'X-Content-Type-Options' => 'nosniff']);
    }
}
