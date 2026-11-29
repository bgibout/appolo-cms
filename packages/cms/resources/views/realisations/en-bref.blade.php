{{-- Encadré « En bref » d'une réalisation : la fiche du projet, puis les technologies et l'équipe s'il y en a. --}}
<p class="en-bref-titre">En bref</p>
<dl class="en-bref-liste">{!! $meta !!}</dl>
@if (count($outils))
    <p class="en-bref-sous">Technologies</p>
    <ul class="real-outils">@foreach ($outils as $o)<li>{{ $o }}</li>@endforeach</ul>
@endif
@if (count($membres))
    <p class="en-bref-sous">L'équipe du projet</p>
    <ul class="real-equipe">
        @foreach ($membres as $m)<li><b>{{ $m['nom'] }}</b>@if (filled($m['role'] ?? null))<span>{{ $m['role'] }}</span>@endif</li>@endforeach
    </ul>
@endif
