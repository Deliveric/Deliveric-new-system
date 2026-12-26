@extends('layouts.app')@section('content')
<div class="top"><h2>Home</h2></div>
<div class="cards">
@foreach(config('deliveric.resources') as $k => $r)
  @if(auth()->user()->allowed("$k.view"))
  @php $q=($r['model'])::query(); if(!empty($r['scope'])) $q->where($r['scope']); @endphp
  <a class="card" href="{{ route('crud.index',$k) }}"><b>{{ $q->count() }}</b>{{ $r['title'] }}</a>
  @endif
@endforeach
</div>@endsection
