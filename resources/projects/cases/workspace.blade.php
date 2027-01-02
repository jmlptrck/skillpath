<p>Use invented aliases, events and text only. Never upload a real complaint or personal information.</p>
<section><h2>Cases in your remit</h2>
@forelse($counts as $count)<p>{{ $count->category }} · {{ $count->status }} · {{ $count->total }}</p>
@empty<p>No registered cases.</p>@endforelse
<a href="?report=1">Export counts without names</a></section>
@if($actor->role!=='officer')
<details><summary>Register complaint</summary>
@if($officers->isEmpty())<p>A manager must create a hearing officer first.</p>
@else
<form method="post">
<input type="hidden" name="token" value="{{ $token }}">
<label>Complainant alias<input name="complainant" required></label>
<label>Respondent alias<input name="respondent" required></label>
<label>Category<select name="category">@foreach($categories as $category)<option>{{ $category }}</option>@endforeach</select></label>
<label>Officer<select name="officer">@foreach($officers as $id=>$officer)<option value="{{ $id }}">{{ $officer }}</option>@endforeach</select></label>
<label>Summary<input name="summary" required maxlength="100"></label>
<button name="action" value="register">Register case</button></form>
@endif</details>
@endif
<form><label>Show cases<select name="status"><option value="">All statuses</option>
@foreach(['Open','Scheduled','Resolved','Archived'] as $label)<option @selected($status===$label)>{{ $label }}</option>@endforeach
</select></label><button>Filter</button></form>
@foreach($cases as $case)
<details><summary>Case {{ $case->id }} · {{ $case->category }} · {{ $case->status }}</summary>
<p>{{ $case->summary }} · Assigned to {{ $officers[$case->officer] }}</p>
@foreach($parties[$case->id] as $party)<p>{{ $party->role }} · {{ $party->alias }}</p>@endforeach
@foreach($hearings[$case->id] ?? [] as $hearing)<p>Room {{ $hearing->room }} · {{ $hearing->slot }} Manila</p>@endforeach
@foreach($documents[$case->id] ?? [] as $file)<p><a href="?document={{ $file->id }}">Download text record {{ $file->id }}</a> · {{ $file->added_at }} UTC</p>@endforeach
@if($case->resolution)<p>Resolution · {{ $case->resolution }}</p>@endif
@if(!in_array($case->status,['Resolved','Archived']))
<form method="post" enctype="multipart/form-data"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="case" value="{{ $case->id }}">
<label>Fictional text only, up to 32 KiB<input type="file" required name="attachment" accept=".txt"></label><button name="action" value="attach">Attach</button></form>
@if($actor->role!=='intake')
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="case" value="{{ $case->id }}">
<label>Room<select name="room"><option>A</option><option>B</option></select></label>
<label>Hour in Manila<input type="datetime-local" step="3600" name="slot" required></label><button name="action" value="schedule">Schedule</button></form>
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="case" value="{{ $case->id }}">
<label>Resolution<input required name="resolution" maxlength="100"></label><button name="action" value="resolve">Resolve</button></form>
@endif
@elseif($case->status==='Resolved' && $actor->role==='manager')
<form method="post"><input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="case" value="{{ $case->id }}"><button name="action" value="archive">Archive case</button></form>
@endif
<h3>History</h3>
@foreach($events[$case->id] as $event)<p>{{ $event->logged_at }} UTC · User {{ $event->actor }} · {{ $event->event }}</p>@endforeach
</details>
@endforeach
