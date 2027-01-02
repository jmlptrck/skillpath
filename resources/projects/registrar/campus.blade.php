<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Campus · Registrar</title>
<style>
:root{color-scheme:light dark;--edge:#8886}body{font:1rem/1.5 system-ui;margin:1rem auto;padding:0 1rem;max-width:62rem;overflow-wrap:anywhere}
a{color:inherit}form,header,nav{display:flex;flex-wrap:wrap;align-items:center;gap:.7rem;margin:.6rem 0}
header{justify-content:space-between}input,button,select{max-width:100%;box-sizing:border-box;padding:.5rem;font:inherit;border:1px solid var(--edge);border-radius:.5rem}
button{background:#3342a4;color:white;cursor:pointer}section,details{padding:1rem;border:1px solid var(--edge);border-radius:.8rem;margin-top:1rem}
summary{cursor:pointer;font-weight:600}label,form{min-width:0;max-width:100%}input:not([type=checkbox]),select{display:block}
h1,h2{margin:.25rem 0}table{width:100%;border-collapse:collapse}td,th{text-align:left;border-bottom:1px solid var(--edge);padding:.45rem}
@media print{form,details,nav,button{display:none}}
</style>
<header><h1>Campus · Registrar</h1>
@if($actor)
<form method="post">{{ $actor->account }} · {{ $actor->role }}
<input type="hidden" name="token" value="{{ $token }}"><button name="action" value="logout">Sign out</button></form>
@endif
</header>
@if($error)<p role="status">{{ $error }}</p>@endif
@if(!$actor || $actor->role==='registrar')
<p>Use fictional records only. Account names use 3–32 letters, digits, underscores or hyphens. Use a unique passphrase of 12–72 bytes.</p>
@foreach($actor?['register'=>'Register student','lecturer'=>'Create lecturer']:['login'=>'Sign in','register'=>'Register student'] as $key=>$label)
<details @if($key==='login') open @endif><summary>{{ $label }}</summary>
<form method="post" id="{{ $key }}"><input type="hidden" name="token" value="{{ $token }}">
@if($key==='register')<label>Student name<input required name="name" maxlength="80"></label>@endif
<label>Account<input required name="account" autocomplete="username"></label>
<label>Passphrase<input required name="password" type="password" autocomplete="{{ $key==='login'?'current-password':'new-password' }}"></label>
<button name="action" value="{{ $key }}">{{ $label }}</button></form>
</details>
@endforeach
@endif
@if($actor)
<section><h2>{{ $term }} · {{ $rows->unique('id')->count() }} students · {{ $rows->count() }} enrollments</h2>
<form><label>Term<input name="term" value="{{ $term }}" required pattern="[0-9]{4}-[A-Z]"></label><button>View term</button><button name="report" value="1">Download roster CSV</button></form>
<div style="overflow:auto"><table><thead><tr><th>Student</th><th>Course</th><th>Subject</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td>{{ $row->name }}</td><td>{{ $row->course }}</td><td>{{ $row->subject }}</td></tr>
@empty<tr><td colspan="3">No enrollments for this term.</td></tr>@endforelse
</tbody></table></div></section>
@if($actor->role==='registrar')
<details><summary>Manage catalog</summary>
@foreach(['course','subject'] as $entity)
@if($entity==='course' || $courses->isNotEmpty())
<form method="post" id="{{ $entity }}">
<input type="hidden" name="token" value="{{ $token }}">
<label>Entry<select name="edit"><option value="0">New {{ $entity }}</option>
@foreach(($entity==='course'?$courses:$subjects) as $item)<option value="{{ $item->id }}">Rename {{ $item->course ?? '' }} {{ $item->title }}</option>@endforeach
</select></label>
@if($entity==='subject')<label>Parent course<select name="course">@foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach</select></label>@endif
<label>Title<input name="title" maxlength="80" required></label>
<button name="action" value="{{ $entity }}">Save {{ $entity }}</button></form>
@endif
@endforeach
</details>
@endif
<section><h2>{{ $actor->role==='student'?'My profile':'Directory' }} · {{ $total }} matches</h2>
<form><input type="hidden" name="term" value="{{ $term }}"><label>Search by account or name<input name="search" value="{{ $search }}"></label>
<label>Filter<select name="status"><option value="">Any status</option><option value="1" @selected($filter==='1')>Active</option><option value="0" @selected($filter==='0')>Inactive</option></select></label><button>Search</button></form>
@foreach($students as $s)
<details><summary>{{ $s->name }} · {{ $s->account }} · {{ $s->active?'Active':'Inactive' }}</summary>
<p>Student number {{ $s->id }}</p>
@if($actor->role==='registrar')
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="student" value="{{ $s->id }}">
<label>Name<input required name="name" value="{{ $s->name }}"></label>
<label><input type="checkbox" name="active" value="1" @checked($s->active)> Active</label>
<button name="action" value="profile">Update profile</button></form>
@if($s->active && $subjects->isNotEmpty())
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="student" value="{{ $s->id }}">
<label>Subject<select name="subject">@foreach($subjects as $j)<option value="{{ $j->id }}">{{ $j->course }} · {{ $j->title }}</option>@endforeach</select></label>
<label>Term<input name="term" value="{{ $term }}" required pattern="[0-9]{4}-[A-Z]"></label>
<button name="action" value="enroll">Enroll</button></form>
@endif
@endif
</details>
@endforeach
<nav>Page {{ $page }}
@foreach([$page-1,$page+1] as $n)
@if($n>=1 && ($n<$page || ($n-1)*10<$total))
<a href="?{{ http_build_query(['term'=>$term,'status'=>$filter,'search'=>$search,'page'=>$n]) }}">{{ $n<$page?'Previous':'Next' }}</a>
@endif
@endforeach
</nav></section>
@endif
</html>
