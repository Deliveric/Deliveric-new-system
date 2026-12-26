@extends('layouts.app')@section('content')
<div class="top"><h2>Home</h2></div>
@if(auth()->user()->allowed('shipments.view'))
<div class="cards">
@foreach([1 => 'Pickup requests', 3 => 'In warehouse', 4 => 'Out for delivery', 100 => 'On hold', 130 => 'Customer service review'] as $id => $label)
<a class="card" href="{{ route('shipments.index', ['status_id' => $id]) }}"><b>{{ \App\Models\Shipment::where('status_id', $id)->count() }}</b>{{ $label }}</a>
@endforeach
<a class="card" href="{{ route('shipments.index') }}"><b>{{ \App\Models\Shipment::count() }}</b>All shipments</a>
</div>
@endif
<h3 style="margin-top:22px">Setup</h3>
<div class="cards">
@foreach(config('deliveric.resources') as $k => $r)
  @if(auth()->user()->allowed("$k.view"))
  @php $q=($r['model'])::query(); if(!empty($r['scope'])) $q->where($r['scope']); @endphp
  <a class="card" href="{{ route('crud.index',$k) }}"><b>{{ $q->count() }}</b>{{ $r['title'] }}</a>
  @endif
@endforeach
</div>@endsection
