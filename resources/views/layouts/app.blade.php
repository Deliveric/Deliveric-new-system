<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'Deliveric' }}</title><link rel="stylesheet" href="/css/app.css"></head><body>
<nav class="side"><h1>Deliver<b>ic</b></h1>
<a href="/" class="{{ request()->is('/') ? 'on' : '' }}">Home</a>
@if(auth()->user()->allowed('shipments.view'))<a href="{{ route('shipments.index') }}" class="{{ request()->is('shipments*') ? 'on' : '' }}">Shipments</a>@endif
@foreach(config('deliveric.menu') as $group => $keys)
  @php $vis = collect($keys)->filter(fn($k) => auth()->user()->allowed("$k.view")); @endphp
  @if($vis->isNotEmpty())<h6>{{ $group }}</h6>
    @foreach($vis as $k)<a href="{{ route('crud.index',$k) }}" class="{{ request()->is("r/$k*") ? 'on' : '' }}">{{ config("deliveric.resources.$k.title") }}</a>@endforeach
  @endif
@endforeach
<h6>{{ auth()->user()->name }}</h6>
<form method="post" action="{{ route('logout') }}" style="padding:0 18px">@csrf<button class="btn sec sm">Sign out</button></form>
</nav>
<main class="main">
@if(session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="flash err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@if(session('rejected'))<div class="flash err"><b>Not updated:</b>@foreach(session('rejected') as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('content')
</main></body></html>
