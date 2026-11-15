<?php
/**
 * Accès aux litiges (scores contestés, problèmes signalés pendant un match).
 */
class LitigeRepository
{
    private const TABLE = 'litiges';

    public function trouver(int $id): ?Litige
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? new Litige($ligne) : null;
    }

    /** Litige ouvert sur un match, s'il y en a un. */
    public function ouvertPour(int $rencontreId): ?Litige
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['rencontreId'] === $rencontreId && $l['statut'] === 'OUVERT');
        return $lignes ? new Litige($lignes[0]) : null;
    }

    /** Litiges des matchs d'un tournoi : les ouverts d'abord, puis les plus récents. */
    public function parTournoi(int $tournoiId): array
    {
        $idsMatchs = array_column(JsonStore::filtrer('rencontres', fn ($r) => $r['tournoiId'] === $tournoiId), 'id');
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => in_array($l['rencontreId'], $idsMatchs, true));
        usort($lignes, fn ($a, $b) => [$a['statut'] !== 'OUVERT', $b['dateOuverture']] <=> [$b['statut'] !== 'OUVERT', $a['dateOuverture']]);
        return array_map(fn ($l) => new Litige($l), $lignes);
    }

    public function nombreOuverts(int $tournoiId): int
    {
        return count(array_filter($this->parTournoi($tournoiId), fn (Litige $l) => $l->estOuvert()));
    }

    public function creer(int $rencontreId, int $auteurId, string $motif): int
    {
        return JsonStore::inserer(self::TABLE, [
            'rencontreId' => $rencontreId,
            'motif' => $motif,
            'dateOuverture' => horodatage(),
            'decision' => null,
            'statut' => 'OUVERT',
            'ouvertPar' => $auteurId,
        ]);
    }

    /** resoudre() du diagramme. */
    public function resoudre(int $id, string $decision): void
    {
        JsonStore::modifier(self::TABLE, $id, ['statut' => 'RESOLU', 'decision' => $decision]);
    }
}
