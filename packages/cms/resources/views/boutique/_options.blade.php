{{-- Options cochables d'une formule ($optionsOffre : sku, titre, description, prix ; $cle : rang de la formule ; $coches : codes déjà cochés). --}}
@if (count($optionsOffre ?? []))
    <fieldset class="fiche-options">
        <legend class="sr">Options</legend>
        @foreach ($optionsOffre as $o)
            <label class="fiche-option">
                <input type="checkbox" name="options[]" value="{{ $o['sku'] }}" @checked(in_array($o['sku'], $coches ?? [], true))>
                <span><b>{{ $o['titre'] }}</b> <span class="fiche-option-prix">+ {{ $o['prix'] }}</span>@if ($o['description'] !== '')<small>{{ $o['description'] }}</small>@endif</span>
            </label>
        @endforeach
    </fieldset>
@endif
