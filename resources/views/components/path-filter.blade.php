@props(['paths'])
<select name="path" class="field" aria-label="Learning path">
    <option value="">All paths</option>
    @foreach ($paths as $path)
        <option value="{{ $path->slug }}" @selected(request('path') === $path->slug)>{{ ucfirst($path->slug) }}</option>
    @endforeach
</select>
