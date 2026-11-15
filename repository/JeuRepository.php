<?php
/**
 * Accès à la liste des jeux (gérée par les administrateurs).
 */
class JeuRepository
{
    private const TABLE = 'jeux';

    /** @return Jeu[] triés par nom */
    public function tous(): array
    {
        $lignes = JsonStore::tout(self::TABLE);
        usort($lignes, fn ($a, $b) => strcmp(normaliser($a['nom']), normaliser($b['nom']))); // « Échecs » avec les E
        return array_map(fn ($l) => new Jeu($l), $lignes);
    }

    public function trouver(int $id): ?Jeu
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? new Jeu($ligne) : null;
    }

    public function existe(string $nom): bool
    {
        foreach (JsonStore::tout(self::TABLE) as $ligne) {
            if (normaliser($ligne['nom']) === normaliser($nom)) {
                return true;
            }
        }
        return false;
    }

    public function creer(string $nom, string $plateforme): int
    {
        return JsonStore::inserer(self::TABLE, ['nom' => $nom, 'plateforme' => $plateforme]);
    }

    /** Nombre de tournois qui utilisent ce jeu (un jeu utilisé ne peut pas être supprimé). */
    public function nombreTournois(int $id): int
    {
        return count(JsonStore::filtrer('tournois', fn ($t) => $t['jeuId'] === $id));
    }

    public function supprimer(int $id): void
    {
        JsonStore::supprimer(self::TABLE, $id);
    }
}
