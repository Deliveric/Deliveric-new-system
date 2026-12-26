@extends('layouts.app')@section('content')
<div class="top"><h2>Deleted shipments</h2></div>
<div class="card" style="overflow:auto"><table class="wide"><thead><tr><th>Waybill</th><th>Shipper</th><th>Consignee</th><th>Mobile</th><th>COD</th><th>Deleted by</th><th>Deleted at</th></tr></thead><tbody>
@forelse($rows as $s)<tr><td>{{ $s->waybill }}</td><td dir="auto">{{ $s->shipper->name }}</td><td dir="auto">{{ $s->consignee_name }}</td><td>{{ $s->mobile }}</td><td>{{ number_format($s->cod,2) }}</td><td>{{ $s->deleter?->name }}</td><td>{{ $s->deleted_at->format('d/m/Y H:i') }}</td></tr>
@empty<tr><td colspan="7" class="mute">No deleted shipments.</td></tr>@endforelse
</tbody></table></div><p>{{ $rows->links() }}</p>@endsection
