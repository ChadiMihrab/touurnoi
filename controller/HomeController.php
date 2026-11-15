<?php
/**
 * Page d'accueil (maquette 1).
 */
class HomeController extends Controller
{
    public function index(): void
    {
        $inscriptions = new InscriptionRepository();
        $tournois = (new TournoiRepository())->aVenir(3);
        $inscrits = [];
        foreach ($tournois as $tournoi) {
            $inscrits[$tournoi->id] = $inscriptions->nombreInscrits($tournoi->id);
        }
        $this->afficher('accueil', [
            'titre' => null,
            'tournois' => $tournois,
            'inscrits' => $inscrits,
        ]);
    }
}
