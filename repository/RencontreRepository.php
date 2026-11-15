<?php
/**
 * Accès aux matchs (classe Rencontre).
 */
class RencontreRepository
{
    private const TABLE = 'rencontres';
    private const ORDRE_PHASES = ['poule' => 0, 'principal' => 1, 'perdants' => 2, 'finale' => 3];

    public function trouver(int $id): ?Rencontre
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? new Rencontre($ligne) : null;
    }

    /** Matchs d'un tournoi, dans l'ordre du tableau (phase, tour, position). */
    public function parTournoi(int $tournoiId): array
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['tournoiId'] === $tournoiId);
        usort($lignes, fn ($a, $b) => [self::ORDRE_PHASES[$a['phase']], $a['tour'], $a['position']]
            <=> [self::ORDRE_PHASES[$b['phase']], $b['tour'], $b['position']]);
        return array_map(fn ($l) => new Rencontre($l), $lignes);
    }

    /** Matchs d'un joueur (tous tournois confondus). */
    public function pourJoueur(int $joueurId): array
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['joueur1Id'] === $joueurId || $l['joueur2Id'] === $joueurId);
        return array_map(fn ($l) => new Rencontre($l), $lignes);
    }

    /** Scores saisis avant une certaine heure et toujours pas confirmés. */
    public function aValiderAvant(int $horodatage): array
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['statut'] === StatutMatch::SCORE_A_VALIDER->value
            && ($l['saisiLe'] ?? PHP_INT_MAX) < $horodatage);
        return array_map(fn ($l) => new Rencontre($l), $lignes);
    }

    /** Matchs qui attendent le vainqueur ou le perdant d'un match donné. */
    public function suivants(int $rencontreId): array
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => ($l['source1']['rencontreId'] ?? null) === $rencontreId
            || ($l['source2']['rencontreId'] ?? null) === $rencontreId);
        return array_map(fn ($l) => new Rencontre($l), $lignes);
    }

    public function creer(array $ligne): int
    {
        return JsonStore::inserer(self::TABLE, $ligne);
    }

    public function modifier(int $id, array $champs): void
    {
        JsonStore::modifier(self::TABLE, $id, $champs + ['majLe' => time()]);
    }

    /** Date de la dernière modification d'un tableau (pour l'actualisation en direct). */
    public function derniereMaj(int $tournoiId): int
    {
        $dates = array_column(JsonStore::filtrer(self::TABLE, fn ($l) => $l['tournoiId'] === $tournoiId), 'majLe');
        return $dates ? max($dates) : 0;
    }
}
