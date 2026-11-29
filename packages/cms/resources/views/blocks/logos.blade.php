@php($clients = array_filter($data['clients'] ?? [], fn ($c) => ! empty($c['accord'])))
@if (count($clients))
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :options="$options" />
        <div @class(['refs', 'partenaires' => ($data['style'] ?? 'cartes') === 'partenaires'])>
            @foreach ($clients as $c)
                @if (filled($c['lien'] ?? null))
                    <a class="ref" href="{{ $c['lien'] }}" target="_blank" rel="noopener">@include('cms::blocks.partials.ref', ['c' => $c])</a>
                @else
                    <div class="ref">@include('cms::blocks.partials.ref', ['c' => $c])</div>
                @endif
            @endforeach
        </div>
    </div>
@endif
