@extends('layouts.app')@section('content')
<div class="top"><h2>Status Settings</h2></div>
<div class="card" style="overflow:auto"><table><thead><tr><th>Id</th><th>Status</th><th>Arabic</th><th>Can move to</th><th></th></tr></thead><tbody>
@foreach($statuses as $s)<tr><td>{{ $s->id }}</td><td>{{ $s->name }}</td><td dir="auto">{{ $s->name_ar }}</td>
<td class="mute">{{ collect($s->next_web)->map(fn($i) => $statuses[$i]->name ?? $i)->implode(', ') ?: '—' }}</td>
<td><a class="btn sec sm" href="{{ route('statuses.edit',$s->id) }}">Edit</a></td></tr>@endforeach
</tbody></table></div>@endsection
