@extends('layouts.app')
@section('content')
<div class="panel" style="max-width:480px;margin:auto"><h1>Jisajili</h1><p class="muted">Fungua akaunti ili uhifadhi anwani zako.</p>
<form method="POST" action="{{ url('/register') }}">@csrf
<div class="field"><label for="name">Jina</label><input id="name" name="name" value="{{ old('name') }}" required autofocus></div>
<div class="field"><label for="email">Barua pepe</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
<div class="field"><label for="phone">Namba ya Simu</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="0712 345 678"><small class="muted">Tumia namba ya Tanzania.</small></div>
<div class="field"><label for="password">Nywila</label><input id="password" name="password" type="password" minlength="8" required></div>
<div class="field"><label for="password_confirmation">Thibitisha Nywila</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required></div>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<button class="btn" type="submit">Jisajili</button></form><p>Una akaunti? <a href="{{ route('login') }}">Ingia</a></p></div>
@endsection
