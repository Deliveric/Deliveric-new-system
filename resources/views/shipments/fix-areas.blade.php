@extends('layouts.app')@section('content')
<div class="top"><h2>Bulk fix areas</h2></div>
<form method="get" class="card row filters">
<input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Waybill, mobile, order id, name">
<select name="area_id"><option value="">All areas</option>@foreach($areas as $a)<option value="{{ $a->id }}" @selected(($f['area_id'] ?? '')==$a->id)>{{ $a->governorate }} — {{ $a->name }}</option>@endforeach</select>
<label class="plain"><input type="checkbox" name="suggested" value="1" @checked(!empty($f['suggested']))> Only with a suggestion</label>
<button class="btn sec">Filter</button></form>
<form method="post" action="{{ route('shipments.areas.save') }}">@csrf
<p class="mute">Open shipments, newest first (up to 500).</p>
<div class="card" style="overflow:auto"><table><thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.pick').forEach(c=>c.checked=this.checked)"></th><th>Waybill</th><th>Address</th><th>Current area</th><th>Suggested</th></tr></thead><tbody>
@forelse($rows as $s)<tr><td><input type="checkbox" class="pick" name="ids[]" value="{{ $s->id }}"></td>
<td><a href="{{ route('shipments.show',$s) }}">{{ $s->waybill }}</a></td><td dir="auto">{{ $s->address }}</td><td>{{ $s->area->name }}</td>
<td>@if($x = $suggest[$s->id] ?? null)<span class="tag">{{ $x->name }}</span><input type="hidden" name="suggest[{{ $s->id }}]" value="{{ $x->id }}">@endif</td></tr>
@empty<tr><td colspan="5" class="mute">No shipments.</td></tr>@endforelse
</tbody></table></div>
<div class="card" style="margin-top:12px"><label>Move ticked shipments to</label>
<select name="target"><option value="">—</option>@foreach($areas as $a)<option value="{{ $a->id }}">{{ $a->governorate }} — {{ $a->name }}</option>@endforeach</select>
<p class="row"><button class="btn" name="mode" value="target">Move to this area</button>
<button class="btn sec" name="mode" value="suggested">Apply suggestions to ticked</button></p></div></form>@endsection
