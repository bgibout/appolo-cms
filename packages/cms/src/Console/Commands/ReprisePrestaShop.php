<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Boutique\GestionIndisponible;
use Appolo\Cms\Boutique\Reprise\PrestaShop;
use Appolo\Cms\Boutique\Reprise\RepriseBoutique;
use Appolo\Cms\Models\Produit;
use Illuminate\Console\Command;

/**
 * Reprise de l'ancienne boutique PrestaShop depuis une copie de sa base (jamais la base en service) : fiches produits
 * et comptes pros. --essai ne touche à rien et dit ce qui serait fait.
 */
class ReprisePrestaShop extends Command
{
    protected $signature = 'cms:reprise-prestashop
        {--source= : base PrestaShop, mysql://utilisateur:mot-de-passe@hôte:3306/base}
        {--prefixe=ps_ : préfixe des tables}
        {--images= : adresse de l\'ancien site, pour télécharger les photos (https://ethylia.pro)}
        {--fiches : reprendre les fiches produits}
        {--comptes : reprendre les comptes pros (envoyés à la gestion, à y valider)}
        {--correspondance= : fichier « n° PrestaShop;code de la gestion », une ligne par produit sans référence}
        {--publier : publier les fiches actives là-bas (sinon en brouillon)}
        {--essai : ne rien enregistrer, dire ce qui serait fait}';

    protected $description = 'Reprend les fiches produits et les comptes pros de l\'ancienne boutique PrestaShop';

    public function handle(): int
    {
        if (blank($this->option('source'))) {
            $this->error('Donnez la base PrestaShop : --source=mysql://utilisateur:mot-de-passe@hôte:3306/base');

            return self::FAILURE;
        }
        $essai = (bool) $this->option('essai');
        $fiches = $this->option('fiches') || ! $this->option('comptes');
        $comptes = $this->option('comptes') || ! $this->option('fiches');
        if (! Produit::active() && ! $essai) {
            $this->error('Activez d\'abord le module Boutique (Configuration › Modules).');

            return self::FAILURE;
        }
        if ($comptes && ! $essai && ! CatalogueGestion::configure()) {
            $this->error('Réglez d\'abord la liaison avec la gestion (Configuration › Modules › Boutique) : les comptes y sont envoyés.');

            return self::FAILURE;
        }

        $codes = [];
        if (filled($fichier = $this->option('correspondance'))) {
            if (! is_readable((string) $fichier)) {
                $this->error("Correspondance introuvable : $fichier");

                return self::FAILURE;
            }
            $codes = RepriseBoutique::lireCorrespondance((string) $fichier);
        }
        $reprise = new RepriseBoutique(PrestaShop::depuisAdresse((string) $this->option('source'), (string) $this->option('prefixe')),
            $essai, $this->option('images') ?: null, (bool) $this->option('publier'), $codes);
        $resultat = [];
        try {
            if ($fiches) {
                $resultat['Fiches'] = $reprise->fiches();
            }
            if ($comptes) {
                $resultat['Comptes'] = $reprise->comptes();
            }
        } catch (GestionIndisponible $e) {
            $this->afficher($reprise, $resultat);
            $this->error('Gestion injoignable, reprise arrêtée : '.$e->getMessage().' Relancez : ce qui est fait ne sera pas refait.');

            return self::FAILURE;
        }
        $this->afficher($reprise, $resultat);
        $this->info($essai ? 'Essai : rien n\'a été enregistré.' : 'Reprise faite.'.($comptes ? ' Comptes : à valider dans la gestion (Logistique › Comptes de la boutique).' : ''));

        return self::SUCCESS;
    }

    private function afficher(RepriseBoutique $reprise, array $resultat): void
    {
        $libelles = ['repris' => 'repris', 'reprise' => 'reprises', 'a_reprendre' => 'à reprendre', 'deja' => 'déjà là', 'ignore' => 'ignorés', 'ignoree' => 'ignorées', 'refuse' => 'refusés par la gestion'];
        $this->table(['Quoi', 'État', 'Détail'], array_map(fn ($l) => [$l['quoi'], $libelles[$l['etat']] ?? $l['etat'], $l['detail']], $reprise->lignes));
        foreach ($resultat as $quoi => $etats) {
            $this->line("<options=bold>$quoi</> : ".(implode(', ', array_map(fn ($e, $n) => "$n ".($libelles[$e] ?? $e), array_keys($etats), $etats)) ?: 'aucun'));
        }
    }
}
