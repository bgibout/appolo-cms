@php
    use Appolo\Cms\Filament\Resources\Pages\PageResource;
    $pluriel = fn (int $n, string $un, string $plusieurs) => $n.' '.($n > 1 ? $plusieurs : $un);
@endphp
<x-filament-widgets::widget>
    @include('cms::admin.widgets._style')
    <x-filament::section heading="État du site" icon="heroicon-o-document-magnifying-glass">
        <x-slot name="afterHeader">
            <span class="tdb-meta">
                Version {{ $version['actuelle'] }}
                @if ($version['disponible']) · <strong style="color: var(--warning-600)">{{ $version['disponible'] }} disponible</strong>@endif
            </span>
        </x-slot>
        <div class="tdb-grille">
            <div class="tdb-carte">
                <h4 style="font-size:.875rem;font-weight:600;margin:0">Modifiés récemment</h4>
                <ul class="tdb-liste">
                    @forelse ($modifies as $ligne)
                        <li><a href="{{ $ligne['url'] }}">
                            <span class="tdb-nom">{{ $ligne['titre'] }} <em>· {{ $ligne['type'] }} · {{ $ligne['statut'] }}</em></span>
                            <span class="tdb-meta">{{ $ligne['date']?->diffForHumans() }}@if ($ligne['par']) · {{ $ligne['par'] }}@endif</span>
                        </a></li>
                    @empty
                        <li class="tdb-vide">Aucun contenu pour l'instant.</li>
                    @endforelse
                </ul>
                <div class="tdb-pied">
                    @if ($attente['brouillons'] || $attente['programmees'])
                        {{ collect([$attente['brouillons'] ? $pluriel($attente['brouillons'], 'brouillon', 'brouillons') : null, $attente['programmees'] ? $pluriel($attente['programmees'], 'publication programmée', 'publications programmées') : null])->filter()->join(' · ') }} ·
                    @endif
                    <a href="{{ PageResource::getUrl('create') }}">Nouvelle page</a>
                </div>
            </div>

            <div class="tdb-carte">
                <h4 style="font-size:.875rem;font-weight:600;margin:0">À corriger pour le référencement</h4>
                @if (collect($points)->sum('total') === 0)
                    <p class="tdb-vide tdb-ok">Rien à signaler : descriptions et textes alternatifs sont en place 👍</p>
                @else
                    @foreach ($points as $point)
                        @continue($point['total'] === 0)
                        <div class="tdb-point">
                            <h4><span>{{ $point['titre'] }}</span><span class="tdb-meta">{{ $point['total'] }}</span></h4>
                            <p class="tdb-aide">{{ $point['aide'] }}</p>
                            <ul class="tdb-liste" style="margin-top:.5rem">
                                @foreach ($point['elements'] as $element)
                                    <li><a href="{{ $element['url'] }}"><span class="tdb-nom">{{ $element['nom'] }}</span><span class="tdb-meta">Corriger →</span></a></li>
                                @endforeach
                                @if ($point['total'] > count($point['elements']))
                                    <li class="tdb-vide">et {{ $point['total'] - count($point['elements']) }} autres</li>
                                @endif
                            </ul>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
