<div class="card" style="overflow:auto"><table class="wide"><thead><tr>@if($pick)<th></th>@endif<th>Waybill</th><th>Consignee</th><th>Area</th><th>Outcome</th><th>Collected</th><th>Fee</th><th>Net</th><th>Commission</th></tr></thead><tbody>
@forelse($rows as $s)<tr>@if($pick)<td><input type="checkbox" class="pick" name="ids[]" value="{{ $s->id }}" checked></td>@endif
<td><a href="{{ route('shipments.show',$s) }}">{{ $s->waybill }}</a></td><td dir="auto">{{ $s->consignee_name }}</td><td>{{ $s->area->name }}</td><td>{{ $s->status->name }}</td>
<td>{{ number_format($s->collected,2) }}</td><td>{{ number_format($s->fee_charged,2) }}@if($s->fee_missing) <span class="tag off">no price</span>@endif</td><td>{{ number_format($s->collected-$s->fee_charged,2) }}</td><td>{{ number_format($s->commission,2) }}</td></tr>
@empty<tr><td colspan="9" class="mute">No shipments.</td></tr>@endforelse
</tbody></table></div>
