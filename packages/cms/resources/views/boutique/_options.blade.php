{{-- Options cochables d'une formule ($optionsOffre : sku, titre, description, prix ; $coches : codes déjà cochés ; $court : une ligne,
     dans une carte de formule, l'explication étant donnée une fois dans la bande des options). --}}
@if (count($optionsOffre ?? []))
    <fieldset @class(['fiche-options', 'court' => $court ?? false])>
        <legend class="sr">Options</legend>
        @foreach ($optionsOffre as $o)
            <label class="fiche-option">
                <input type="checkbox" name="options[]" value="{{ $o['sku'] }}" @checked(in_array($o['sku'], $coches ?? [], true))>
                <span><b>{{ $o['titre'] }}</b> <span class="fiche-option-prix">+ {{ $o['prix'] }}</span>@if (! ($court ?? false) && $o['description'] !== '')<small>{{ $o['description'] }}</small>@endif</span>
            </label>
        @endforeach
    </fieldset>
@endif
