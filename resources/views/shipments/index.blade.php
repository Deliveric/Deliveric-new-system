@extends('layouts.app')@section('content')
@php $manage = auth()->user()->allowed('shipments.manage'); @endphp
<div class="top"><h2>Shipments</h2><div class="row">
<a class="btn sec" href="{{ route('shipments.export', request()->query()) }}">Export Excel</a>
@if($manage)<a class="btn sec" href="{{ route('shipments.import') }}">Import</a><a class="btn" href="{{ route('shipments.create') }}">+ New shipment</a>@endif
</div></div>
<form method="get" class="card row filters">
<input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Waybill, mobile, order id, name">
<select name="status_id"><option value="">All statuses</option>@foreach($statuses as $x)<option value="{{ $x->id }}" @selected(($f['status_id'] ?? '')==$x->id)>{{ $x->name }}</option>@endforeach</select>
@foreach(['shipper_id'=>['All shippers',$shippers],'courier_id'=>['All couriers',$couriers],'warehouse_id'=>['All warehouses',$warehouses]] as $name=>[$all,$list])
<select name="{{ $name }}"><option value="">{{ $all }}</option>@foreach($list as $id=>$n)<option value="{{ $id }}" @selected(($f[$name] ?? '')==$id)>{{ $n }}</option>@endforeach</select>
@endforeach
<span class="dates">From <input type="date" name="from" value="{{ $f['from'] ?? '' }}"> To <input type="date" name="to" value="{{ $f['to'] ?? '' }}"></span>
<button class="btn sec">Filter</button></form>
<form method="post" action="{{ route('shipments.bulk') }}">@csrf
<div class="card" style="overflow:auto;margin-top:12px"><table><thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.pick').forEach(c=>c.checked=this.checked)"></th>
<th>Waybill</th><th>Consignee</th><th>Area</th><th>Shipper</th><th>COD</th><th>Status</th><th>Courier</th><th>Created</th></tr></thead><tbody>
@forelse($rows as $s)<tr><td><input type="checkbox" class="pick" name="ids[]" value="{{ $s->id }}"></td>
<td><a href="{{ route('shipments.show',$s) }}">{{ $s->waybill }}</a></td><td dir="auto">{{ $s->consignee_name }}<div class="mute">{{ $s->mobile }}</div></td>
<td>{{ $s->area->name }}</td><td>{{ $s->shipper->name }}</td><td>{{ number_format($s->cod,2) }}</td><td><span class="tag">{{ $s->status->name }}</span></td>
<td>{{ $s->courier?->name }}</td><td>{{ $s->created_at->format('d/m H:i') }}</td></tr>
@empty<tr><td colspan="9" class="mute">No shipments.</td></tr>@endforelse
</tbody></table></div>
<p>{{ $rows->total() }} shipment(s) {{ $rows->links() }}</p>
<div class="card"><h3>Bulk actions</h3>
<label>Scan or paste waybills (added to the ticked rows)</label><textarea name="waybills" rows="3">{{ old('waybills') }}</textarea>
@if($manage)
@include('shipments.status-fields', ['options' => $statuses])
<p class="row"><button class="btn" name="action" value="status">Change status</button>
<button class="btn sec" name="action" value="courier">Assign courier</button>
<button class="btn sec" name="action" value="warehouse">Move warehouse</button>
<button class="btn sec" name="action" value="print" formtarget="_blank">Print waybills</button></p>
@else<p><button class="btn sec" name="action" value="print" formtarget="_blank">Print waybills</button></p>@endif
</div></form>@endsection
