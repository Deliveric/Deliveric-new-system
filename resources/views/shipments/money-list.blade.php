@extends('layouts.app')@section('content')
<div class="top"><h2>{{ $title }}</h2></div>
@if($late)<form method="get" class="card row filters" style="margin-bottom:12px"><label class="plain">Not handed in for at least <input type="number" min="0" name="days" value="{{ $days }}" style="width:90px"> day(s)</label><button class="btn sec">Show</button></form>@endif
<div class="card" style="overflow:auto"><table class="wide"><thead><tr><th>Waybill</th><th>Shipper</th><th>Outcome</th><th>Collected</th><th>Fee</th><th>{{ $late ? 'Courier' : 'Payment report' }}</th><th>Date</th></tr></thead><tbody>
@forelse($rows as $s)<tr><td><a href="{{ route('shipments.show',$s) }}">{{ $s->waybill }}</a></td><td dir="auto">{{ $s->shipper->name }}</td><td>{{ $s->status->name }}</td><td>{{ number_format($s->collected,2) }}</td><td>{{ number_format($s->fee_charged,2) }}</td>
<td dir="auto">@if($late){{ $s->courier?->name }}@else #{{ $s->payment_report_id }}@endif</td><td>{{ $s->money_at->format('d/m/Y') }}</td></tr>
@empty<tr><td colspan="7" class="mute">No shipments.</td></tr>@endforelse
</tbody></table></div><p>{{ $rows->links() }}</p>@endsection
