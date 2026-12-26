@extends('layouts.app')@section('content')
<div class="top"><h2>Import shipments</h2><div class="row"><a class="btn sec" href="{{ route('shipments.template') }}">Download template</a><a class="btn sec" href="{{ route('shipments.index') }}">Back</a></div></div>
<form class="card" method="post" enctype="multipart/form-data" action="{{ route('shipments.preview') }}">@csrf
<label>Excel file (.xlsx, up to 2 MB and 2000 rows)</label><input type="file" name="file" accept=".xlsx" required>
<label>Shipper for rows with an empty Shipper column</label><select name="shipper_id"><option value="">—</option>@foreach($shippers as $id=>$n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
<p><button class="btn">Check file</button></p></form>
@if($preview)
<div class="card" style="margin-top:12px"><h3>{{ count($preview['ready']) }} row(s) ready, {{ count($preview['errors']) }} with problems</h3>
@if($preview['errors'])<table><thead><tr><th>Row</th><th>Problem</th></tr></thead><tbody>@foreach($preview['errors'] as [$row,$msg])<tr><td>{{ $row }}</td><td>{{ $msg }}</td></tr>@endforeach</tbody></table>@endif
@if($preview['ready'])<form method="post" action="{{ route('shipments.import.save') }}">@csrf<input type="hidden" name="token" value="{{ $token }}">
<p><button class="btn">Import the {{ count($preview['ready']) }} ready row(s)</button></p></form>@endif
</div>@endif @endsection
