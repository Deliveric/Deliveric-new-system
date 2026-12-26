<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'Deliveric' }}</title><link rel="stylesheet" href="/css/app.css"></head><body>
<nav class="side"><h1>Deliver<b>ic</b></h1>
<a href="/" class="{{ request()->is('/') ? 'on' : '' }}">Home</a>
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
@if($errors->has('delete'))<div class="flash err">{{ $errors->first('delete') }}</div>@endif
@yield('content')
</main></body></html>
