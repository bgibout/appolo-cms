<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Models\Produit;

/**
 * Panier du visiteur, gardé dans la session : codes d'articles et quantités, rien d'autre. Prix, port et totaux
 * viennent toujours de la gestion (CommandesGestion::devis). Un article avec abonnement (la borne) n'y entre pas :
 * il se souscrit à part.
 */
class Panier
{
    private const CLE = 'boutique.panier';

    public const QUANTITE_MAX = 999;

    /** @return array<string, int> code => quantité */
    public static function lignes(): array
    {
        return array_filter(array_map('intval', (array) session(self::CLE, [])), fn (int $q) => $q > 0);
    }

    public static function nombre(): int
    {
        return array_sum(self::lignes());
    }

    public static function ajouter(string $sku, int $quantite): void
    {
        $lignes = self::lignes();
        $lignes[$sku] = min(self::QUANTITE_MAX, ($lignes[$sku] ?? 0) + max(1, $quantite));
        session([self::CLE => $lignes]);
    }

    public static function changer(string $sku, int $quantite): void
    {
        $lignes = self::lignes();
        if ($quantite <= 0) {
            unset($lignes[$sku]);
        } elseif (isset($lignes[$sku])) {
            $lignes[$sku] = min(self::QUANTITE_MAX, $quantite);
        }
        session([self::CLE => $lignes]);
    }

    public static function vider(): void
    {
        session()->forget(self::CLE);
    }

    /** Retire ce qui n'est plus en vente (fiche dépubliée, article retiré de la gestion, offre avec abonnement). */
    public static function nettoyer(): void
    {
        session([self::CLE => array_intersect_key(self::lignes(), self::codesEnVente())]);
    }

    /** @return array<string, string> codes qui entrent dans un panier (fiches en vente et leurs formules, hors abonnement) => intitulé */
    public static function codesEnVente(): array
    {
        $articles = CatalogueGestion::articles();
        $codes = [];
        foreach (Produit::enVente() as $produit) {
            foreach ($produit->codes() as $sku => $titre) {
                if (isset($articles[$sku]) && empty($articles[$sku]['subscription'])) {
                    $codes[$sku] ??= $titre;
                }
            }
        }

        return $codes;
    }

    /** Le panier compte un article vendu aux entreprises seulement (SIRET actif exigé à la commande). */
    public static function entreprisesSeulement(): bool
    {
        $articles = CatalogueGestion::articles();

        return collect(array_keys(self::lignes()))->contains(fn (string $sku) => ! empty($articles[$sku]['business_only']));
    }

    /** @return list<array{sku: string, quantity: int}> lignes au format de l'API de la gestion */
    public static function pourGestion(): array
    {
        return array_map(fn (string $sku, int $q) => ['sku' => $sku, 'quantity' => $q], array_keys(self::lignes()), self::lignes());
    }
}
