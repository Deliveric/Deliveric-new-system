@extends('layouts.app')@section('content')
<div class="top"><h2>Balance</h2>@if(auth()->user()->allowed('money.manage'))<a class="btn" href="{{ route('money.add') }}">+ Add Balance</a>@endif</div>
<div class="cards" style="margin-bottom:12px"><div class="card"><b>{{ number_format($balance,2) }}</b>Cash balance now</div><div class="card"><b>{{ number_format($in,2) }}</b>In, this period</div><div class="card"><b>{{ number_format($out,2) }}</b>Out, this period</div></div>
@include('money.period')
<div class="card" style="overflow:auto"><table class="wide"><thead><tr><th>Date</th><th>Category</th><th>In</th><th>Out</th><th>Note</th><th>Store</th><th>Payment type</th><th>By</th><th></th></tr></thead><tbody>
@forelse($rows as $e)<tr><td>{{ $e->entry_date->format('d/m/Y') }}</td><td>{{ (\App\Models\CashEntry::MANUAL + \App\Models\CashEntry::AUTO)[$e->category] ?? $e->category }}</td>
<td>{{ $e->direction==='in' ? number_format($e->amount,2) : '' }}</td><td>{{ $e->direction==='out' ? number_format($e->amount,2) : '' }}</td>
<td dir="auto">@if($e->money_report_id)<a href="{{ route('money.report',$e->money_report_id) }}">{{ $e->note }}</a>@else{{ $e->note }}@endif</td><td>{{ $e->warehouse?->name }}</td><td>{{ $e->paymentType?->name }}</td><td>{{ $e->creator?->name }}</td>
<td>@if(!$e->money_report_id && auth()->user()->allowed('money.manage'))<form method="post" action="{{ route('money.remove',$e->id) }}" onsubmit="return confirm('Delete this entry?')">@csrf @method('DELETE')<button class="btn red sm">Delete</button></form>@endif</td></tr>
@empty<tr><td colspan="9" class="mute">No entries in this period.</td></tr>@endforelse
</tbody></table></div><p>{{ $rows->links() }}</p>@endsection
