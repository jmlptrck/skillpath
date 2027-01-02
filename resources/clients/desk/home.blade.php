<!doctype html>
<html lang="en">
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $brief['name'] }}</title>
<style>
:root{color-scheme:light dark;font:100%/1.5 system-ui;--accent:#286253;--line:#b7c6c5}
@media(prefers-color-scheme:dark){:root{--accent:#8ee1c4;--line:#465856}}
body{max-width:68rem;margin:auto;padding:1rem}h1,h2,summary{color:var(--accent)}h1{margin:0;font-size:1.7rem}
h2{font-size:1.15rem}p{max-width:75ch}article,details{border:1px solid var(--line);padding:1rem;border-radius:.8rem;margin:.8rem 0}
section{overflow:auto}form{display:flex;align-items:end;gap:.7rem;flex-wrap:wrap;margin-top:.6rem}
label{display:grid;font-size:.92rem;max-width:100%}input,button,select{font:inherit;border-radius:.4rem;padding:.5rem;border:1px solid var(--line);box-sizing:border-box;min-width:0}
summary,button{cursor:pointer;font-weight:600}button{color:white;background:#236857}
table{border-collapse:collapse;width:100%}td,th{padding:.5rem;text-align:left;border-bottom:1px solid var(--line);min-width:5rem;overflow-wrap:anywhere}a{color:var(--accent)}
@media print{form,details,nav{display:none}section{overflow:visible}td,th{min-width:0}}
</style>
<body>
<header><small>SkillPath practice · {{ $brief['title'] }}</small><h1>{{ $brief['name'] }}</h1></header>
@if($message)<p role="status"><b>{{ $message }}</b></p>@endif
<form method="post"><input type="hidden" name="_token" value="{{ $token }}">
@if($desk->account)
    <strong>{{ $desk->account }}</strong><button name="action" value="Sign out">Sign out</button>
@else
    <label>Account<input name="account" required></label><label>Practice password<input type="password" name="password" required></label>
    <button name="action" value="Sign in">Sign in</button>
@endif
</form>
@if(defined('FILTERS'))
    <form method="get">
    @foreach(FILTERS as $key=>$label)
        <label>{{ $label }}<input name="{{ $key }}" value="{{ $desk->request->string($key) }}"></label>
    @endforeach
    <button>Apply filters</button><a href="/">Clear</a>
    </form>
@endif
@foreach($desk->forms as $title=>$fields)
    <details><summary>{{ $title }}</summary>
        <form method="post" enctype="multipart/form-data"><input type="hidden" name="_token" value="{{ $token }}">
            @foreach($fields as $key=>$kind)
                <label>{{ ucfirst(str_replace('_',' ',$key)) }}
                    @if(is_array($kind))
                        <select name="{{ $key }}">@foreach($kind as $option)<option>{{ $option }}</option>@endforeach</select>
                    @else
                        <input name="{{ $key }}" type="{{ in_array($kind,['integer','positive','signed'])?'number':$kind }}" required>
                    @endif
                </label>
            @endforeach
            @if($title==='Import approved snapshot')<label>Approved CSV<input type="file" accept=".csv" name="source" required></label>@endif
            <button name="action" value="{{ $title }}">Save</button>
        </form>
    </details>
@endforeach
@foreach($desk->tables as $title=>$rows)
    <article><h2>{{ $title }}</h2>
    @if($title==='Monthly public summary')<a href="?csv=1">Download monthly counts</a>@endif
    @if(!$rows)<p>No matching records.</p>
    @else
    <section tabindex="0" aria-label="{{ $title }}"><table><thead><tr>
        @foreach(array_keys((array)$rows[0]) as $key)<th scope="col">{{ ucfirst(str_replace('_',' ',$key)) }}</th>@endforeach
    </tr></thead><tbody>
    @foreach($rows as $record)<tr>@foreach($record as $value)<td>{{ $value??'—' }}</td>@endforeach</tr>@endforeach
    </tbody></table></section>
    @endif
    </article>
@endforeach
@if(defined('PAGE_SIZE'))
<nav>
    @php($page=max(1,$desk->request->integer('page',1)))
    @if($page>1)<a href="?{{ http_build_query($desk->request->except('page')+['page'=>$page-1]) }}">Previous</a>@endif
    @if(count($desk->tables['Catalog'])===PAGE_SIZE)<a href="?{{ http_build_query($desk->request->except('page')+['page'=>$page+1]) }}">Next</a>@endif
</nav>
@endif
</body></html>
