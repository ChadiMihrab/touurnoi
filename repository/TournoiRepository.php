<?php
/**
 * Accès aux tournois.
 */
class TournoiRepository
{
    private const TABLE = 'tournois';

    /** Construit l'objet Tournoi et lui associe son jeu. */
    private function hydrater(array $ligne): Tournoi
    {
        $tournoi = new Tournoi($ligne);
        $jeu = JsonStore::trouver('jeux', $tournoi->jeuId);
        $tournoi->jeu = $jeu ? new Jeu($jeu) : null;
        return $tournoi;
    }

    /** @return Tournoi[] */
    private function liste(array $lignes): array
    {
        return array_map(fn ($l) => $this->hydrater($l), $lignes);
    }

    public function trouver(int $id): ?Tournoi
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? $this->hydrater($ligne) : null;
    }

    /** Tous les tournois, y compris brouillons et tournois masqués (administration). */
    public function tous(): array
    {
        return $this->liste(JsonStore::tout(self::TABLE));
    }

    /** Tournois visibles par tout le monde : publiés et non masqués. */
    public function publics(): array
    {
        return $this->liste(JsonStore::filtrer(
            self::TABLE,
            fn ($l) => $l['statut'] !== StatutTournoi::BROUILLON->value && !($l['masque'] ?? false)
        ));
    }

    /** Prochains tournois (inscriptions ouvertes ou en cours), du plus proche au plus lointain. */
    public function aVenir(int $limite = 3): array
    {
        $tournois = array_filter($this->publics(), fn (Tournoi $t) => $t->estOuvert() || $t->estEnCours());
        usort($tournois, fn ($a, $b) => strcmp($a->dateDebut, $b->dateDebut));
        return array_slice($tournois, 0, $limite);
    }

    /**
     * Recherche publique (EF01) : par jeu ou nom, par ville, par état.
     * Les tournois à venir sont triés du plus proche au plus lointain, puis les tournois terminés.
     */
    public function rechercher(string $jeu, string $ville, string $etat, string $date = ''): array
    {
        $jeu = normaliser($jeu);
        $ville = normaliser($ville);
        $resultats = array_filter($this->publics(), function (Tournoi $t) use ($jeu, $ville, $etat, $date): bool {
            if ($date !== '' && substr($t->dateDebut, 0, 10) < $date) {
                return false; // « à partir du » : on garde ce jour-là et les suivants
            }
            $texte = normaliser($t->nom . ' ' . $t->libelleJeu());
            if ($jeu !== '' && !str_contains($texte, $jeu)) {
                return false;
            }
            if ($ville !== '' && !str_contains(normaliser($t->ville . ' ' . $t->lieu), $ville)) {
                return false;
            }
            return match ($etat) {
                'ouverts' => $t->estOuvert(),
                'en-cours' => $t->estEnCours(),
                'termines' => $t->estTermine(),
                default => true,
            };
        });
        usort($resultats, function (Tournoi $a, Tournoi $b): int {
            if ($a->estTermine() !== $b->estTermine()) {
                return $a->estTermine() ? 1 : -1;
            }
            return $a->estTermine() ? strcmp($b->dateDebut, $a->dateDebut) : strcmp($a->dateDebut, $b->dateDebut);
        });
        return array_values($resultats);
    }

    /** Tournois créés par un organisateur, du plus récent au plus ancien. */
    public function parOrganisateur(int $organisateurId): array
    {
        $tournois = $this->liste(JsonStore::filtrer(self::TABLE, fn ($l) => $l['organisateurId'] === $organisateurId));
        usort($tournois, fn ($a, $b) => strcmp($b->dateDebut, $a->dateDebut));
        return $tournois;
    }

    public function creer(array $champs): int
    {
        return JsonStore::inserer(self::TABLE, $champs + ['checkinOuvert' => false, 'masque' => false]);
    }

    public function modifier(int $id, array $champs): void
    {
        JsonStore::modifier(self::TABLE, $id, $champs);
    }

    public function supprimer(int $id): void
    {
        JsonStore::supprimer(self::TABLE, $id);
    }
}
