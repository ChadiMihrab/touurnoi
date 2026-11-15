<?php
/**
 * Accès aux notifications (EF09).
 */
class NotificationRepository
{
    private const TABLE = 'notifications';

    public function trouver(int $id): ?Notification
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? new Notification($ligne) : null;
    }

    /** Notifications d'un utilisateur, les plus récentes d'abord. */
    public function pour(int $utilisateurId): array
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['utilisateurId'] === $utilisateurId);
        usort($lignes, fn ($a, $b) => strcmp($b['dateEnvoi'], $a['dateEnvoi']) ?: $b['id'] <=> $a['id']);
        return array_map(fn ($l) => new Notification($l), $lignes);
    }

    public function nombreNonLues(int $utilisateurId): int
    {
        return count(JsonStore::filtrer(self::TABLE, fn ($l) => $l['utilisateurId'] === $utilisateurId && !$l['lue']));
    }

    /** envoyer() du diagramme. */
    public function envoyer(?int $utilisateurId, string $message, ?string $lien = null): void
    {
        if ($utilisateurId === null) {
            return;
        }
        JsonStore::inserer(self::TABLE, [
            'utilisateurId' => $utilisateurId,
            'message' => $message,
            'dateEnvoi' => horodatage(),
            'lue' => false,
            'lien' => $lien,
        ]);
    }

    /** marquerLue() du diagramme. */
    public function marquerLue(int $id): void
    {
        JsonStore::modifier(self::TABLE, $id, ['lue' => true]);
    }

    public function toutLire(int $utilisateurId): void
    {
        foreach ($this->pour($utilisateurId) as $notification) {
            if (!$notification->lue) {
                $this->marquerLue($notification->id);
            }
        }
    }
}
