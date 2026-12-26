@extends('layouts.app')@section('content')
<div class="top"><h2>{{ $d['title'] }}</h2>
<div class="row">
<form method="get" class="row"><input type="text" name="q" value="{{ $term }}" placeholder="Search…" style="width:200px"><button class="btn sec">Search</button></form>
@if(auth()->user()->allowed($d['key'].'.manage'))<a class="btn" href="{{ route('crud.create',$d['key']) }}">+ New {{ strtolower($d['single']) }}</a>@endif
</div></div>
<div class="card" style="overflow:auto"><table><thead><tr>
@foreach($d['columns'] as $k => $c)<th>{{ is_int($k) ? ucfirst(str_replace('_',' ',$c)) : $c }}</th>@endforeach<th></th></tr></thead><tbody>
@forelse($rows as $row)<tr>
@foreach($d['columns'] as $k => $c)
  @php $path = is_int($k) ? $c : $k; $v = data_get($row,$path); @endphp
  <td>@if(is_bool($v) || $path==='active')<span class="tag {{ $v?'on':'off' }}">{{ $v?'Active':'Off' }}</span>@else{{ $v }}@endif</td>
@endforeach
<td style="text-align:right;white-space:nowrap">
@if(auth()->user()->allowed($d['key'].'.manage'))
  @if(!empty($d['rate_items']))<a class="btn sec sm" href="{{ route('rates.edit',[$d['key'],$row->id]) }}">Prices</a>@endif
  <a class="btn sec sm" href="{{ route('crud.edit',[$d['key'],$row->id]) }}">Edit</a>
  <form method="post" action="{{ route('crud.destroy',[$d['key'],$row->id]) }}" style="display:inline" onsubmit="return confirm('Delete this record?')">@csrf @method('DELETE')<button class="btn red sm">Delete</button></form>
@endif</td></tr>
@empty<tr><td colspan="9" class="mute">Nothing here yet.</td></tr>@endforelse
</tbody></table></div>
<p>{{ $rows->links() }}</p>@endsection
