@extends('layouts.app')@section('content')
<div class="top"><h2>{{ $list->name }} — per area</h2>
<div class="row"><a class="btn sec" href="{{ route('crud.edit',[$res,$list->id]) }}">List settings</a><a class="btn sec" href="{{ route('crud.index',$res) }}">Back</a></div></div>
<p class="mute">Leave a row empty to use the list default ({{ $list->default_amount }} / {{ $list->default_return_amount }}). Each column is the {{ $list->type==='price'?'fee':'commission' }} for that outcome.</p>
<form method="get" class="row" style="margin-bottom:10px"><input type="text" name="q" value="{{ $term }}" placeholder="Filter areas…" style="width:220px"><button class="btn sec">Filter</button></form>
<form method="post" action="{{ route('rates.update',[$res,$list->id]) }}" class="card">@csrf @method('PUT')
@php $cols = ['amount'=>'Delivered','return_amount'=>'Returned','undelivered_amount'=>'Un-Delivered','cancelled_amount'=>'Cancelled','refused_amount'=>'Refused','paid_return_amount'=>'Returned & paid']; @endphp
<p class="row"><b>Fill the first row and tick to apply to all shown areas:</b> <label class="plain"><input type="checkbox" name="apply_bulk" value="1"> apply</label></p>
<div style="overflow:auto"><table class="rate"><thead><tr><th>Governorate</th><th>Area</th>@foreach($cols as $t)<th>{{ $t }}</th>@endforeach</tr></thead><tbody>
<tr><td colspan="2"><b>All shown areas</b></td>@foreach($cols as $c=>$t)<td><input type="number" step="0.01" min="0" name="bulk[{{ $c }}]"></td>@endforeach</tr>
@foreach($areas as $a)@php $it=$items[$a->id] ?? null; @endphp
<tr><td>{{ $a->governorate }}</td><td>{{ $a->name }}</td>
@foreach($cols as $c=>$t)<td><input type="number" step="0.01" min="0" name="{{ $c }}[{{ $a->id }}]" value="{{ $it?->$c }}"></td>@endforeach</tr>
@endforeach</tbody></table></div>
<p><button class="btn">Save prices</button></p></form>@endsection
