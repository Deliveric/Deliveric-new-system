@extends('layouts.app')@section('content')
<div class="top"><h2>Payment sheet #{{ $sheet->id }}</h2><button class="btn sec" onclick="print()">Print</button></div>
<div class="card" style="overflow:auto"><table><thead><tr><th>Report</th><th>Shipper</th><th>Mobile</th><th>Net</th><th>Paid by</th><th>Signature</th></tr></thead><tbody>
@foreach($rows as $x)<tr><td><a href="{{ route('money.report',$x) }}">#{{ $x->id }}</a></td><td dir="auto">{{ $x->shipper->name }}</td><td>{{ $x->shipper->phone }}</td><td>{{ number_format($x->amount,2) }}</td><td>{{ $x->paymentType?->name }}</td><td></td></tr>@endforeach
<tr><td colspan="3"><b>Total</b></td><td><b>{{ number_format($rows->sum('amount'),2) }}</b></td><td colspan="2"></td></tr></tbody></table></div>@endsection
