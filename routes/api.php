<?php

use App\Http\Controllers\AddressController;
use Illuminate\Support\Facades\Route;

Route::post('/addresses', [AddressController::class, 'store'])->middleware(['web','throttle:address-register']);
Route::get('/addresses/{digitalAddress}', [AddressController::class, 'show'])->middleware('throttle:public-address');
