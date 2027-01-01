<section>
<h2>All inventory</h2>
<p>{{ $products->count() }} products · {{ $products->sum('balance') }} units · ₱{{ number_format($products->sum('value')/100,2) }} at current cost · {{ $products->filter(fn($p)=>$p->balance<=$p->threshold)->count() }} at or below reorder level</p>
</section>
@if($actor->role==='manager')
<details><summary>Manage catalog</summary>
@foreach(['categories'=>$categories,'suppliers'=>$suppliers,'products'=>$products] as $table=>$entries)
@if($table!=='products'||($categories->count() && $suppliers->count()))
<form method="post">
<input type="hidden" name="token" value="{{ $token }}">
<label>{{ ucfirst($table) }}<select name="edit"><option value="0">Add new</option>
@foreach($entries as $entry)<option value="{{ $entry->id }}">Update {{ $entry->name }}</option>@endforeach
</select></label>
<label>Name<input name="name" required></label>
@if($table==='products')
<label>SKU<input required name="sku"></label>
<label>Category<select name="category">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label>Supplier<select name="supplier">@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
<label>Unit cost in centavos<input name="cost" type="number" min="0" required></label>
<label>Reorder level<input name="threshold" type="number" min="0" required></label>
@endif
<button name="action" value="{{ $table }}">Save {{ $table }}</button>
</form>
@endif
@endforeach
<p>Add a supplier and category first. For an update, re-enter the complete record. A catalog edit never changes units on hand.</p>
</details>
@endif
@if($actor->role!=='auditor' && $products->isNotEmpty())
<section><h2>Post a movement</h2>
<form method="post"><input type="hidden" name="token" value="{{ $token }}">
<label>Product<select name="product">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->name }}</option>@endforeach</select></label>
<label>Direction<select name="direction"><option value="in">Receive</option><option value="out">Issue</option></select></label>
<label>Units<input type="number" name="units" min="1" required></label>
<label>Unique reference<input name="reference" required></label>
<button name="action" value="move">Record movement</button>
</form></section>
@endif
<section><h2>Valuation and history</h2>
<form><label>Search SKU or product<input name="search" value="{{ $search }}"></label>
<button>Filter</button><button name="report" value="1">Export valuation CSV</button></form>
<div class="scroll" tabindex="0"><table>
<tr><th>SKU</th><th>Product</th><th>Category</th><th>Supplier</th><th>Cost</th><th>Balance</th><th>Reorder at</th><th>Value</th></tr>
@forelse($items as $p)
<tr><td>{{ $p->sku }}</td><td>{{ $p->name }}</td><td>{{ $p->category_name }}</td><td>{{ $p->supplier_name }}</td><td>₱{{ number_format($p->cost/100,2) }}</td><td>{{ $p->balance }} @if($p->balance<=$p->threshold)<mark>Low</mark>@endif</td><td>{{ $p->threshold }}</td><td>₱{{ number_format($p->value/100,2) }}</td></tr>
@empty<tr><td colspan="8">No matching products.</td></tr>@endforelse</table></div>
<h3>Posted movements</h3>
<div class="scroll" tabindex="0"><table><tr><th>Time (UTC)</th><th>SKU</th><th>Reference</th><th>Units</th><th>Posted by</th></tr>
@forelse($history as $m)
<tr><td>{{ $m->created_at }}</td><td>{{ $m->sku }}</td><td>{{ $m->reference }}</td><td>{{ $m->change }}</td><td>{{ $m->account }}</td></tr>
@empty<tr><td colspan="5">No movements for these products.</td></tr>@endforelse</table></div>
</section>
