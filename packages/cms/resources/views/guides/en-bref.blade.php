{{-- Encadré « En bref » d'un guide : catégorie, dates, temps de lecture et auteur. --}}
<p class="en-bref-titre">En bref</p>
<dl class="en-bref-liste">
    <div><dt>Catégorie</dt><dd><a href="{{ \Appolo\Cms\Models\Guide::racine() }}?categorie={{ $guide->categorie }}">{{ $guide->categorieLabel() }}</a></dd></div>
    @if ($guide->published_at)<div><dt>Publié le</dt><dd><time datetime="{{ $guide->published_at->toDateString() }}">{{ $guide->published_at->translatedFormat('j F Y') }}</time></dd></div>@endif
    @if ($guide->published_at && $guide->updated_at?->copy()->startOfDay()->gt($guide->published_at->copy()->startOfDay()))<div><dt>Mis à jour le</dt><dd>{{ $guide->updated_at->translatedFormat('j F Y') }}</dd></div>@endif
    <div><dt>Lecture</dt><dd>{{ $guide->readingMinutes() }} min</dd></div>
    <div><dt>Auteur</dt><dd>{{ $guide->authorName() }}</dd></div>
</dl>
