{{-- Aperçu en direct dans la fenêtre de saisie d'un bloc : redessiné après chaque modification, sans enregistrer. --}}
@php($chemin = $schemaComponent->getContainer()->getStatePath())
@php($niveau = (int) (preg_match('/^mountedActions\.(\d+)\./', (string) $chemin, $m) ? $m[1] : 0))
<div class="cms-apercu-modale" wire:ignore x-data="cmsApercuModale(@js($type), @js($chemin), {{ $niveau }}, {{ \Appolo\Cms\Support\Apercu::LARGEUR }})">
    <div class="cms-apercu-titre"><span>Aperçu</span><span class="cms-apercu-etat" x-text="etat"></span></div>
    <div class="cms-apercu-cadre">
        <iframe x-ref="cadre" title="Aperçu du bloc" tabindex="-1" sandbox="allow-same-origin"></iframe>
    </div>
</div>
