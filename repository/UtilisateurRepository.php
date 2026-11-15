<?php
/**
 * Accès aux utilisateurs (joueurs, organisateurs, administrateurs).
 */
class UtilisateurRepository
{
    private const TABLE = 'utilisateurs';

    public function trouver(int $id): ?Utilisateur
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? Utilisateur::depuisTableau($ligne) : null;
    }

    public function trouverParEmail(string $email): ?Utilisateur
    {
        foreach (JsonStore::tout(self::TABLE) as $ligne) {
            if (!($ligne['supprime'] ?? false) && strcasecmp($ligne['email'], trim($email)) === 0) {
                return Utilisateur::depuisTableau($ligne);
            }
        }
        return null;
    }

    public function emailPris(string $email, ?int $sauf = null): bool
    {
        $trouve = $this->trouverParEmail($email);
        return $trouve !== null && $trouve->id !== $sauf;
    }

    public function pseudoPris(string $pseudo, ?int $sauf = null): bool
    {
        foreach (JsonStore::tout(self::TABLE) as $ligne) {
            if ($ligne['id'] !== $sauf && normaliser($ligne['pseudo']) === normaliser($pseudo)) {
                return true;
            }
        }
        return false;
    }

    /** Tous les comptes (sauf supprimés), avec une recherche facultative sur le pseudo ou l'e-mail. */
    public function tous(string $recherche = ''): array
    {
        $recherche = normaliser($recherche);
        $lignes = JsonStore::filtrer(self::TABLE, function (array $l) use ($recherche): bool {
            if ($l['supprime'] ?? false) {
                return false;
            }
            return $recherche === ''
                || str_contains(normaliser($l['pseudo']), $recherche)
                || str_contains(normaliser($l['email']), $recherche);
        });
        usort($lignes, fn ($a, $b) => strcasecmp($a['pseudo'], $b['pseudo']));
        return array_map([Utilisateur::class, 'depuisTableau'], $lignes);
    }

    /** Correspondance id → pseudo, pour afficher le nom des joueurs. */
    public function pseudos(): array
    {
        $pseudos = [];
        foreach (JsonStore::tout(self::TABLE) as $ligne) {
            $pseudos[$ligne['id']] = $ligne['pseudo'];
        }
        return $pseudos;
    }

    /** Identifiants des administrateurs (pour les prévenir d'un signalement). */
    public function administrateurs(): array
    {
        return array_column(JsonStore::filtrer(self::TABLE, fn ($l) => $l['role'] === 'admin' && !($l['banni'] ?? false)), 'id');
    }

    public function nombre(): int
    {
        return count(JsonStore::filtrer(self::TABLE, fn ($l) => !($l['supprime'] ?? false)));
    }

    /** register() du cours : crée le compte avec un mot de passe haché (password_hash, jamais en clair). */
    public function creer(RegisterDTO $dto): Utilisateur
    {
        $ligne = [
            'role' => $dto->role,
            'prenom' => $dto->prenom,
            'pseudo' => $dto->pseudo,
            'email' => $dto->email,
            'motDePasse' => password_hash($dto->motDePasse, PASSWORD_DEFAULT),
            'dateInscription' => horodatage(),
            'banni' => false,
        ];
        if ($dto->role === 'organisateur') {
            $ligne['association'] = $dto->association;
        } else {
            $ligne += ['classement' => 0, 'nbVictoires' => 0, 'nbDefaites' => 0];
        }
        $id = JsonStore::inserer(self::TABLE, $ligne);
        return $this->trouver($id);
    }

    public function modifier(int $id, array $champs): void
    {
        JsonStore::modifier(self::TABLE, $id, $champs);
    }

    public function changerMotDePasse(int $id, string $motDePasse): void
    {
        $this->modifier($id, ['motDePasse' => password_hash($motDePasse, PASSWORD_DEFAULT)]);
    }

    /** Met à jour les victoires et défaites d'un joueur (le delta permet d'annuler un ancien résultat). */
    public function ajusterBilan(?int $joueurId, int $victoires, int $defaites): void
    {
        $ligne = $joueurId !== null ? JsonStore::trouver(self::TABLE, $joueurId) : null;
        if ($ligne === null || $ligne['role'] !== 'joueur') {
            return;
        }
        $this->modifier($joueurId, [
            'nbVictoires' => max(0, ($ligne['nbVictoires'] ?? 0) + $victoires),
            'nbDefaites' => max(0, ($ligne['nbDefaites'] ?? 0) + $defaites),
        ]);
    }

    /**
     * Suppression du compte (RGPD) : les données personnelles sont effacées,
     * le pseudo est remplacé pour que les anciens tableaux restent lisibles.
     */
    public function anonymiser(int $id): void
    {
        $this->modifier($id, [
            'prenom' => '',
            'pseudo' => 'Compte supprimé',
            'email' => 'supprime-' . $id . '@invalid',
            'motDePasse' => '',
            'supprime' => true,
        ]);
    }
}
