@extends('layouts.app')@section('content')
@php $manage = auth()->user()->allowed('money.manage'); @endphp
<div class="top"><h2>{{ ucfirst($report->type) }} report #{{ $report->id }}</h2><div class="row"><button class="btn sec" onclick="print()">Print</button><a class="btn sec" href="{{ route('money.export',$report) }}">Export Excel</a></div></div>
<div class="card"><p dir="auto"><b>{{ $report->party() }}</b> · {{ $report->created_at->format('d/m/Y H:i') }} · by {{ $report->creator?->name }}</p>
<p>Collected {{ number_format($report->collected,2) }} · Fees {{ number_format($report->fees,2) }} · Commission {{ number_format($report->commission,2) }}{{ $report->keeps_commission?' (kept by courier)':'' }}</p>
<p>{{ $report->type==='payment'?'Net to pay':'Cash received' }}: <b>{{ number_format($report->amount,2) }}</b>@if($report->type==='payment') · {{ $report->paid_at ? 'Paid '.$report->paid_at->format('d/m/Y').' by '.$report->paymentType?->name : 'Not paid yet' }}@endif</p>
@if($manage && $report->type==='payment' && !$report->paid_at)<form method="post" action="{{ route('money.paid',$report) }}" class="row filters">@csrf<select name="payment_type_id">@foreach($types as $k=>$n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select><button class="btn">Mark as paid</button></form>@endif
</div>
<div style="margin-top:12px">@include('money.rows', ['pick' => false])</div>
@if($manage)<form method="post" action="{{ route('money.cancel',$report) }}" onsubmit="return confirm('Cancel this report?')" style="margin-top:12px">@csrf @method('DELETE')<button class="btn red sm">Cancel report</button></form>@endif
@endsection
