<?php
/**
 * Stockage simulé : il remplace la base de données pour ce rendu front-end.
 *
 * Au premier passage, chaque fichier du dossier data/ est copié dans la session.
 * Toutes les lectures et écritures se font ensuite sur cette copie : chaque
 * visiteur a donc sa propre démonstration, et les fichiers JSON ne sont jamais modifiés.
 *
 * Pour brancher une vraie base MySQL plus tard, il suffira de réécrire les
 * dépôts (*Repository) avec PDO et des requêtes préparées : les contrôleurs
 * et les vues ne changeront pas.
 */
final class JsonStore
{
    private const TABLES = [
        'utilisateurs', 'jeux', 'tournois', 'inscriptions',
        'rencontres', 'litiges', 'notifications', 'signalements',
    ];

    /** Charge les données si ce n'est pas déjà fait (ou si les fichiers ont changé). */
    public static function demarrer(): void
    {
        if (!isset($_SESSION['donnees']) || ($_SESSION['donnees_version'] ?? '') !== self::version()) {
            self::charger();
        }
    }

    /** (Re)copie les fichiers JSON dans la session : remet la démonstration à zéro. */
    public static function charger(): void
    {
        $donnees = [];
        foreach (self::TABLES as $table) {
            $json = file_get_contents(DOSSIER_DONNEES . '/' . $table . '.json');
            $donnees[$table] = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        }
        $_SESSION['donnees'] = $donnees;
        $_SESSION['donnees_version'] = self::version();
        $_SESSION['debut_demo'] = time();
    }

    /** Empreinte des fichiers : si un fichier est modifié, les données sont rechargées. */
    private static function version(): string
    {
        $dates = '';
        foreach (self::TABLES as $table) {
            $dates .= filemtime(DOSSIER_DONNEES . '/' . $table . '.json') . ';';
        }
        return md5($dates);
    }

    /** Toutes les lignes d'une table. */
    public static function tout(string $table): array
    {
        return $_SESSION['donnees'][$table];
    }

    /** Une ligne par son identifiant, ou null. */
    public static function trouver(string $table, int $id): ?array
    {
        foreach ($_SESSION['donnees'][$table] as $ligne) {
            if ($ligne['id'] === $id) {
                return $ligne;
            }
        }
        return null;
    }

    /** Les lignes qui respectent une condition. */
    public static function filtrer(string $table, callable $condition): array
    {
        return array_values(array_filter($_SESSION['donnees'][$table], $condition));
    }

    /** Ajoute une ligne et renvoie son nouvel identifiant (le plus grand + 1, comme AUTO_INCREMENT). */
    public static function inserer(string $table, array $ligne): int
    {
        $ids = array_column($_SESSION['donnees'][$table], 'id');
        $id = ($ids ? max($ids) : 0) + 1;
        $_SESSION['donnees'][$table][] = ['id' => $id] + $ligne;
        return $id;
    }

    /** Modifie certains champs d'une ligne. */
    public static function modifier(string $table, int $id, array $champs): void
    {
        foreach ($_SESSION['donnees'][$table] as $index => $ligne) {
            if ($ligne['id'] === $id) {
                $_SESSION['donnees'][$table][$index] = array_merge($ligne, $champs);
                return;
            }
        }
    }

    /** Supprime une ligne. */
    public static function supprimer(string $table, int $id): void
    {
        $_SESSION['donnees'][$table] = array_values(array_filter(
            $_SESSION['donnees'][$table],
            fn (array $ligne) => $ligne['id'] !== $id
        ));
    }
}
