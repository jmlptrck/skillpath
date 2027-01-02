@php($money=static fn($n)=>'₱'.number_format($n/100,2))
<section><h2>Trading statement</h2>
<form><label>From<input name="from" type="date" value="{{ $from }}"></label><label>Through<input name="until" type="date" value="{{ $until }}"></label>
<label>Find reference, buyer or SKU<input name="search" value="{{ $search }}"></label>
<button>Apply</button><button name="csv" value="1">Export CSV</button></form>
<p>{{ $totals->orders }} orders · {{ $totals->buyers }} purchasing customers · Average net order {{ $totals->orders?$money($totals->net/$totals->orders):'Undefined' }}</p>
<p>Discounted sales {{ $money($totals->sales) }} · Refunds {{ $money($totals->refund) }} · Net {{ $money($totals->net) }}</p>
<p>Net cost {{ $money($totals->cogs) }} · Gross profit {{ $money($totals->net-$totals->cogs) }} · Margin {{ $totals->net?number_format(100*($totals->net-$totals->cogs)/$totals->net,2).'%':'Undefined' }}</p>
<p>Returns are attributed to the original order date. Overheads are unavailable. Use browser print for the statement.</p>
</section>
<section><h2>Live inventory</h2>
@foreach($products as $p)<p>{{ $p->sku }} · {{ $p->name }} · {{ $p->available }} units at {{ $money($p->price) }}
@if($p->available<=$p->reorder_point)<mark>Low</mark>@endif</p>@endforeach
<a href="?snapshot=1">Download complete Python snapshot</a>
@if($analysis)
<h3>Verified sales by net units · entire ledger</h3>
@foreach($analysis['rank'] as $row)<p>{{ $row[0] }} · {{ $row[1] }} retained</p>@endforeach
@else<p>For current rankings, run analyze.py on a fresh snapshot and reload.</p>@endif
</section>
<details><summary>Register customer</summary><form method="post"><input type="hidden" name="token" value="{{ $token }}">
<label>Code<input name="code" required></label><label>Fictional name<input name="name" required></label><button name="action" value="customer">Register</button></form></details>
@if($actor->role==='manager')
<details><summary>Manage catalog</summary>
@foreach(['category','supplier','product','adjust'] as $operation)
<form method="post"><input type="hidden" name="token" value="{{ $token }}">
@if($operation==='adjust')
<label>Product<select name="product">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->sku }}</option>@endforeach</select></label>
<label>Units<input type="number" name="units" min="1" required></label><label>Remove<input type="checkbox" name="remove" value="1"></label><label>Reference<input name="reference" required></label>
@else
<label>{{ ucfirst($operation) }} name<input name="name" required></label>
@if($operation==='supplier')<label>Lead days<input type="number" name="days" min="0" required></label>@endif
@if($operation==='product')
<label>SKU<input required name="sku"></label>
<label>Category<select name="category">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label>Supplier<select name="supplier">@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
@foreach(['cost'=>'Cost in centavos','price'=>'Price in centavos','threshold'=>'Reorder point'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" type="number" required min="0"></label>
@endforeach
@endif
@endif
<button name="action" value="{{ $operation }}">{{ $operation==='adjust'?'Post adjustment':'Create '.$operation }}</button>
</form>
@endforeach</details>
@endif
<section><h2>Record a sale</h2>
<form method="post"><input type="hidden" name="token" value="{{ $token }}">
<label>Customer<select name="customer">@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->code }} · {{ $c->name }}</option>@endforeach</select></label>
<label>Product<select name="product">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->sku }}</option>@endforeach</select></label>
<label>Quantity<input required type="number" min="1" name="units"></label><label>Discount %<input required type="number" min="0" max="99" name="discount" value="0"></label>
<label>Reference<input name="reference" required></label>
<button name="action" value="sale">Post sale</button></form></section>
<section><h2>Transaction history</h2>
@forelse($lines as $line)
<p>{{ $line->placed_at }} · {{ $line->import_key }} · {{ $line->code }} · {{ $line->sku }} × {{ $line->units }} · {{ $line->returned }} returned · {{ $money($line->net) }} net</p>
@if($line->units>$line->returned)
<details><summary>Return resalable units from {{ $line->import_key }}</summary><form method="post">
<input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="item" value="{{ $line->id }}">
<label>Return reference<input name="reference" required></label>
<label>Units<input type="number" name="units" min="1" max="{{ $line->units-$line->returned }}" required></label><button name="action" value="return">Record refund</button></form></details>
@endif
@empty No matching orders.
@endforelse
<nav>Page {{ $page }}
@foreach([$page-1,$page+1] as $n)
@if($n>=1 && ($n<$page || ($n-1)*10<$totals->entries))
<a href="?{{ http_build_query(['from'=>$from,'until'=>$until,'search'=>$search,'page'=>$n]) }}">{{ $n<$page?'Previous':'Next' }}</a>
@endif
@endforeach
</nav></section>
