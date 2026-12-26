@extends('layouts.app')@section('content')
<div class="top"><h2>Shippers Reports</h2></div>@include('money.period')
<div class="card" style="overflow:auto"><table class="wide"><thead><tr><th>Shipper</th><th>Delivered</th><th>Returned</th><th>Collected</th><th>Fees</th><th>Net</th><th>Not paid yet</th></tr></thead><tbody>
@forelse($rows as $x)<tr><td dir="auto">{{ $x->shipper->name }}</td><td>{{ $x->delivered }}</td><td>{{ $x->returned }}</td><td>{{ number_format($x->collected,2) }}</td><td>{{ number_format($x->fees,2) }}</td><td>{{ number_format($x->collected-$x->fees,2) }}</td><td>{{ number_format($x->unpaid,2) }}</td></tr>
@empty<tr><td colspan="7" class="mute">No outcomes in this period.</td></tr>@endforelse</tbody></table></div>@endsection
