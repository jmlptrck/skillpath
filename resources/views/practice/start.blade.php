<form method="post" action="{{ route('practice.start',['activity'=>$id]) }}" x-data="{busy:false}" @submit="busy=true">
    @csrf
    <input type="hidden" name="mode" value="{{ $mode }}">
    <button class="{{ $mode==='guided'?'primary':'action' }}" :disabled="busy">
        <span x-show="!busy">{{ $label }}</span><span x-cloak x-show="busy">Opening…</span>
    </button>
</form>
