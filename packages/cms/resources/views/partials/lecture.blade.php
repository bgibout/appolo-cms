{{-- Zone de lecture : $debut (blocs de texte) à gauche, $encadre (HTML de l'encadré « En bref ») à droite, puis $suite
     sur toute la largeur. À n'inclure que si $debut n'est pas vide (voir Support\Lecture::scinder). --}}
<div class="sec esp-normal lecture-zone">
    <div class="in lecture-grille">
        <div class="lecture-textes">
            @include('cms::partials.blocs', ['blocks' => $debut, 'page' => null, 'avecH1' => true])
        </div>
        <aside class="en-bref" aria-label="En bref">{!! $encadre !!}</aside>
    </div>
</div>
@include('cms::partials.blocs', ['blocks' => $suite, 'page' => null, 'avecH1' => true])
