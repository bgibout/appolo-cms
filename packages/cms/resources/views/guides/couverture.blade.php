{{-- Couverture d'un guide ; en portrait, elle garde une taille d'affiche. --}}
<figure @class(['guide-cover', 'portrait' => $portrait])><x-media :id="$guide->cover_media" eager :sizes="$sizes" /></figure>
