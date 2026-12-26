<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Waybills</title><style>
@page{size:100mm 150mm;margin:0}*{box-sizing:border-box}body{margin:0;font:13px/1.45 system-ui,Arial,sans-serif;color:#000;background:#fff}
.label{width:100mm;height:148mm;padding:6mm;overflow:hidden;page-break-after:always}
.row{display:flex;justify-content:space-between;gap:8px}.sec{border-top:1px solid #000;margin-top:8px;padding-top:8px}
.big{font-size:20px;font-weight:700}.code{text-align:center;margin-top:8px}.code svg{max-width:100%;height:22mm}
@media screen{.label{border:1px dashed #999;margin:10px auto}}</style></head><body onload="window.print()">
@foreach($list as $s)<div class="label">
<div class="row"><span class="big">Deliveric</span><span dir="auto">{{ $s->shipper->name }}</span></div>
<div class="code">{!! $codes[$s->id] !!}<div class="big">{{ $s->waybill }}</div></div>
<div class="sec"><div dir="auto"><b>{{ $s->consignee_name }}</b></div><div>{{ $s->mobile }} {{ $s->mobile2 }}</div><div dir="auto">{{ $s->address }}</div><div dir="auto"><b>{{ $s->area->governorate }} · {{ $s->area->name }}</b></div></div>
<div class="sec row"><span class="big">COD {{ number_format($s->cod,2) }} EGP</span><span>{{ $s->weight }} kg</span></div>
<div class="sec">@if($s->order_id)<div>Order: {{ $s->order_id }}</div>@endif<div dir="auto">{{ $s->description }}</div><div dir="auto">{{ $s->notes }}</div></div>
</div>@endforeach
</body></html>
