@extends('layouts.app')@section('content')
<div class="top"><h2>Cash &amp; Profit Reports</h2></div>@include('money.period')
<div class="card"><table><tbody>@foreach($lines as $k=>$v)<tr><td>{{ $k }}</td><td style="text-align:right">{{ number_format($v,2) }}</td></tr>@endforeach
<tr><td><b>Profit</b></td><td style="text-align:right"><b>{{ number_format(array_sum($lines),2) }}</b></td></tr></tbody></table>
@if($missing)<p class="err">{{ $missing }} shipment(s) in this period had no price set, so they were charged 0.</p>@endif</div>@endsection
