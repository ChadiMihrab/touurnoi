<?php
/**
 * Accès aux signalements de tournois (EF16).
 */
class SignalementRepository
{
    private const TABLE = 'signalements';

    public function trouver(int $id): ?Signalement
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? new Signalement($ligne) : null;
    }

    /** Les signalements en attente d'abord, puis les plus récents. */
    public function tous(): array
    {
        $lignes = JsonStore::tout(self::TABLE);
        usort($lignes, fn ($a, $b) => [$a['statut'] !== 'EN_ATTENTE', $b['date']] <=> [$b['statut'] !== 'EN_ATTENTE', $a['date']]);
        return array_map(fn ($l) => new Signalement($l), $lignes);
    }

    public function enAttente(): array
    {
        return array_values(array_filter($this->tous(), fn (Signalement $s) => $s->estEnAttente()));
    }

    public function creer(int $tournoiId, int $auteurId, string $motif): int
    {
        return JsonStore::inserer(self::TABLE, [
            'tournoiId' => $tournoiId,
            'auteurId' => $auteurId,
            'motif' => $motif,
            'date' => horodatage(),
            'statut' => 'EN_ATTENTE',
            'decision' => null,
        ]);
    }

    public function traiter(int $id, string $decision): void
    {
        JsonStore::modifier(self::TABLE, $id, ['statut' => 'TRAITE', 'decision' => $decision]);
    }
}
