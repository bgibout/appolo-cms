{{-- Panneau « Côte à côte » : la page entière à droite, mise à jour pendant la saisie. Ouvert par l'action d'en-tête. --}}
<div wire:ignore x-data="cmsApercuPage({{ \Appolo\Cms\Support\Apercu::LARGEUR }})" x-on:cms-cote.window="basculer()" hidden>
    <template x-teleport="body">
        <aside class="cms-cote" x-show="ouvert" x-cloak aria-label="Aperçu de la page">
            <div class="cms-cote-barre">
                <b>Aperçu</b>
                <span class="cms-apercu-etat" x-text="etat"></span>
                <span class="cms-cote-largeurs" role="group" aria-label="Largeur">
                    <template x-for="l in largeurs" :key="l.nom">
                        <button type="button" x-on:click="largeur = l.px; ajuster()" :aria-pressed="largeur === l.px" x-text="l.nom"></button>
                    </template>
                </span>
                <button type="button" class="cms-cote-fermer" x-on:click="basculer()" aria-label="Fermer l'aperçu">×</button>
            </div>
            <div class="cms-cote-zone">
                <iframe title="Aperçu de la page" sandbox="allow-same-origin"></iframe>
            </div>
        </aside>
    </template>
</div>
