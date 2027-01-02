<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Trading review · SkillPath</title>
<style>
:root{color-scheme:light dark}body{font:1rem/1.55 system-ui;max-width:58rem;padding:1.5rem;margin:auto}select,button{padding:.6rem;font:inherit}table{width:100%;border-collapse:collapse}th,td{padding:.55rem;text-align:right;border-bottom:1px solid #8887}th:first-child,td:first-child{text-align:left}div{overflow:auto}meter{width:min(24vw,20rem)}@media print{button,select{display:none}}
</style>
@php($money = static fn ($amount) => '₱'.number_format($amount / 100, 2))
<h1>Trading review</h1>
<label>Period ending 5 July 2026
<select onchange="document.querySelectorAll('section').forEach(el=>el.hidden=el.id!==this.value)">
@foreach($report['periods'] as $from=>$period)
<option value="period-{{ $from }}">From {{ $from }}</option>
@endforeach
</select></label>
@foreach($report['periods'] as $from=>$period)
<section id="period-{{ $from }}" @if(!$loop->first) hidden @endif>
<h2>From {{ $from }}</h2>
<p>{{ $period['orders'] }} orders from {{ $period['customers'] }} purchasing customers.
Net revenue <strong>{{ $money($period['revenue']) }}</strong> · average per order {{ $money($period['revenue']/$period['orders']) }}.</p>
<p>Gross profit <strong>{{ $money($period['profit']) }}</strong> or {{ $period['margin'] }}% of revenue after item costs. Operating expenses were not recorded.</p>
<h3>Monthly revenue</h3>
<p>The first and last calendar months can be partial. Compare daily rates before changing staffing.</p>
<table>
@foreach($period['monthly'] as $month=>$value)
<tr><th>{{ $month }}</th><td><meter value="{{ $value }}" max="{{ max($period['monthly']) }}">{{ $value }}</meter></td><td>{{ $money($value) }}</td></tr>
@endforeach
</table>
<h3>Best sellers by units</h3>
<table><tr><th>SKU</th><th>Units</th><th>Gross profit</th></tr>
@foreach(collect($period['products'])->sortByDesc('units') as $sku=>$p)
<tr><td>{{ $sku }}</td><td>{{ $p['units'] }}</td><td>{{ $money($p['profit']) }}</td></tr>
@endforeach
</table>
<h3>Customer behavior</h3>
@foreach($period['segments'] as $label=>$count)<strong>{{ $label }}</strong> · {{ $count }} &nbsp; @endforeach
<p>Check customers absent for over 28 days first. Offer convenient replenishment to repeat buyers. The short window cannot detect dormancy beyond its length.</p>
<details><summary>Recency, frequency and monetary value</summary>
<div><table><tr><th>Account</th><th>Days since purchase</th><th>Orders</th><th>Net</th><th>Segment</th></tr>
@foreach($period['rfm'] as $customer=>$r)
<tr><td>{{ $customer }}</td><td>{{ $r[0] }}</td><td>{{ $r[1] }}</td><td>{{ $money($r[2]) }}</td><td>{{ $r[3] }}</td></tr>
@endforeach
</table></div></details>
<h3>Review large orders</h3>
<p>Check these invoices against dispatch records. Each exceeds the upper quartile by more than 1.5 times the interquartile range. All remain in sales.</p>
@forelse($period['reviews'] as $ticket=>$value)
<p>Ticket {{ $ticket }} · {{ $money($value) }}</p>
@empty No high flags in this period.
@endforelse
</section>
@endforeach
<h2>Stock at close and next week’s forecast</h2>
<p>These use the full ledger regardless of the sales period. Compare available units with reorder levels. The median of the last four complete weeks resists spikes. MAE is the average absolute miss in units over four one-week forecasts.</p>
<div><table><tr><th>SKU</th><th>On hand</th><th>Reorder level</th><th>Expected units</th><th>MAE</th></tr>
@foreach($report['stock'] as $row)
<tr><td>{{ $row['sku'] }}</td><td>{{ $row['available'] }} {{ $row['available'] <= $row['reorder_point']?'· Low':'' }}</td><td>{{ $row['reorder_point'] }}</td><td>{{ $report['forecasts'][$row['sku']]['next'] }}</td><td>{{ $report['forecasts'][$row['sku']]['mae'] }}</td></tr>
@endforeach
</table></div>
<button onclick="window.print()">Print this review</button>
</html>
