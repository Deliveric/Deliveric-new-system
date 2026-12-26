@extends('layouts.app')@section('content')
<div class="top"><h2>{{ $type==='payment' ? 'Payment Reports' : 'Collection Report' }}</h2>@if(auth()->user()->allowed('money.manage'))<a class="btn" href="{{ route('money.new',$type) }}">+ New report</a>@endif</div>
<div class="card" style="overflow:auto"><table class="wide"><thead><tr><th>No.</th><th>Date</th><th>{{ $type==='payment'?'Shipper':'Courier' }}</th><th>Shipments</th><th>Collected</th><th>{{ $type==='payment'?'Fees':'Commission' }}</th><th>{{ $type==='payment'?'Net to pay':'Cash received' }}</th><th>Status</th></tr></thead><tbody>
@forelse($rows as $x)<tr><td><a href="{{ route('money.report',$x) }}">#{{ $x->id }}</a></td><td>{{ $x->created_at->format('d/m/Y H:i') }}</td><td dir="auto">{{ $x->party() }}</td><td>{{ $x->count }}</td><td>{{ number_format($x->collected,2) }}</td><td>{{ number_format($type==='payment'?$x->fees:$x->commission,2) }}</td><td><b>{{ number_format($x->amount,2) }}</b></td>
<td><span class="tag {{ $x->paid_at?'on':'off' }}">{{ $x->paid_at ? ($type==='payment'?'Paid':'Received') : 'Not paid' }}</span></td></tr>
@empty<tr><td colspan="8" class="mute">No reports yet.</td></tr>@endforelse
</tbody></table></div><p>{{ $rows->links() }}</p>@endsection
