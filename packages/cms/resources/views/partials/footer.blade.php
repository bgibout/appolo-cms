@php($s = \Appolo\Cms\Models\Setting::class)
<footer class="site-f">
    <div class="in">
        <div class="brand">
            @include('cms::partials.logo', ['negatif' => true])
            @if (filled($s::get('accroche')))<p class="accroche">{{ $s::get('accroche') }}</p>@endif
            <p>{{ filled($s::get('mention_editeur')) ? $s::get('mention_editeur') : 'Édité par '.$s::get('raison_sociale').'.' }}</p>
            @php($reseaux = array_filter(['LinkedIn' => $s::get('linkedin'), 'Facebook' => $s::get('facebook'), 'Instagram' => $s::get('instagram'), 'YouTube' => $s::get('youtube')]))
            @if ($reseaux)
                <div class="social">@foreach ($reseaux as $nom => $url)<a href="{{ $url }}" target="_blank" rel="noopener">{{ $nom }}</a>@endforeach</div>
            @endif
        </div>
        @foreach (\Appolo\Cms\Models\Menu::whereIn('location', ['pied-1', 'pied-2', 'pied-3'])->orderBy('location')->get() as $menu)
            @php($items = \Appolo\Cms\Models\Menu::resolved($menu->location))
            @if (count($items))
                <nav aria-label="{{ $menu->name }}">
                    <h2>{{ $menu->name }}</h2>
                    <ul>@foreach ($items as $item)<li><a @class(['btn p' => $item['bouton']]) href="{{ $item['url'] }}" @if ($item['nouvel_onglet']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a></li>@endforeach</ul>
                </nav>
            @endif
        @endforeach
        <div class="legal">
            <span>© {{ now()->year }} {{ $s::get('raison_sociale') }}</span>
            @foreach (\Appolo\Cms\Models\Menu::resolved('legal') as $item)<a href="{{ $item['url'] }}" @if ($item['nouvel_onglet']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>@endforeach
        </div>
    </div>
</footer>
