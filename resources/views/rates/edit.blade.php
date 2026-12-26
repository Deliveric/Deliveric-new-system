@extends('layouts.app')@section('content')
<div class="top"><h2>{{ $list->name }} — per area</h2>
<div class="row"><a class="btn sec" href="{{ route('crud.edit',[$res,$list->id]) }}">List settings</a><a class="btn sec" href="{{ route('crud.index',$res) }}">Back</a></div></div>
<p class="mute">Leave both boxes empty to use the list default ({{ $list->default_amount }} / {{ $list->default_return_amount }}). Left box = {{ $list->type==='price'?'delivery fee':'commission' }} when delivered, right = when returned.</p>
<form method="get" class="row" style="margin-bottom:10px"><input type="text" name="q" value="{{ $term }}" placeholder="Filter areas…" style="width:220px"><button class="btn sec">Filter</button></form>
<form method="post" action="{{ route('rates.update',[$res,$list->id]) }}" class="card">@csrf @method('PUT')
<div class="row" style="margin-bottom:10px"><b>Set all shown areas to:</b>
<input type="number" step="0.01" min="0" name="bulk_amount" placeholder="delivered" style="width:110px"><input type="number" step="0.01" min="0" name="bulk_return" placeholder="returned" style="width:110px">
<label style="margin:0;font-weight:400"><input type="checkbox" name="apply_bulk" value="1"> apply</label></div>
<table class="rate"><thead><tr><th>Governorate</th><th>Area</th><th>Delivered</th><th>Returned</th></tr></thead><tbody>
@foreach($areas as $a)@php $it=$items[$a->id] ?? null; @endphp
<tr><td>{{ $a->governorate }}</td><td>{{ $a->name }}</td>
<td><input type="number" step="0.01" min="0" name="amount[{{ $a->id }}]" value="{{ $it?->amount }}"></td>
<td><input type="number" step="0.01" min="0" name="return_amount[{{ $a->id }}]" value="{{ $it?->return_amount }}"></td></tr>
@endforeach</tbody></table>
<p><button class="btn">Save prices</button></p></form>@endsection
