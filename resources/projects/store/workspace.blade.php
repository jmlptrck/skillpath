@php($money=static fn($cents)=>'₱'.number_format($cents/100,2))
<p>Fictional pickup orders only. Payment is simulated.</p>
@if($actor->role==='manager')
<details><summary>Catalog and customers</summary>
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><label>New category<input name="name" required></label><button name="action" value="category">Add category</button></form>
@if($categories->isNotEmpty())
<form method="post"><input type="hidden" name="token" value="{{ $token }}">
<label>Category<select name="category">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label>Product<input name="name" required></label>
<label>Price in centavos<input type="number" min="1" name="price" required></label>
<label>Opening units<input type="number" min="0" name="stock" required></label>
<button name="action" value="product">Create product</button></form>
@endif
@foreach($customers as $customer)
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="customer" value="{{ $customer->id }}">
<label>{{ $customer->account }} · pickup alias<input name="display" value="{{ $customer->display }}" required></label>
<button name="action" value="profile">Save customer</button></form>
@endforeach
</details>
@endif
<section><h2>Catalog</h2>
<form><label>Category<select name="category"><option value="0">All products</option>
@foreach($categories as $c)<option value="{{ $c->id }}" @selected($category===$c->id)>{{ $c->name }}</option>@endforeach</select></label>
<button>Browse</button></form>
@forelse($products as $p)
<h3>{{ $p->name }} · {{ $money($p->price) }} · {{ $p->stock }} left</h3>
@if($actor->role!=='clerk')
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="product" value="{{ $p->id }}">
@if($actor->role==='customer')
<label>Units (0 removes)<input required name="units" type="number" min="0" max="1000" value="{{ $cart->firstWhere('product',$p->id)?->units??0 }}"></label>
<button name="action" value="cart">Update cart</button>
@else
<label>Price in centavos<input required name="price" type="number" min="1" value="{{ $p->price }}"></label>
<label>Additional units<input required name="extra" type="number" min="0" value="0"></label><button name="action" value="restock">Update item</button>
@endif</form>
@endif
@empty<p>No items found.</p>@endforelse
</section>
@if($actor->role==='customer')
<section><h2>Cart</h2>
@foreach($cart as $line)<p>{{ $line->name }} · {{ $line->units }} × {{ $money($line->price) }}</p>@endforeach
@if($cart->isNotEmpty())
@php($total=$cart->sum(fn($line)=>$line->units*$line->price))
<form method="post"><input type="hidden" name="token" value="{{ $token }}">
<input type="hidden" name="checkout" value="{{ $checkout }}"><input type="hidden" name="quote" value="{{ $total }}">
<button name="action" value="checkout">Simulate payment of {{ $money($total) }}</button></form>
@else<p>No products in your cart.</p>@endif
</section>
@endif
<section>
<h2>{{ $orders->count() }} orders · {{ $money($orders->sum('amount')) }}</h2>
<a href="/">All permitted orders</a>
@if($actor->role==='manager') · <a href="?report=1">Download sales CSV</a>@endif
@foreach($orders as $order)
<h3><a href="?order={{ $order->id }}">Order {{ $order->id }}</a> · {{ $order->account }} · {{ $order->status }} · {{ $money($order->amount) }}</h3>
<p>{{ $order->at }} UTC</p>
@foreach($items[$order->id] as $line)<p>{{ $line->title }} · {{ $line->units }} × {{ $money($line->price) }}</p>@endforeach
@if($actor->role!=='customer' && $order->status!=='Collected')
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="order" value="{{ $order->id }}">
<input type="hidden" name="prior" value="{{ $order->status }}"><button name="action" value="advance">Mark {{ $order->status==='Paid'?'packed':'collected' }}</button></form>
@endif
@endforeach</section>
