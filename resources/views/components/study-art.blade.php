<svg {{ $attributes }} aria-hidden="true" viewBox="0 0 450 230" fill="none" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="case" x2=".8" y2="1">
            <stop stop-color="white"/><stop offset=".6" stop-color="#cec5ff"/><stop offset="1" stop-color="#987aff"/>
        </linearGradient>
        <linearGradient id="screen" x2="1" y2="1">
            <stop stop-color="#252054"/><stop offset="1" stop-color="#4732a2"/>
        </linearGradient>
        <linearGradient id="tile" x2=".4" y2="1">
            <stop stop-color="#fff"/><stop offset="1" stop-color="#d7cdff"/>
        </linearGradient>
        <linearGradient id="keys" x2="0" y2="1">
            <stop stop-color="#5d45bb"/><stop offset="1" stop-color="#8367df"/>
        </linearGradient>
        <filter id="blur" x="-50%" y="-200%" width="200%" height="500%"><feGaussianBlur stdDeviation="9"/></filter>
        <path id="spark" d="M0-10Q1-1 9 0Q1 1 0 10Q-1 1-9 0Q-1-1 0-10" fill="#fff"/>
    </defs>
    <g stroke="#e5dcff" opacity=".35">
        <ellipse cx="229" cy="120" rx="208" ry="67" transform="rotate(-14 229 120)"/>
        <ellipse cx="239" cy="118" rx="180" ry="80" transform="rotate(20 239 118)" stroke-dasharray="5 5"/>
    </g>
    <ellipse cx="228" cy="200" rx="123" ry="9" fill="#3314aa" opacity=".65" filter="url(#blur)"/>
    <g transform="rotate(-6 233 117)">
        <g transform="translate(158 35) skewX(-7)">
            <rect x="5" width="179" height="125" rx="10" fill="#9878f4"/>
            <rect width="180" height="124" rx="10" fill="url(#case)" stroke="#faf5ff"/>
            <rect x="6" y="6" width="168" height="111" rx="6" fill="url(#screen)"/>
            <path d="M7 23H173M27 23V116" stroke="#7362bd" stroke-opacity=".6"/>
            <circle cx="17" cy="15" r="2.7" fill="#ff898b"/><circle cx="26" cy="15" r="2.7" fill="#ffd77b"/><circle cx="35" cy="15" r="2.7" fill="#68ead6"/>
            <g stroke-width="4.5" stroke-linecap="round">
                <path d="M39 36h18m-8 22h15m-5 22h28m-48 22h7" stroke="#eb91ff"/>
                <path d="M66 36h43M60 69h31m-42 22h20" stroke="#7de9ee"/>
                <path d="M49 47h27m-3 11h37m-10 11h18m-22 11h13" stroke="#ffcd87"/>
                <path d="M118 36h11M85 47h42m-8 11h22M78 91h36" stroke="#a594ff"/>
                <path d="M17 35h1m-1 11h1m-1 11h1m-1 11h1m-1 11h1m-1 11h1m-1 11h1" stroke="#7972bc"/>
            </g>
        </g>
        <path d="M66 182v6q0 7 10 8h174q9 0 17-4l55-29v-8z" fill="#8a70e7"/>
        <path d="M66 183v5q0 7 10 8h174l9-8z" fill="#b3a5fc"/>
        <path d="M143 155h179l-61 32q-5 2-12 2H73q-13-1-4-7z" fill="url(#case)" stroke="#e6dfff"/>
        <path d="M144 159h152l-35 16H106z" fill="url(#keys)" stroke="#aca0f8"/>
        <path d="M136 163h151m-162 4h155m-165 4h155M160 159l-35 16m52-16-35 16m52-16-35 16m52-16-35 16m52-16-35 16m52-16-35 16m52-16-35 16m52-16-35 16" stroke="#c6b9ff"/>
        <path d="M159 178h44l-16 8h-46z" fill="#b2a2ef"/>
    </g>
    <g transform="translate(65 64) rotate(-12)">
        <rect y="5" width="63" height="57" rx="14" fill="#a089fd"/>
        <rect width="63" height="57" rx="14" fill="url(#tile)" stroke="white"/>
        <path d="m21 20-10 9 10 8m21-17 10 9-10 8M35 15l-8 27" stroke="#6c45e6" stroke-linecap="round" stroke-linejoin="round" stroke-width="4.5"/>
    </g>
    <g transform="translate(325 113) rotate(12)">
        <rect y="5" width="58" height="59" rx="14" fill="#a089fd"/>
        <rect width="58" height="59" rx="14" fill="url(#tile)" stroke="white"/>
        <path d="M16 42V33M29 42V24M42 42V15" stroke-width="8" stroke-linecap="round" stroke="#7552eb"/>
        <path d="M16 42V33" stroke-width="8" stroke-linecap="round" stroke="#ff9885"/>
        <path d="M29 42V24" stroke-width="8" stroke-linecap="round" stroke="#48c4cd"/>
    </g>
    <use href="#spark" x="47" y="140"/><use href="#spark" x="370" y="51"/><use href="#spark" x="115" y="29"/>
    <circle cx="403" cy="85" r="4" fill="#ffe096"/><circle cx="60" cy="177" r="4" fill="#a2fff4"/>
</svg>
