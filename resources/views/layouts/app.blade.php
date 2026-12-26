<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'Deliveric' }}</title><link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}"></head><body>
@php $menu = \App\Support\Menu::for(auth()->user()); $section = collect($menu)->firstWhere('on', true); @endphp
<header class="bar"><a class="brand" href="/">Deliveric</a>
<form method="get" action="{{ route('shipments.index') }}" class="quick">@if(auth()->user()->allowed('shipments.view'))<input type="search" name="q" placeholder="Waybill, mobile, order id">@endif</form>
<form method="post" action="{{ route('logout') }}" class="who">@csrf<span>{{ auth()->user()->name }}</span><button>Sign out</button></form></header>
<nav class="sections"><a href="/" class="{{ request()->is('/') ? 'on' : '' }}">Home</a>
@foreach($menu as $m)<a href="{{ $m['url'] }}" class="{{ $m['on'] ? 'on' : '' }}">{{ $m['title'] }}</a>@endforeach</nav>
@if($section)<nav class="sub">@foreach($section['items'] as $i)<a href="{{ $i['url'] }}" class="{{ $i['on'] ? 'on' : '' }} {{ $i['soon'] ? 'soon' : '' }}">{{ $i['title'] }}</a>@endforeach</nav>@endif
<main class="main">
@if(session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="flash err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@if(session('rejected'))<div class="flash err"><b>Not updated:</b>@foreach(session('rejected') as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('content')
</main></body></html>
