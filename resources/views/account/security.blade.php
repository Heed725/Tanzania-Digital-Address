@extends('layouts.app')
@section('content')
<div class="panel" style="max-width:650px;margin:auto"><h1>Usalama wa Akaunti</h1><p><strong>{{ $user->name }}</strong><br><span class="muted">{{ $user->email }}</span></p>
<p><strong>Namba ya Simu:</strong> {{ $user->phone ?: 'Haijawekwa' }}</p><p><span class="badge {{ $user->phone_verified_at ? 'green' : '' }}">{{ $user->phone_verified_at ? 'MTUMIAJI AMETHIBITISHWA' : 'SIMU HAIJATHIBITISHWA' }}</span></p>
<p><strong>Utambulisho:</strong> {{ strtoupper($user->identityProfile?->verification_status ?? 'unverified') }} · <a href="{{ route('account.identity') }}">Angalia Hali</a></p><p><strong>Hali ya Akaunti:</strong> {{ strtoupper($user->review_status) }}</p>@if(in_array($user->review_status,['review_required','restricted','suspended']))<p class="error">Baadhi ya huduma za akaunti yako zinahitaji ukaguzi wa ziada.</p>@endif
<form method="POST" action="{{ route('account.phone.update') }}">@csrf<div class="field"><label for="phone">Ongeza/Badilisha Namba</label><input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0712 345 678" required><small class="muted">Tumia namba ya Tanzania.</small></div><button class="btn" type="submit">Hifadhi Namba</button></form>
@if($user->phone)<hr><form method="POST" action="{{ route('account.phone.send-otp') }}">@csrf<input type="hidden" name="phone" value="{{ $user->phone }}"><button class="btn secondary" type="submit">Tuma OTP</button></form>@if(app()->environment('local'))<p class="muted">Development mode: angalia `storage/logs/laravel.log` kupata OTP.</p>@endif
<hr><form method="POST" action="{{ route('account.phone.verify') }}">@csrf<div class="field"><label for="code">OTP ya tarakimu 6</label><input id="code" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required></div><button class="btn" type="submit">Thibitisha Namba</button></form>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
</div>
@endsection
