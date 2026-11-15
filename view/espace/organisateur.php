<?php
/**
 * Tableau de bord d'un organisateur (même structure que la maquette 3).
 * Variables : $nbNonLues, $enCours, $matchsAJouer, $litigesOuverts, $nbTournois, $nbJoueurs, $lignes.
 */
$titrePage = 'Salut ' . $utilisateur->prenomOuPseudo();
$actionsHaut = '<a href="' . e(url('/organiser')) . '" class="btn btn-primaire btn--s">Créer un tournoi</a>';
$pseudos = (new UtilisateurRepository())->pseudos();
$rencontres = new RencontreRepository();

/** Pastille d'un tournoi dans la liste : [texte, style]. */
$pastille = function (Tournoi $tournoi, int $inscrits): array {
    return match (true) {
        $tournoi->estBrouillon() => ['Brouillon', 'gris'],
        $tournoi->masque => ['Masqué', 'gris'],
        $tournoi->estEnCours() => ['En cours', 'direct'],
        $tournoi->estTermine() => ['Terminé', 'gris'],
        $tournoi->checkinOuvert => ['Check-in ouvert', 'accent'],
        default => [$inscrits . '/' . $tournoi->nbPlaces . ' inscrits', 'accent'],
    };
};
?>
<div class="espace">
<?php $railActif = '/tableau-de-bord'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<?php if ($enCours !== null): ?>
<section class="carte-match" aria-label="Tournoi en cours">
<div class="carte-match__texte">
<span class="carte-match__surtitre">En direct · <?= pluriel($matchsAJouer, 'match') ?> à jouer</span>
<p class="carte-match__titre"><?= e($enCours->nom) ?></p>
<p class="carte-match__sous-titre"><?= e($enCours->libelleJeu()) ?> · <?= e($enCours->lieu) ?></p>
</div>
<a href="<?= e(url('/organiser/tournoi/' . $enCours->id)) ?>" class="btn btn-clair">Gérer les matchs</a>
</section>
<?php endif; ?>

<?php foreach ($litigesOuverts as ['litige' => $litige, 'tournoi' => $tournoi]): ?>
<?php $m = $rencontres->trouver($litige->rencontreId); ?>
<section class="bandeau" aria-label="Litige à trancher">
<p><strong>Litige · <?= e($tournoi->nom) ?></strong> <span class="bandeau__detail">· <?= e($pseudos[$m?->joueur1Id] ?? '?') ?> vs <?= e($pseudos[$m?->joueur2Id] ?? '?') ?></span></p>
<a href="<?= e(url('/organiser/tournoi/' . $tournoi->id . '?onglet=litiges')) ?>" class="btn btn-contour-accent">Trancher</a>
</section>
<?php endforeach; ?>

<section class="chiffres" aria-label="Mes chiffres">
<div class="chiffre">
<p class="chiffre__valeur"><?= $nbTournois ?></p>
<p class="chiffre__libelle"><?= $nbTournois > 1 ? 'Tournois' : 'Tournoi' ?></p>
</div>
<div class="chiffre">
<p class="chiffre__valeur chiffre__valeur--accent"><?= $nbJoueurs ?></p>
<p class="chiffre__libelle">Joueurs inscrits</p>
</div>
<div class="chiffre">
<p class="chiffre__valeur"><?= count($litigesOuverts) ?></p>
<p class="chiffre__libelle"><?= count($litigesOuverts) > 1 ? 'Litiges ouverts' : 'Litige ouvert' ?></p>
</div>
</section>

<section class="liste-section" aria-labelledby="titre-mes-tournois">
<h2 id="titre-mes-tournois">Mes tournois</h2>
<?php if ($lignes === []): ?>
<p class="vide"><strong>Vous n’avez pas encore de tournoi.</strong><a href="<?= e(url('/organiser')) ?>">Créer mon premier tournoi</a></p>
<?php else: ?>
<ul class="liste-lignes">
<?php foreach ($lignes as ['tournoi' => $tournoi, 'inscrits' => $inscrits]): [$texte, $style] = $pastille($tournoi, $inscrits); ?>
<li><a href="<?= e(url('/organiser/tournoi/' . $tournoi->id)) ?>" class="ligne"><span><strong><?= e($tournoi->nom) ?></strong> <span class="ligne__detail">· <?= e(date_relative($tournoi->dateDebut)) ?></span></span><span class="pastille pastille--<?= e($style) ?>"><?= e($texte) ?></span></a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>
</main>
</div>
