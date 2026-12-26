@extends('layouts.app')@section('content')
@php $edit = $row->exists; @endphp
<div class="top"><h2>{{ $edit ? 'Edit' : 'New' }} {{ strtolower($d['single']) }}</h2><a class="btn sec" href="{{ route('crud.index',$d['key']) }}">Back</a></div>
<form class="card" method="post" action="{{ $edit ? route('crud.update',[$d['key'],$row->id]) : route('crud.store',$d['key']) }}">
@csrf @if($edit) @method('PUT') @endif
<div class="grid">
@foreach($d['fields'] as $f)
  @php $n=$f['name']; $val = old($n, $row->exists ? ($f['type']==='password' ? '' : $row->$n) : ($f['default'] ?? null)); @endphp
  @if($f['type']==='permissions') @continue @endif
  <div>
  @if($f['type']==='checkbox')
    <label><input type="checkbox" name="{{ $n }}" value="1" {{ $val ? 'checked' : '' }}> {{ $f['label'] }}</label>
  @else
    <label>{{ $f['label'] }}</label>
    @if($f['type']==='textarea')<textarea name="{{ $n }}" rows="3">{{ $val }}</textarea>
    @elseif($f['type']==='select')
      <select name="{{ $n }}"><option value="">—</option>@foreach($options[$n] as $id=>$lab)<option value="{{ $id }}" {{ (string)$val===(string)$id?'selected':'' }}>{{ $lab }}</option>@endforeach</select>
    @else<input type="{{ $f['type'] }}" name="{{ $n }}" value="{{ $val }}" {{ $f['type']==='number'?'step=0.01':'' }} {{ $f['type']==='password' && $edit ? 'placeholder=Leave blank to keep' : '' }}>
    @endif
  @endif
  @error($n)<div class="err">{{ $message }}</div>@enderror
  </div>
@endforeach
</div>
@foreach($d['fields'] as $f)@if($f['type']==='permissions')
  @php $cur = old('permissions', $row->permissions ?? []); $all = in_array('*',$cur); @endphp
  <label>Permissions</label>
  <label style="font-weight:400"><input type="checkbox" name="permissions[]" value="*" {{ $all?'checked':'' }}> Full access (everything, including future modules)</label>
  <div class="perm"><b class="mute">Module</b><b class="mute">View</b><b class="mute">Manage</b>
  @foreach($perms as $res => $pair)
    <span>{{ config("deliveric.resources.$res.title", ucfirst($res)) }}</span>
    @foreach($pair as $p)<input type="checkbox" name="permissions[]" value="{{ $p }}" {{ in_array($p,$cur)?'checked':'' }}>@endforeach
  @endforeach</div>
@endif @endforeach
<p><button class="btn">Save</button></p></form>@endsection
