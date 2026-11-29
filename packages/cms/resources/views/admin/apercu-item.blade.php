{{-- Aperçu d'un bloc replié dans l'éditeur ($__data : état brut du bloc transmis par Filament). --}}
@php($raw = \Illuminate\Support\Arr::except($__data, ['__env', '__livewire', '_instance', 'app', 'errors', 'slot', 'attributes']))
<div class="cms-apercu-cadre" x-data="cmsApercuCadre({{ \Appolo\Cms\Support\Apercu::LARGEUR }})">
    <iframe x-ref="cadre" title="Aperçu du bloc" tabindex="-1" sandbox="allow-same-origin" srcdoc="{{ \Appolo\Cms\Support\Apercu::fromBuilderItem($raw) }}"></iframe>
</div>
