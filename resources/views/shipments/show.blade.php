@extends('layouts.app')@section('content')
@php $manage = auth()->user()->allowed('shipments.manage'); @endphp
<div class="top"><h2>Shipment {{ $s->waybill }} <span class="tag">{{ $s->status->name }}</span></h2><div class="row">
<a class="btn sec" href="{{ route('shipments.index') }}">Back</a><a class="btn sec" href="{{ route('shipments.print',$s) }}" target="_blank">Print waybill</a>
@if($manage && !$s->locked())<a class="btn sec" href="{{ route('shipments.edit',$s) }}">Edit</a>@endif
@if($manage && $s->status_id===1)<form method="post" action="{{ route('shipments.destroy',$s) }}" onsubmit="return confirm('Delete this shipment?')">@csrf @method('DELETE')<button class="btn red">Delete</button></form>@endif
</div></div>
<div class="card grid">
@foreach(['Consignee'=>$s->consignee_name,'Mobile'=>trim($s->mobile.'  '.$s->mobile2),'Address'=>$s->address,'Area'=>$s->area->governorate.' · '.$s->area->name,
'Shipper'=>$s->shipper->name,'COD'=>number_format($s->cod,2),'Delivery fee'=>number_format($s->delivery_fee,2),'Return fee'=>number_format($s->return_fee,2),
'Weight'=>$s->weight.' kg','Order id'=>$s->order_id,'Courier'=>$s->courier?->name,'Warehouse'=>$s->warehouse?->name,'Item name'=>$s->product_name,'Quantity'=>$s->quantity,'Size'=>$s->size,'Service type'=>$s->service_type,'Client id'=>$s->client_id,
'Email'=>$s->email,'Location'=>$s->location,'Sender'=>trim($s->sender_name.'  '.$s->sender_phone),'Sender address'=>$s->sender_address,'Description'=>$s->description,'Notes'=>$s->notes] as $k=>$val)
<div><label class="mute">{{ $k }}</label><div dir="auto">{{ $val ?: '—' }}</div></div>@endforeach
</div>
@if($manage && $next->isNotEmpty())
<form class="card" style="margin-top:12px" method="post" enctype="multipart/form-data" action="{{ route('shipments.status',$s) }}">@csrf
<h3>Change status</h3>
@include('shipments.status-fields', ['options' => $next])
<label>Photo (optional, up to 2 MB)</label><input type="file" name="photo" accept="image/*">
<p><button class="btn">Update status</button></p></form>
@endif
<div class="card" style="margin-top:12px;overflow:auto"><h3>History</h3><table><tbody>
@foreach($s->logs as $l)<tr><td>{{ $l->created_at->format('d/m/Y H:i') }}</td><td><b>{{ $l->status->name }}</b><div class="mute">{{ $l->action }}</div></td>
<td>{{ $l->user?->name }}</td><td>{{ collect([$l->courier?->name, $l->warehouse?->name])->filter()->join(' · ') }}</td>
<td dir="auto">{{ collect([$l->reason?->name, $l->note])->filter()->join(' — ') }}@if($l->photo)<div><img src="{{ $l->photo }}" alt="Photo" style="max-width:140px"></div>@endif</td></tr>@endforeach
</tbody></table></div>@endsection
