@extends('layouts.app')@section('content')
<div class="top"><h2>Payment Sheets</h2></div>
<div class="card" style="overflow:auto"><table><thead><tr><th>No.</th><th>Date</th><th>Reports</th><th>Total</th><th>By</th></tr></thead><tbody>
@forelse($sheets as $s)<tr><td><a href="{{ route('money.sheet',$s) }}">#{{ $s->id }}</a></td><td>{{ $s->created_at->format('d/m/Y H:i') }}</td><td>{{ $s->reports_count }}</td><td>{{ number_format($s->reports_sum_amount,2) }}</td><td>{{ $s->creator?->name }}</td></tr>
@empty<tr><td colspan="5" class="mute">No sheets yet.</td></tr>@endforelse</tbody></table></div><p>{{ $sheets->links() }}</p>
@if(auth()->user()->allowed('money.manage') && $free->isNotEmpty())
<form method="post" action="{{ route('money.sheets.make') }}" class="card">@csrf<h3>New sheet from payment reports</h3>
@foreach($free as $x)<label class="plain" dir="auto"><input type="checkbox" name="ids[]" value="{{ $x->id }}"> #{{ $x->id }} · {{ $x->shipper->name }} · {{ number_format($x->amount,2) }}</label>@endforeach
<p><button class="btn">Create sheet</button></p></form>@endif @endsection
