@extends('layouts.app')@section('content')
<div class="top"><h2>Import users</h2><a class="btn sec" href="{{ route('users.template') }}">Download template</a></div>
<form class="card" method="post" enctype="multipart/form-data" action="{{ route('users.import.save') }}">@csrf
<p class="mute">Columns: Type (courier, shipper or manager), Name, Mobile, Email, Warehouse, Member Code, Status.
Passwords are not imported. Managers stay disabled until you give them a password and a role.</p>
<label>File (.xlsx or .csv, up to 2 MB)</label><input type="file" name="file" accept=".xlsx,.csv" required>
<p><button class="btn">Import</button></p></form>@endsection
