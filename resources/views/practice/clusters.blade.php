<x-layouts::app title="Clustering lab">
    <div class="space-y-4">
        <h2 class="heading">Clustering lab</h2>
        <p>Compare four methods on all 100 accounts in the customer-groups teaching file. Select features known before churn. Account codes and churn are excluded. Churn is used only to profile the resulting groups.</p>
        <form method="post" class="card grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3" action="{{ route('practice.clusters') }}">
            @csrf
            <fieldset><legend>Features</legend>
                @foreach(['orders'=>'Order count','basket_php'=>'Basket (PHP)'] as $key=>$label)
                    <label class="block"><input type="checkbox" name="features[]" value="{{ $key }}" @checked(in_array($key,$params['features']))> {{ $label }}</label>
                @endforeach
            </fieldset>
            @foreach(['scale'=>['standard','minmax','none'],'linkage'=>['ward','complete','average','single']] as $key=>$options)
                <label>{{ ucfirst($key) }}<select name="{{ $key }}" class="field block w-full">
                    @foreach($options as $choice)<option @selected($choice===$params[$key])>{{ $choice }}</option>@endforeach
                </select></label>
            @endforeach
            @foreach(['k'=>['Clusters (2–8)',2,8,1],'eps'=>['DBSCAN radius',0.001,1000,0.001],'min_samples'=>['Minimum neighbors including self',2,100,1]] as $key=>[$label,$min,$max,$step])
                <label>{{ $label }}<input class="field block w-full" name="{{ $key }}" required type="number" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ $params[$key] }}"></label>
            @endforeach
            <button class="primary">Compare methods</button>
        </form>
        <p class="muted text-sm">Distances are Euclidean. Standard scaling uses standard deviations. Min-max scaling maps each column to [0,1]. Without scaling, large peso differences may overwhelm order counts. Reconsider the radius after changing scale.</p>
        @if($result)
            <p>Higher silhouette and Calinski–Harabasz scores and a lower Davies–Bouldin index can suggest separation. Noise is excluded from these scores. A dash indicates fewer than two groups or one group per observation. Check coverage and practical meaning before choosing.</p>
            <div class="overflow-auto" tabindex="0">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead><tr>@foreach(['Method','Groups','Silhouette','Davies–Bouldin','Calinski–Harabasz','Noise'] as $label)<th class="p-2">{{ $label }}</th>@endforeach</tr></thead>
                    @foreach($result['models'] as $method=>$model)
                        <tr><th class="p-2">{{ $method }}</th><td>{{ $model['k'] }}</td>@foreach($model['scores'] as $v)<td>{{ $v??'—' }}</td>@endforeach<td>{{ $model['noise'] }}%</td></tr>
                    @endforeach
                </table>
            </div>
            <p class="text-sm">K-Means · seed 42 · ten starts · inertia {{ $result['inertia'] }}. DBSCAN · {{ $result['core'] }} core and {{ $result['border'] }} border points. DIANA splits the widest group using a splinter group. Sizes after each split @foreach($result['splits'] as $sizes) → {{ implode(' + ',$sizes) }} @endforeach</p>
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach($result['models'] as $method=>$model)
                    <section class="card min-w-0 space-y-2">
                        <h3 class="font-bold">{{ $method }}</h3>
                        <p class="text-xs">Horizontal · orders. Vertical · basket PHP. The display uses both raw axes even for a single-feature fit. Gray means noise.</p>
                        <svg viewBox="0 0 320 180" role="img" aria-label="{{ $method }} assignments, listed below">
                            <path d="M28 6V158H314" fill="none" stroke="currentColor"/>
                            @php($x=max(array_column($result['source'],1)))
                            @php($y=max(array_column($result['source'],2)))
                            <text x="0" y="12" fill="currentColor" font-size="10">{{ $y }}</text>
                            <text x="300" y="174" fill="currentColor" font-size="10">{{ $x }}</text>
                            @foreach($result['source'] as $i=>$row)
                                @php($label=$model['labels'][$i])
                                <circle cx="{{ 28+280*$row[1]/$x }}" cy="{{ 158-148*$row[2]/$y }}" r="3.6" fill="{{ $label===-1?'#9299a5':'hsl('.(($label*137)%360).' 67% 48%)' }}">
                                    <title>{{ $row[0] }} · {{ $row[1] }} orders · ₱{{ $row[2] }} · Group {{ $label }}</title>
                                </circle>
                            @endforeach
                        </svg>
                        @foreach($model['profiles'] as [$label,$count,$orders,$basket,$rate])
                            <p class="text-sm">{{ $label==-1?'Noise':'Group '.$label }} · {{ $count }} accounts · mean {{ $orders }} orders · mean ₱{{ $basket }} · {{ round(100*$rate,1) }}% churn</p>
                        @endforeach
                    </section>
                @endforeach
            </div>
            <details><summary class="cursor-pointer font-semibold">Assignments for every account</summary>
                <div class="max-h-96 overflow-auto" tabindex="0"><table class="w-full text-left text-sm whitespace-nowrap"><thead><tr><th>Account</th><th>Orders</th><th>Basket PHP</th>@foreach($result['models'] as $method=>$model)<th class="px-2">{{ $method }}</th>@endforeach</tr></thead>
                @foreach($result['source'] as $i=>$row)<tr><td>{{ $row[0] }}</td><td>{{ $row[1] }}</td><td>{{ $row[2] }}</td>@foreach($result['models'] as $model)<td class="px-2">{{ $model['labels'][$i] }}</td>@endforeach</tr>@endforeach</table></div>
            </details>
            <p>Which model would you deploy? Record one profile, a coverage limitation and a proposed experiment. Group numbers are arbitrary. Compare customer membership across methods.</p>
            <details><summary>Reference interpretation</summary><p>For outreach requiring assignment of every account, examine centroid or hierarchical profiles first. A dense core can be useful for targeted offers even if DBSCAN leaves unusual buyers for separate investigation. A group’s higher churn rate cannot demonstrate that an offer will work.</p></details>
        @endif
    </div>
</x-layouts::app>
