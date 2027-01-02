@props(['session'=>null,'block'=>null])
<form action="{{route('daily.save')}}" method="post" {{ $attributes->class('flex flex-wrap gap-2') }}>
    @csrf
    <input type="hidden" name="day" value="{{ $session?->day ?? App\Learning\StudyHistory::today()->toDateString() }}">
    <input type="hidden" name="revision" value="{{ $session?->revision ?? 0 }}">
    @if($block!==null)<input type="hidden" name="block" value="{{ $block }}">@endif
    {{ $slot }}
</form>
