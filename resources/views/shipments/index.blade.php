@extends('layouts.app')@section('content')
@php $manage = auth()->user()->allowed('shipments.manage'); @endphp
<div class="top"><h2>{{ $title }}</h2><div class="row">
<a class="btn sec" href="{{ route('shipments.export', array_filter(['view' => $view]) + request()->query()) }}">Export Excel</a>
@if($manage)<a class="btn sec" href="{{ route('shipments.import') }}">Import</a><a class="btn" href="{{ route('shipments.create') }}">+ New shipment</a>@endif
</div></div>
<form method="get" class="card row filters">
<input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Waybill, mobile, order id, name">
<select name="status_id"><option value="">All statuses</option>@foreach($statuses as $x)<option value="{{ $x->id }}" @selected(($f['status_id'] ?? '')==$x->id)>{{ $x->name }}</option>@endforeach</select>
@foreach(['shipper_id'=>['All shippers',$shippers],'courier_id'=>['All couriers',$couriers],'warehouse_id'=>['All warehouses',$warehouses]] as $name=>[$all,$list])
<select name="{{ $name }}"><option value="">{{ $all }}</option>@foreach($list as $id=>$n)<option value="{{ $id }}" @selected(($f[$name] ?? '')==$id)>{{ $n }}</option>@endforeach</select>
@endforeach
@if($view==='operating' || $view==='late')<input type="number" min="0" name="age" value="{{ $f['age'] ?? '' }}" placeholder="Older than (days)">@endif
<span class="dates">From <input type="date" name="from" value="{{ $f['from'] ?? '' }}"> To <input type="date" name="to" value="{{ $f['to'] ?? '' }}"></span>
<button class="btn sec">Filter</button></form>
<form method="post" action="{{ route('shipments.bulk') }}">@csrf
<div class="card" style="overflow:auto;margin-top:12px"><table class="wide"><thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.pick').forEach(c=>c.checked=this.checked)"></th>
<th>Waybill</th><th>Date</th><th>Shipper Name</th><th>Consignee</th><th>Sender Area</th><th>Address</th><th>Item Name</th><th>Client Id</th><th>Order Id</th><th>Notes</th><th>Shipment Instructions</th><th>Warehouse</th><th>Governorate</th><th>Area</th><th>COD</th><th>Mobile 1</th><th>Mobile 2</th><th>Status</th><th>With User</th><th>Service</th><th>Last Update</th><th>Scheduled</th><th>Collected</th><th>Fee</th><th>Payment Report</th><th>Collection Report</th></tr></thead><tbody>
@forelse($rows as $s)<tr><td><input type="checkbox" class="pick" name="ids[]" value="{{ $s->id }}"></td>
<td dir="auto"><a href="{{ route('shipments.show',$s) }}">{{ $s->waybill }}</a></td><td dir="auto">{{ $s->created_at->format('d/m/Y H:i') }}</td><td dir="auto">{{ $s->shipper->name }}</td><td dir="auto">{{ $s->consignee_name }}</td><td dir="auto">{{ $s->shipper->area?->name }}</td><td dir="auto">{{ $s->address }}</td><td dir="auto">{{ $s->product_name }}</td><td dir="auto">{{ $s->client_id }}</td><td dir="auto">{{ $s->order_id }}</td><td dir="auto">{{ $s->notes }}</td><td dir="auto">{{ $s->description }}</td><td dir="auto">{{ $s->warehouse?->name }}</td><td dir="auto">{{ $s->area->governorate }}</td><td dir="auto">{{ $s->area->name }}</td><td dir="auto">{{ number_format($s->cod,2) }}</td><td dir="auto">{{ $s->mobile }}</td><td dir="auto">{{ $s->mobile2 }}</td><td dir="auto"><span class="tag">{{ $s->status->name }}</span></td><td dir="auto">{{ $s->courier?->name }}</td><td dir="auto">{{ $s->service_type }}</td><td dir="auto">{{ $s->updated_at->format('d/m/Y H:i') }}</td><td dir="auto">{{ $s->scheduled_for?->format('d/m/Y') }}</td><td>{{ $s->collected }}</td><td>{{ $s->fee_charged }}</td><td>{{ $s->payment_report_id }}</td><td>{{ $s->collection_report_id }}</td></tr>
@empty<tr><td colspan="27" class="mute">No shipments.</td></tr>@endforelse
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
