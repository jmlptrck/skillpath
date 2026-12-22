@props(['title', 'rows'])
<section class="card min-w-0">
    <h2 class="heading">{{ $title }}</h2>
    @if ($rows->isNotEmpty() && (isset($rows->first()['score']) || $rows->sum('minutes') + $rows->sum('xp') > 0))
        <div class="relative mt-3 h-56">
            <canvas data-report="{{ $rows->values()->toJson() }}" role="img" aria-label="{{ $title }} · values available in the table"></canvas>
        </div>
        <details class="mt-4">
            <summary class="cursor-pointer text-sm font-semibold text-accent-content">View data</summary>
            <table class="mt-3 w-full text-left text-sm">
                <thead><tr>
                    <th>Period</th>
                    @if (isset($rows->first()['score'])) <th>Score</th> @else <th>Minutes</th><th>XP</th> @endif
                </tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="py-1">{{ $row['label'] }}</td>
                            @if (isset($row['score'])) <td>{{ $row['score'] }}%</td> @else <td>{{ $row['minutes'] }}</td><td>{{ $row['xp'] }}</td> @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @else
        <p class="empty mt-4">No results recorded for this period.</p>
    @endif
</section>
