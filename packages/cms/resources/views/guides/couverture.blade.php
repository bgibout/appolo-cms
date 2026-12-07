{{-- Couverture d'un guide ; en portrait, elle garde une taille d'affiche ; aux proportions d'un écran, elle passe dans un cadre de tablette. --}}
<figure @class(['guide-cover', 'portrait' => $portrait, 'ecran' => $ecran ?? false])><x-media :id="$guide->cover_media" eager :sizes="$sizes" /></figure>
