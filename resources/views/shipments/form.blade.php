@extends('layouts.app')@section('content')
@php $edit = $s->exists; $v = fn($k, $d = '') => old($k, $edit ? $s->$k : $d); @endphp
<div class="top"><h2>{{ $edit ? "Edit shipment $s->waybill" : 'New shipment' }}</h2><a class="btn sec" href="{{ $edit ? route('shipments.show',$s) : route('shipments.index') }}">Back</a></div>
<form class="card" method="post" action="{{ $edit ? route('shipments.update',$s) : route('shipments.store') }}">@csrf @if($edit) @method('PUT') @endif
<div class="grid">
<div><label>Shipper</label><select name="shipper_id" required><option value="">—</option>@foreach($shippers as $id=>$n)<option value="{{ $id }}" @selected($v('shipper_id')==$id)>{{ $n }}</option>@endforeach</select></div>
<div><label>Consignee</label><input type="text" name="consignee_name" value="{{ $v('consignee_name') }}" dir="auto" required></div>
<div><label>Mobile</label><input type="text" name="mobile" value="{{ $v('mobile') }}" inputmode="tel" required></div>
<div><label>Mobile 2</label><input type="text" name="mobile2" value="{{ $v('mobile2') }}" inputmode="tel"></div>
<div><label>Area</label><select name="area_id" required><option value="">—</option>@foreach($areas->groupBy('governorate') as $g=>$list)<optgroup label="{{ $g }}">@foreach($list as $a)<option value="{{ $a->id }}" @selected($v('area_id')==$a->id)>{{ $a->name }}</option>@endforeach</optgroup>@endforeach</select></div>
<div><label>Address</label><input type="text" name="address" value="{{ $v('address') }}" dir="auto" required></div>
<div><label>COD (EGP)</label><input type="number" step="0.01" min="0" name="cod" value="{{ $v('cod', 0) }}"></div>
<div><label>Weight (kg)</label><input type="number" step="0.01" min="0" name="weight" value="{{ $v('weight', 1) }}"></div>
<div><label>Order id</label><input type="text" name="order_id" value="{{ $v('order_id') }}"></div>
<div><label>Description</label><input type="text" name="description" value="{{ $v('description') }}" dir="auto"></div>
<div><label>Notes</label><textarea name="notes" rows="2" dir="auto">{{ $v('notes') }}</textarea></div>
</div>
<p><button class="btn">Save</button></p></form>@endsection
