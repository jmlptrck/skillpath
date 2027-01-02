<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Validated sales statement</title>
<style>body{font:1rem/1.5 system-ui;margin:auto;padding:2rem;max-width:44rem;color:#18233f}table{width:100%;border-collapse:collapse}td,th{text-align:left;border-bottom:1px solid #dde1ed;padding:.6rem}td{text-align:right;font-variant-numeric:tabular-nums}@media print{button{display:none}}</style>
<h1>Validated sales statement</h1>
<p>January sample · {{ $report['customers'] }} purchasing customer · {{ $report['orders'] }} order</p>
<table>
@foreach(['sales'=>'Discounted sales','refund'=>'Refunds','net'=>'Net sales','cogs'=>'Net cost of goods sold','profit'=>'Gross profit'] as $key=>$label)
<tr><th>{{ $label }}</th><td>₱{{ number_format($report[$key]/100,2) }}</td></tr>
@endforeach
<tr><th>Gross margin</th><td>{{ $report['margin']===null?'Undefined':$report['margin'].'%' }}</td></tr>
<tr><th>Average net order value</th><td>{{ $report['orders']?'₱'.number_format($report['net']/100/$report['orders'],2):'Undefined' }}</td></tr></table>
<p>Operating expenses were not recorded. Gross profit is before overhead.</p>
<h2>Resalable inventory</h2>
@foreach($stock as $sku=>$units)<p>{{ $sku }} · {{ $units }} units</p>@endforeach
<button onclick="window.print()">Print report</button></html>
