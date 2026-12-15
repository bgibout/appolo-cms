<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Diagnostic\PageSpeed;
use Appolo\Cms\Support\Integrations;
use Appolo\Cms\Support\Modules as ListeModules;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;

/** Configuration › Modules : fonctions activables du site (Support\Modules) et leurs réglages propres. */
class Modules extends PageDeReglages
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?string $title = 'Modules';

    protected static ?string $slug = 'configuration/modules';

    protected static ?int $navigationSort = 4;

    protected function sections(): array
    {
        $realisations = ListeModules::LISTE['realisations'];
        $diagnostic = ListeModules::LISTE['diagnostic'];
        $boutique = ListeModules::LISTE['boutique'];

        return [
            Section::make($realisations['label'])->description($realisations['description'])->schema([
                Toggle::make('realisations_actives')->label('Module activé'),
            ]),
            Section::make($boutique['label'])->description($boutique['description'])->columns(2)->schema([
                Toggle::make('boutique_active')->label('Module activé')->live()->columnSpanFull()
                    ->helperText('Désactivé : /boutique et les fiches répondent 404, le bloc « Produits » n\'est plus proposé ni affiché. Fiches et catégories sont gardées.'),
                Group::make()->columns(2)->columnSpanFull()->visible(fn (Get $get) => (bool) $get('boutique_active'))->schema([
                    TextInput::make('boutique_url')->label('Adresse d\'APPOLO Gestion')->url()->maxLength(255)->placeholder('https://gestion.portail.pro')
                        ->helperText('Sans chemin. La gestion donne les articles en vente, les prix, le stock et les offres avec abonnement.'),
                    ...self::champSecret('boutique_jeton', 'Jeton de l\'application',
                        'Dans la gestion : Applications SaaS › l\'application du site, case « Boutique en ligne » cochée. Le jeton s\'y affiche une seule fois.'),
                    ...self::champSecret('boutique_webhook_secret', 'Secret des webhooks',
                        'Dans la gestion, même application : adresse du webhook à saisir '.url('/_cms/boutique/webhook').', puis le secret affiché ici. Les comptes pros s\'ouvrent à la validation.'),
                    TextInput::make('boutique_lien_commande')->label('Lien « Une question ? »')->maxLength(255)
                        ->helperText('Sous le bouton d\'achat de chaque fiche : la page de contact, par exemple. Vide : pas de lien.'),
                    TextInput::make('boutique_cgv')->label('Page des conditions générales de vente')->maxLength(255)
                        ->helperText('Acceptation exigée avant chaque paiement (rétractation de 14 jours pour les particuliers, engagement des abonnements).'),
                    TextInput::make('boutique_mention_pro')->label('Mention des produits réservés aux pros')->maxLength(200),
                    Actions::make([Action::make('testerBoutique')->label('Tester la liaison avec la gestion')->icon(Heroicon::OutlinedBolt)->color('gray')
                        ->action(fn () => $this->testerBoutique())])->columnSpanFull(),
                ]),
            ]),
            Section::make($diagnostic['label'])->description($diagnostic['description'])->columns(2)->schema([
                Toggle::make('diagnostic_actif')->label('Module activé')->live()->columnSpanFull()
                    ->helperText('Désactivé : le bloc n\'est plus proposé ni affiché, le formulaire ne répond plus. Les résultats déjà envoyés restent lisibles.'),
                Group::make()->columns(2)->columnSpanFull()->visible(fn (Get $get) => (bool) $get('diagnostic_actif'))->schema([
                    ...self::champSecret('pagespeed_key', 'Clé PageSpeed Insights (Google)',
                        'Console Google Cloud › API « PageSpeed Insights » › Identifiants › Clé API. Sans clé, le quota partagé de Google est vite épuisé et la vitesse n\'est pas mesurée.'),
                    TextInput::make('diagnostic_rappel')->label('Délai de rappel annoncé')->required()->maxLength(60)
                        ->helperText('Repris dans la page de résultat et l\'e-mail : « Nous vous rappelons … ».'),
                    TextInput::make('diagnostic_par_email')->label('Diagnostics par e-mail et par jour')->required()->numeric()->minValue(1)->maxValue(50),
                    Actions::make([Action::make('testerPageSpeed')->label('Tester la clé PageSpeed')->icon(Heroicon::OutlinedBolt)->color('gray')
                        ->action(fn () => $this->testerPageSpeed())])->columnSpanFull(),
                ]),
            ]),
        ];
    }

    /** Appelle le catalogue de la gestion avec l'adresse et le jeton saisis (ou enregistrés). */
    public function testerBoutique(): void
    {
        $url = trim((string) ($this->data['boutique_url'] ?? '')) ?: null;
        $jeton = trim((string) ($this->data['secrets']['boutique_jeton'] ?? '')) ?: null;
        $resultat = CatalogueGestion::tester($url, $jeton);
        CatalogueGestion::oublier();
        $notification = Notification::make()->title($resultat['ok'] ? 'Liaison établie' : 'Liaison impossible')->body($resultat['message'].($resultat['ok'] ? ' Pensez à enregistrer.' : ''));
        ($resultat['ok'] ? $notification->success() : $notification->danger()->persistent())->send();
    }

    /** Mesure la page d'accueil du site avec la clé saisie (ou enregistrée) : dit si Google l'accepte. */
    public function testerPageSpeed(): void
    {
        $cle = trim((string) ($this->data['secrets']['pagespeed_key'] ?? '')) ?: Integrations::pageSpeedKey();
        if (! $cle) {
            Notification::make()->warning()->title('Aucune clé à tester')->body('Saisissez la clé, puis testez.')->send();

            return;
        }
        try {
            $reponse = Http::withOptions(PageSpeed::OPTIONS)->timeout(90)->get(PageSpeed::API, ['url' => (string) config('app.url'), 'strategy' => 'mobile', 'category' => 'performance', 'key' => $cle]);
        } catch (\Throwable $e) {
            Notification::make()->danger()->title('Google injoignable')->body($e->getMessage())->send();

            return;
        }
        if ($reponse->successful()) {
            $score = (int) round(((float) $reponse->json('lighthouseResult.categories.performance.score')) * 100);
            Notification::make()->success()->title('Clé acceptée')->body("Vitesse mobile de la page d'accueil : $score/100. Pensez à enregistrer.")->send();
        } else {
            // La raison précise est dans error.details[].reason (google.rpc.ErrorInfo) : on la traduit en réglage à corriger.
            $info = collect((array) $reponse->json('error.details'))->firstWhere('reason');
            $raison = (string) ($info['reason'] ?? '');
            $conseil = [
                'API_KEY_HTTP_REFERRER_BLOCKED' => 'La clé est limitée à des sites Web : un appel du serveur n\'en vient pas. Restriction d\'application : « Adresses IP » (adresse du serveur) ou « Aucun ».',
                'API_KEY_IP_ADDRESS_BLOCKED' => 'L\'adresse IP du serveur n\'est pas dans la liste autorisée de la clé (voir le message de Google ci-dessous pour l\'adresse vue).',
                'API_KEY_SERVICE_BLOCKED' => 'La restriction d\'API de la clé n\'inclut pas « PageSpeed Insights API ».',
                'SERVICE_DISABLED' => 'L\'API PageSpeed Insights n\'est pas activée dans le projet Google Cloud qui porte cette clé.',
                'API_KEY_INVALID' => 'Clé inconnue de Google : vérifiez la copie.',
                'ACCESS_DENIED' => 'Refus au niveau du projet ou de la clé (clé liée à un compte de service, règle de l\'organisation Google Cloud…). Essai conseillé : une clé neuve, sans restriction ni compte de service, dans le même projet. Le serveur appelle Google en IPv4.',
            ][$raison] ?? null;
            $corps = trim(($conseil ? $conseil."\n\n" : '').'Google : '.($reponse->json('error.message') ?? 'réponse inattendue')
                .($raison ? " ($raison".(($info['metadata']['consumer'] ?? null) ? ', '.$info['metadata']['consumer'] : '').')' : ''));
            Notification::make()->danger()->title('Clé refusée ('.$reponse->status().')')->body($corps)->persistent()->send();
        }
    }
}
