<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'Deliveric' }}</title><link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}"></head><body>
@php $menu = \App\Support\Menu::for(auth()->user()); @endphp
<input type="checkbox" id="navtoggle" hidden>
<header class="bar"><label for="navtoggle" class="burger">&#9776; Menu</label><a class="brand" href="/">Deliveric</a>
<form method="get" action="{{ route('shipments.index') }}" class="quick">@if(auth()->user()->allowed('shipments.view'))<input type="search" name="q" placeholder="Waybill, mobile, order id">@endif</form>
<form method="post" action="{{ route('logout') }}" class="who">@csrf<span>{{ auth()->user()->name }}</span><button>Sign out</button></form></header>
<div class="shell">
<nav class="side"><a href="/" class="home {{ request()->is('/') ? 'on' : '' }}">Home</a>
@foreach($menu as $m)<details name="side" @if($m['on']) open class="on" @endif><summary>{{ $m['title'] }}</summary>
@foreach($m['items'] as $i)<a href="{{ $i['url'] }}" class="{{ $i['on'] ? 'on' : '' }} {{ $i['soon'] ? 'soon' : '' }}">{{ $i['title'] }}</a>@endforeach</details>
@endforeach</nav>
<main class="main">
@if(session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="flash err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@if(session('rejected'))<div class="flash err"><b>Not updated:</b>@foreach(session('rejected') as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('content')
</main></div></body></html>
