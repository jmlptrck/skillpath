<form class="card flex flex-wrap items-center gap-4" method="POST" action="{{ route('study.preferences') }}">
    @csrf
    @method('PUT')
    <div class="flex-1 basis-56">
        <h2 class="font-bold">{{ auth()->user()->free_study ? 'Free study' : 'Guided study' }}</h2>
        <p class="muted mt-1 text-sm">{{ auth()->user()->free_study ? 'Open lessons in any order.' : 'Complete earlier lessons in each path to unlock the next one.' }}</p>
    </div>
    <button name="free_study" value="{{ auth()->user()->free_study ? 0 : 1 }}" class="action">Switch to {{ auth()->user()->free_study ? 'guided' : 'free' }} study</button>
</form>
