@extends('layouts.app')
@section('content')
<div class="panel"><h1>Marekebisho ya Anwani</h1><form method="GET"><select name="status">@foreach(['pending','approved','rejected','all'] as $option)<option @selected($status===$option)>{{ $option }}</option>@endforeach</select><button class="btn">Chuja</button></form>@forelse($corrections as $item)<article class="metric"><h2>{{ $item->address->digital_address }}</h2><p>{{ $item->correction_type }} · {{ $item->requester->name }} · {{ $item->created_at?->format('d M Y H:i') }}</p><span class="badge">{{ strtoupper($item->status) }}</span> <a href="{{ route('admin.corrections.show',$item) }}">Kagua</a></article>@empty<p>Hakuna maombi.</p>@endforelse{{ $corrections->links() }}</div>
@endsection
