@extends('layouts.app')
@section('content')
<div class="panel" style="max-width:480px;margin:auto"><h1>Ingia</h1><p class="muted">Ingia ili uhifadhi na usimamie anwani zako.</p>
<form method="POST" action="{{ url('/login') }}">@csrf
<div class="field"><label for="email">Barua pepe</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus></div>
<div class="field"><label for="password">Nywila</label><input id="password" name="password" type="password" required></div>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<button class="btn" type="submit">Ingia</button></form><p>Huna akaunti? <a href="{{ route('register') }}">Jisajili</a></p></div>
@endsection
