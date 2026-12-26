<div class="grid">
<div><label>New status</label><select name="status_id"><option value="">—</option>
@foreach($options as $o)<option value="{{ $o->id }}">{{ $o->name }} · {{ $o->name_ar }}</option>@endforeach</select></div>
<div><label>Reason (only if the status asks for one)</label><select name="reason_id"><option value="">—</option>
@foreach($reasons->groupBy('group') as $g => $list)<optgroup label="{{ ucfirst(str_replace('_',' ',$g)) }}">@foreach($list as $x)<option value="{{ $x->id }}">{{ $x->name }}</option>@endforeach</optgroup>@endforeach</select></div>
<div><label>New date (Time Scheduled)</label><input type="date" name="scheduled_for" min="{{ now()->toDateString() }}"></div>
<div><label>Amount collected (Partial / Cost paid)</label><input type="number" step="0.01" min="0" name="collected"></div>
<div><label>Courier</label><select name="courier_id"><option value="">Keep</option>@foreach($couriers as $id=>$n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
<div><label>Warehouse</label><select name="warehouse_id"><option value="">Keep</option>@foreach($warehouses as $id=>$n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
<div><label>Note</label><input type="text" name="note" maxlength="500"></div>
</div>
