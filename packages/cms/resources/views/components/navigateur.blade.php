{{-- Capture de l'appli présentée dans une fenêtre de navigateur. --}}
@props(['id' => null, 'barre' => null, 'eager' => false])
<div {{ $attributes->class(['browser']) }}>
    <div class="bar" aria-hidden="true"><i></i><i></i><i></i>@if (filled($barre))<span>{{ $barre }}</span>@endif</div>
    <x-media :id="$id" :eager="$eager" sizes="(max-width: 900px) 100vw, 640px" />
</div>
