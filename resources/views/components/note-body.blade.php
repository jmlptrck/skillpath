@props(['body'])
<div class="note-body">{!! Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]) !!}</div>
