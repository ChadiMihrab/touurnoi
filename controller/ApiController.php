<?php
/**
 * API simulée : les mêmes données, en JSON.
 * C'est le principe de la route « students » du cours : le futur back-end PHP
 * exposera ces adresses, et la page d'un tournoi s'en sert déjà pour se mettre à jour en direct.
 */
class ApiController extends Controller
{
    /** GET /api/tournois : tournois publics. */
    public function tournois(): void
    {
        $inscriptions = new InscriptionRepository();
        $liste = [];
        foreach ((new TournoiRepository())->publics() as $tournoi) {
            $liste[] = $this->resume($tournoi, $inscriptions->nombreInscrits($tournoi->id));
        }
        $this->json(['tournois' => $liste]);
    }

    /** GET /api/tournois/{id} : un tournoi et ses matchs. */
    public function tournoi(int $id): void
    {
        $tournoi = (new TournoiRepository())->trouver($id);
        if ($tournoi === null || $tournoi->estBrouillon() || $tournoi->masque) {
            $this->json(['erreur' => 'Tournoi introuvable'], 404);
            return;
        }
        $rencontres = new RencontreRepository();
        $pseudos = (new UtilisateurRepository())->pseudos();
        $matchs = [];
        foreach ($rencontres->parTournoi($id) as $match) {
            $matchs[] = [
                'id' => $match->id,
                'phase' => $match->phase,
                'tour' => $match->tour,
                'joueur1' => $match->joueur1Id ? $pseudos[$match->joueur1Id] : null,
                'joueur2' => $match->joueur2Id ? $pseudos[$match->joueur2Id] : null,
                'score1' => $match->score1,
                'score2' => $match->score2,
                'statut' => $match->statut->value,
                'vainqueur' => $match->vainqueurId ? $pseudos[$match->vainqueurId] : null,
            ];
        }
        $this->json($this->resume($tournoi, (new InscriptionRepository())->nombreInscrits($id)) + [
            'derniereMaj' => $rencontres->derniereMaj($id),
            'matchs' => $matchs,
        ]);
    }

    private function resume(Tournoi $tournoi, int $inscrits): array
    {
        return [
            'id' => $tournoi->id,
            'nom' => $tournoi->nom,
            'jeu' => $tournoi->libelleJeu(),
            'date' => $tournoi->dateDebut,
            'lieu' => $tournoi->lieu,
            'ville' => $tournoi->ville,
            'format' => $tournoi->format->value,
            'statut' => $tournoi->statut->value,
            'inscrits' => $inscrits,
            'places' => $tournoi->nbPlaces,
            'url' => url('/tournoi/' . $tournoi->id),
        ];
    }
}
