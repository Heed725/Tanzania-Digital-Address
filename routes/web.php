<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MyAddressController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\AdminSmsController;
use App\Http\Controllers\AddressLifecycleController;
use App\Http\Controllers\AddressTransferController;
use App\Http\Controllers\AddressCorrectionController;
use App\Http\Controllers\AdminLifecycleController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\AdminIdentityRiskController;
use App\Http\Controllers\PublicController;

Route::get('/', [PublicController::class, 'home']);
Route::get('/health', [PublicController::class, 'health'])->middleware('throttle:health');
Route::get('/a/{digitalAddress}', [PublicController::class, 'address'])->middleware('throttle:public-address');
Route::get('/a/{digitalAddress}/certificate', [CertificateController::class, 'download'])->name('addresses.certificate');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account/security', [AccountSecurityController::class, 'show'])->name('account.security');
    Route::post('/account/phone', [AccountSecurityController::class, 'updatePhone'])->name('account.phone.update');
    Route::post('/account/phone/send-otp', [AccountSecurityController::class, 'sendOtp'])->middleware('throttle:otp-send')->name('account.phone.send-otp');
    Route::post('/account/phone/verify', [AccountSecurityController::class, 'verify'])->name('account.phone.verify');
    Route::get('/my-addresses', [MyAddressController::class, 'index'])->name('my-addresses');
    Route::get('/my-addresses/{address}', [MyAddressController::class, 'show'])->name('my-addresses.show');
    Route::post('/addresses/{address}/claim', [MyAddressController::class, 'claim'])->name('addresses.claim');
    Route::post('/addresses/by-digital/{digitalAddress}/claim', [MyAddressController::class, 'claimDigital'])->name('addresses.claim-digital');
    Route::get('/my-addresses/{address}/verification/{verificationRequest}/evidence/{evidence}', [MyAddressController::class, 'evidence'])->name('my-addresses.evidence');
    Route::post('/my-addresses/{address}/verification', [VerificationController::class, 'store'])->name('verification.store');
    Route::patch('/my-addresses/{address}/metadata', [AddressLifecycleController::class, 'update'])->name('addresses.metadata.update');
    Route::post('/my-addresses/{address}/archive', [AddressLifecycleController::class, 'archive'])->name('addresses.archive');
    Route::post('/my-addresses/{address}/transfer', [AddressTransferController::class, 'store'])->name('transfers.store');
    Route::get('/transfers', [AddressTransferController::class, 'index'])->name('transfers.index');
    Route::post('/transfers/{transfer}/accept', [AddressTransferController::class, 'accept'])->name('transfers.accept');
    Route::post('/transfers/{transfer}/reject', [AddressTransferController::class, 'reject'])->name('transfers.reject');
    Route::post('/transfers/{transfer}/cancel', [AddressTransferController::class, 'cancel'])->name('transfers.cancel');
    Route::post('/my-addresses/{address}/corrections', [AddressCorrectionController::class, 'store'])->name('corrections.store');
    Route::get('/account/identity', [IdentityController::class, 'show'])->name('account.identity');
    Route::post('/account/identity', [IdentityController::class, 'store'])->middleware('throttle:identity-submit')->name('account.identity.store');
    Route::get('/account/identity/{profile}/evidence/{evidence}', [IdentityController::class, 'evidence'])->name('account.identity.evidence');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/verifications', [AdminDashboardController::class, 'verifications'])->name('verifications');
    Route::get('/verifications/{verificationRequest}', [AdminDashboardController::class, 'showVerification'])->name('verifications.show');
    Route::get('/verifications/{verificationRequest}/evidence/{evidence}', [AdminDashboardController::class, 'evidence'])->name('verifications.evidence');
    Route::post('/verifications/{verificationRequest}/approve', [AdminDashboardController::class, 'approve'])->name('verifications.approve');
    Route::post('/verifications/{verificationRequest}/reject', [AdminDashboardController::class, 'reject'])->name('verifications.reject');
    Route::get('/sms', [AdminSmsController::class, 'index'])->name('sms.index');
    Route::get('/sms/{smsMessage}', [AdminSmsController::class, 'show'])->name('sms.show');
    Route::get('/transfers', [AdminLifecycleController::class, 'transfers'])->name('transfers.index');
    Route::post('/transfers/{transfer}/approve', [AdminLifecycleController::class, 'approveTransfer'])->name('transfers.approve');
    Route::post('/transfers/{transfer}/reject', [AdminLifecycleController::class, 'rejectTransfer'])->name('transfers.reject');
    Route::get('/corrections', [AdminLifecycleController::class, 'corrections'])->name('corrections.index');
    Route::get('/corrections/{correction}', [AdminLifecycleController::class, 'showCorrection'])->name('corrections.show');
    Route::post('/corrections/{correction}/approve', [AdminLifecycleController::class, 'approveCorrection'])->name('corrections.approve');
    Route::post('/corrections/{correction}/reject', [AdminLifecycleController::class, 'rejectCorrection'])->name('corrections.reject');
    Route::get('/addresses', [AdminLifecycleController::class, 'addresses'])->name('addresses.index');
    Route::get('/addresses/{address}', [AdminLifecycleController::class, 'showAddress'])->name('addresses.show');
    Route::get('/identities', [AdminIdentityRiskController::class, 'identities'])->name('identities.index');
    Route::get('/identities/{profile}', [AdminIdentityRiskController::class, 'identity'])->name('identities.show');
    Route::post('/identities/{profile}/approve', [AdminIdentityRiskController::class, 'approve'])->name('identities.approve');
    Route::post('/identities/{profile}/reject', [AdminIdentityRiskController::class, 'reject'])->name('identities.reject');
    Route::get('/risk', [AdminIdentityRiskController::class, 'risk'])->name('risk.index');
    Route::get('/risk/{user}', [AdminIdentityRiskController::class, 'riskUser'])->name('risk.show');
    Route::post('/risk/{user}/suspend', [AdminIdentityRiskController::class, 'suspend'])->name('risk.suspend');
    Route::post('/risk/{user}/unsuspend', [AdminIdentityRiskController::class, 'unsuspend'])->name('risk.unsuspend');
});
