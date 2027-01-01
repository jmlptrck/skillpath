@props(['track'])
<a class="text-link block" href="{{route('coding.show',['kind'=>$track==='python'?'drill':'project','ref'=>$track==='python'?'digos':'students','task'=>'guided'])}}">
    Optional practical · {{ $track==='python'?'Digos data investigation':'Student directory' }} →
</a>
