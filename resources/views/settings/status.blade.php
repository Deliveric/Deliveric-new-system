@extends('layouts.app')@section('content')
<div class="top"><h2>{{ $s->name }}</h2><a class="btn sec" href="{{ route('statuses.index') }}">Back</a></div>
<form class="card" method="post" action="{{ route('statuses.save',$s->id) }}">@csrf @method('PUT')
<div class="grid"><div><label>Name</label><input type="text" name="name" value="{{ old('name',$s->name) }}"></div>
<div><label>Arabic name</label><input type="text" name="name_ar" dir="auto" value="{{ old('name_ar',$s->name_ar) }}"></div></div>
<label>Can move to</label><div class="grid">
@foreach($statuses as $x)<label class="plain"><input type="checkbox" name="next_web[]" value="{{ $x->id }}" @checked(in_array($x->id,$s->next_web))> {{ $x->name }}</label>@endforeach</div>
<label>Roles that cannot set this status</label><div class="grid">
@foreach($roles as $x)@continue(in_array('*', $x->permissions ?? []))<label class="plain"><input type="checkbox" name="prevented_roles[]" value="{{ $x->id }}" @checked(in_array($x->id,$s->prevented_roles ?? []))> {{ $x->name }}</label>@endforeach</div>
<p><button class="btn">Save</button></p></form>@endsection
