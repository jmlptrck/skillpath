@props(['block','day'])
<details>
    <summary class="text-link cursor-pointer">Reschedule</summary>
    <form method="post" action="{{route('plan.adjust')}}" class="mt-1 flex flex-wrap items-end gap-2">@csrf
        <input type="hidden" name="key" value="{{$block['key']}}">
        <label>Resume from<input class="field block" type="date" name="until" min="{{App\Learning\StudyHistory::today()->addDay()->toDateString()}}" value="{{\Carbon\CarbonImmutable::parse($day)->addDay()->toDateString()}}" required></label>
        <button class="action" name="action" value="defer">Move activity</button>
    </form>
</details>
