<details>
    <summary>Function guide</summary>
    <p>Parentheses call a function. Inside them, positional arguments follow the given order. A named argument like sep uses its parameter name. In a method call the dot selects an operation on the object to its left.</p>
    @foreach (once(fn () => Illuminate\Support\Facades\File::json(resource_path('courses/python/functions.json'), JSON_THROW_ON_ERROR)) as $function => $description)
        @if (in_array($function, $guide['functions'], true))
            <p class="my-3"><strong>{{ $function }}{{ in_array($function, ['loc', 'iloc'], true) ? '[]' : '()' }}</strong> {{ $description }}</p>
        @endif
    @endforeach
</details>
