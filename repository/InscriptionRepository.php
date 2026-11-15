<?php
/**
 * Accès aux inscriptions des joueurs aux tournois.
 */
class InscriptionRepository
{
    private const TABLE = 'inscriptions';

    private function hydrater(array $ligne, bool $avecJoueur = false, bool $avecTournoi = false): Inscription
    {
        $inscription = new Inscription($ligne);
        if ($avecJoueur) {
            $inscription->joueur = (new UtilisateurRepository())->trouver($inscription->joueurId);
        }
        if ($avecTournoi) {
            $inscription->tournoi = (new TournoiRepository())->trouver($inscription->tournoiId);
        }
        return $inscription;
    }

    public function trouver(int $id): ?Inscription
    {
        $ligne = JsonStore::trouver(self::TABLE, $id);
        return $ligne ? $this->hydrater($ligne, true, true) : null;
    }

    /**
     * Inscriptions actives d'un tournoi : d'abord les inscrits (têtes de série dans l'ordre,
     * puis par date d'inscription), ensuite la liste d'attente.
     */
    public function parTournoi(int $tournoiId): array
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['tournoiId'] === $tournoiId
            && $l['statut'] !== StatutInscription::ANNULE->value);
        usort($lignes, function (array $a, array $b): int {
            if ($a['statut'] !== $b['statut']) {
                return $a['statut'] === StatutInscription::INSCRIT->value ? -1 : 1;
            }
            $teteA = $a['teteDeSerie'] ?? PHP_INT_MAX;
            $teteB = $b['teteDeSerie'] ?? PHP_INT_MAX;
            return $teteA <=> $teteB ?: strcmp($a['dateInscription'], $b['dateInscription']);
        });
        return array_map(fn ($l) => $this->hydrater($l, true), $lignes);
    }

    /** @return Inscription[] joueurs inscrits (hors liste d'attente) */
    public function inscrits(int $tournoiId): array
    {
        return array_values(array_filter($this->parTournoi($tournoiId), fn (Inscription $i) => $i->estInscrit()));
    }

    /** @return Inscription[] liste d'attente, dans l'ordre d'arrivée */
    public function enAttente(int $tournoiId): array
    {
        $attente = array_values(array_filter($this->parTournoi($tournoiId), fn (Inscription $i) => $i->estEnAttente()));
        usort($attente, fn ($a, $b) => strcmp($a->dateInscription, $b->dateInscription));
        return $attente;
    }

    public function nombreInscrits(int $tournoiId): int
    {
        return count(JsonStore::filtrer(self::TABLE, fn ($l) => $l['tournoiId'] === $tournoiId
            && $l['statut'] === StatutInscription::INSCRIT->value));
    }

    /** Position dans la liste d'attente (1 = le prochain à monter). */
    public function positionAttente(Inscription $inscription): int
    {
        foreach ($this->enAttente($inscription->tournoiId) as $index => $attente) {
            if ($attente->id === $inscription->id) {
                return $index + 1;
            }
        }
        return 0;
    }

    /** Inscription active d'un joueur à un tournoi, ou null. */
    public function active(int $tournoiId, int $joueurId): ?Inscription
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['tournoiId'] === $tournoiId
            && $l['joueurId'] === $joueurId && $l['statut'] !== StatutInscription::ANNULE->value);
        return $lignes ? $this->hydrater($lignes[0]) : null;
    }

    /** Inscriptions actives d'un joueur, avec leur tournoi, de la plus proche à la plus lointaine. */
    public function parJoueur(int $joueurId): array
    {
        $lignes = JsonStore::filtrer(self::TABLE, fn ($l) => $l['joueurId'] === $joueurId
            && $l['statut'] !== StatutInscription::ANNULE->value);
        $inscriptions = array_filter(
            array_map(fn ($l) => $this->hydrater($l, false, true), $lignes),
            fn (Inscription $i) => $i->tournoi !== null
        );
        usort($inscriptions, fn ($a, $b) => strcmp($a->tournoi->dateDebut, $b->tournoi->dateDebut));
        return array_values($inscriptions);
    }

    public function creer(int $tournoiId, int $joueurId, StatutInscription $statut): int
    {
        return JsonStore::inserer(self::TABLE, [
            'joueurId' => $joueurId,
            'tournoiId' => $tournoiId,
            'dateInscription' => horodatage(),
            'teteDeSerie' => null,
            'checkIn' => false,
            'statut' => $statut->value,
            'resultat' => null,
        ]);
    }

    public function modifier(int $id, array $champs): void
    {
        JsonStore::modifier(self::TABLE, $id, $champs);
    }

    /** Annule toutes les inscriptions à venir d'un joueur (suppression de compte). */
    public function annulerPourJoueur(int $joueurId): void
    {
        foreach ($this->parJoueur($joueurId) as $inscription) {
            if ($inscription->tournoi->estOuvert() || $inscription->tournoi->estBrouillon()) {
                $this->modifier($inscription->id, ['statut' => StatutInscription::ANNULE->value]);
            }
        }
    }
}
