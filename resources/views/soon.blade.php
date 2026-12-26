@extends('layouts.app')@section('content')
<div class="top"><h2>{{ $item['title'] }}</h2><span class="tag">Coming in batch {{ $item['batch'] }}</span></div>
<div class="card">{{ $item['does'] }}</div>@endsection
