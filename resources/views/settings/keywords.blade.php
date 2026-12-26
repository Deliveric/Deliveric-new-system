@extends('layouts.app')@section('content')
<div class="top"><h2>Sectors Key Words</h2></div>
<p class="mute">Words that identify an area inside an address, separated by commas. Used to suggest corrections in Bulk fix areas.</p>
<form class="card" method="post" action="{{ route('keywords.save') }}">@csrf @method('PUT')
<table><thead><tr><th>Governorate</th><th>Area</th><th>Key words</th></tr></thead><tbody>
@foreach($areas as $a)<tr><td>{{ $a->governorate }}</td><td>{{ $a->name }}</td><td><input type="text" dir="auto" name="keywords[{{ $a->id }}]" value="{{ $a->keywords }}"></td></tr>@endforeach
</tbody></table><p><button class="btn">Save</button></p></form>@endsection
