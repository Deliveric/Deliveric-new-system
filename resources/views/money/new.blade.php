@extends('layouts.app')@section('content')
<div class="top"><h2>New {{ $type==='payment'?'payment':'collection' }} report</h2><a class="btn sec" href="{{ route('money.reports',$type) }}">Back</a></div>
<form method="get" class="card row filters"><select name="party" onchange="this.form.submit()"><option value="">Choose {{ $type==='payment'?'shipper':'courier' }}…</option>@foreach($parties as $k=>$n)<option value="{{ $k }}" @selected($id==$k)>{{ $n }}</option>@endforeach</select><button class="btn sec">Show</button></form>
@if($id)
@if($type==='payment')<p class="mute">Only shipments whose cash is already received from the courier.</p>@endif
<form method="post" action="{{ route('money.create',$type) }}" style="margin-top:12px">@csrf<input type="hidden" name="party" value="{{ $id }}">
@include('money.rows', ['pick' => true])
@if($rows->isNotEmpty())<div class="card" style="margin-top:12px">
<p>All ticked: collected <b>{{ number_format($rows->sum('collected'),2) }}</b> · fees <b>{{ number_format($rows->sum('fee_charged'),2) }}</b> · {{ $type==='payment' ? 'net' : 'commission' }} <b>{{ number_format($type==='payment' ? $rows->sum('collected')-$rows->sum('fee_charged') : $rows->sum('commission'),2) }}</b></p>
@if($type==='collection')<label class="plain"><input type="checkbox" name="keeps" value="1"> The courier keeps the commission from this cash</label>@endif
<p><button class="btn">Create report</button></p></div>@endif
</form>@endif @endsection
