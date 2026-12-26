@extends('layouts.app')@section('content')
<div class="top"><h2>Balance deleted</h2></div>
<div class="card" style="overflow:auto"><table class="wide"><thead><tr><th>Date</th><th>Direction</th><th>Amount</th><th>Note</th><th>Deleted by</th><th>Deleted at</th></tr></thead><tbody>
@forelse($rows as $e)<tr><td>{{ $e->entry_date->format('d/m/Y') }}</td><td>{{ $e->direction }}</td><td>{{ number_format($e->amount,2) }}</td><td dir="auto">{{ $e->note }}</td><td>{{ $e->deleter?->name }}</td><td>{{ $e->deleted_at->format('d/m/Y H:i') }}</td></tr>
@empty<tr><td colspan="6" class="mute">Nothing deleted.</td></tr>@endforelse
</tbody></table></div><p>{{ $rows->links() }}</p>@endsection
