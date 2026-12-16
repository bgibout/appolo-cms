{{-- « À retenir » à côté d'une couverture en portrait : les premiers intertitres du guide, en liens vers leur partie. --}}
<div class="a-retenir">
    <p class="en-bref-titre">À retenir</p>
    <ol>@foreach ($entrees as $entree)<li><a href="#{{ $entree['id'] }}">{{ $entree['titre'] }}</a></li>@endforeach</ol>
</div>
