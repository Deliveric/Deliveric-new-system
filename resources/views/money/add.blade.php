@extends('layouts.app')@section('content')
<div class="top"><h2>Add Balance</h2><a class="btn sec" href="{{ route('money.balance') }}">Back</a></div>
<form class="card" method="post" action="{{ route('money.add.save') }}">@csrf<div class="grid">
<div><label>Date</label><input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" required></div>
<div><label>Direction</label><select name="direction"><option value="out" @selected(old('direction')==='out')>Money out</option><option value="in" @selected(old('direction')==='in')>Money in</option></select></div>
<div><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required></div>
<div><label>Category</label><select name="category">@foreach(\App\Models\CashEntry::MANUAL as $k=>$v)<option value="{{ $k }}" @selected(old('category')===$k)>{{ $v }}</option>@endforeach</select></div>
<div><label>Store</label><select name="warehouse_id"><option value="">—</option>@foreach($warehouses as $id=>$n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
<div><label>Payment type</label><select name="payment_type_id"><option value="">—</option>@foreach($types as $id=>$n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
<div><label>Note</label><input type="text" name="note" maxlength="500" value="{{ old('note') }}" dir="auto"></div>
</div><p><button class="btn">Save</button></p></form>@endsection
