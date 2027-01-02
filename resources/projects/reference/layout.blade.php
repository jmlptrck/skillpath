<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<style>
:root{color-scheme:light dark}body{font:1rem/1.5 system-ui;margin:1rem auto;padding:0 1rem;max-width:66rem;overflow-wrap:anywhere}
a{color:inherit}form,header,nav{display:flex;flex-wrap:wrap;align-items:center;gap:.7rem;margin:.6rem 0}
header{justify-content:space-between}input,button,select,textarea{max-width:100%;box-sizing:border-box;padding:.5rem;font:inherit;border:1px solid #8887;border-radius:.5rem}
button{background:#3342a4;color:white;cursor:pointer}section,details{padding:1rem;border:1px solid #8887;border-radius:.8rem;margin-top:1rem}
summary{cursor:pointer;font-weight:600}label,form{min-width:0;max-width:100%}input,select,textarea{display:block}
h1,h2{margin:.25rem 0}table{width:100%;border-collapse:collapse}td,th{text-align:left;border-bottom:1px solid #8887;padding:.45rem}
.scroll{overflow:auto}mark{background:#fcedac;color:#502f00;padding:.2rem}
@media print{form,details,nav,button{display:none}.scroll{overflow:visible}}
</style>
<header><h1>{{ $title }}</h1>
@if($actor)
<form method="post">{{ $actor->account }} · {{ $actor->role }}
<input type="hidden" name="token" value="{{ $token }}"><button name="action" value="logout">Sign out</button></form>
@endif
</header>
@if($message)<p role="status">{{ $message }}</p>@endif
@if(!$actor || $actor->role==='manager')
<details @if(!$actor) open @endif>
<summary>{{ $actor?'Add a practice account':'Sign in' }}</summary>
<p>Use only fictional records. Choose 3–32 letters, digits, underscores or hyphens and a unique practice passphrase of 12–72 bytes.</p>
<form method="post" id="credentials"><input type="hidden" name="token" value="{{ $token }}">
<label>Account<input required name="account" autocomplete="username"></label>
<label>Passphrase<input required name="password" type="password" autocomplete="{{ $actor?'new-password':'current-password' }}"></label>
@if($actor)<label>Role<select name="role">@foreach($roles as $role)<option>{{ $role }}</option>@endforeach</select></label>@endif
<button name="action" value="{{ $actor?'account':'login' }}">{{ $actor?'Create account':'Sign in' }}</button>
</form></details>
@endif
@if($actor)@include('workspace')@endif
</html>
