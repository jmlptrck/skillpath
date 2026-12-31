<div class="max-w-full overflow-x-auto rounded-xl border border-slate-200 dark:border-white/15" tabindex="0" role="region" aria-label="{{ $caption }}">
    <table class="w-full text-left text-sm whitespace-nowrap">
        <caption class="p-3 text-left font-bold">{{ $caption }}</caption>
        <thead class="bg-indigo-50 dark:bg-indigo-400/15"><tr><th scope="col" class="p-3">Index</th>
            @foreach($headers as $field)<th scope="col" class="p-3">{{ $field }}
                @isset($types)<span class="muted block text-xs">{{ $types[$loop->index] }}</span>@endisset
            </th>@endforeach
        </tr></thead>
        <tbody class="divide-y divide-slate-200 dark:divide-white/10">
            @foreach($rows as $row)<tr><th scope="row" class="p-3">{{ $indexes[$loop->index] ?? $loop->index }}</th>
                @foreach($row as $cell)<td class="p-3">{{ $cell===null || $cell===''?'Missing':(is_bool($cell)?($cell?'True':'False'):$cell) }}</td>@endforeach
            </tr>@endforeach
        </tbody>
    </table>
</div>
