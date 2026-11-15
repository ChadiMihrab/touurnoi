<?php
/**
 * Tableau de bord d'un joueur (maquette 3).
 * Variables : $nbNonLues, $match (null ou [rencontre, tournoi, tour]), $checkins, $prochains, $nbTournois.
 */
$titrePage = 'Salut ' . $utilisateur->prenomOuPseudo();
?>
<div class="espace">
<?php $railActif = '/tableau-de-bord'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<?php if ($match !== null): ?>
<?php
    $m = $match['rencontre'];
    $pseudos = (new UtilisateurRepository())->pseudos();
    // Texte et bouton de la carte verte selon l'état du match
    [$surtitre, $bouton] = match (true) {
        $m->statut === StatutMatch::SCORE_A_VALIDER && $m->saisiPar === $utilisateur->id => ['Score envoyé · en attente', 'Voir le match'],
        $m->statut === StatutMatch::SCORE_A_VALIDER => ['Score à confirmer', 'Confirmer le score'],
        $m->statut === StatutMatch::EN_LITIGE => ['Litige en cours', 'Voir le match'],
        $m->statut === StatutMatch::EN_COURS => ['C’est à vous' . ($m->poste ? ' · poste ' . $m->poste : ''), 'Saisir le score'],
        default => ['Prochain match' . ($m->poste ? ' · poste ' . $m->poste : '') . ($m->heurePrevue ? ' · vers ' . str_replace(':', 'h', $m->heurePrevue) : ''), 'Saisir le score'],
    };
?>
<section class="carte-match" aria-label="Match en cours">
<div class="carte-match__texte">
<span class="carte-match__surtitre"><?= e($surtitre) ?></span>
<p class="carte-match__titre"><?= e($pseudos[$m->joueur1Id] ?? '?') ?> vs <?= e($pseudos[$m->joueur2Id] ?? '?') ?></p>
<p class="carte-match__sous-titre"><?= e($match['tour']) ?> · <?= e($match['tournoi']->nom) ?></p>
</div>
<a href="<?= e(url('/match/' . $m->id)) ?>" class="btn btn-clair"><?= e($bouton) ?></a>
</section>
<?php endif; ?>

<?php foreach ($checkins as $tournoi): ?>
<section class="bandeau" aria-label="Check-in">
<p><strong><?= e($tournoi->nom) ?></strong> <span class="bandeau__detail">· check-in avant <?= e($tournoi->finCheckin()) ?></span></p>
<form method="post" action="<?= e(url('/tournoi/' . $tournoi->id . '/check-in')) ?>">
<?= csrf_champ() ?>
<input type="hidden" name="retour" value="/tableau-de-bord">
<button type="submit" class="btn btn-contour-accent">Check-in</button>
</form>
</section>
<?php endforeach; ?>

<section class="chiffres" aria-label="Mes statistiques">
<div class="chiffre">
<p class="chiffre__valeur"><?= $nbTournois ?></p>
<p class="chiffre__libelle"><?= $nbTournois > 1 ? 'Tournois' : 'Tournoi' ?></p>
</div>
<div class="chiffre">
<p class="chiffre__valeur chiffre__valeur--accent"><?= $utilisateur instanceof Joueur ? $utilisateur->nbVictoires : 0 ?></p>
<p class="chiffre__libelle">Victoires</p>
</div>
<div class="chiffre">
<p class="chiffre__valeur"><?= $utilisateur instanceof Joueur ? $utilisateur->nbDefaites : 0 ?></p>
<p class="chiffre__libelle">Défaites</p>
</div>
</section>

<section class="liste-section" aria-labelledby="titre-prochains">
<h2 id="titre-prochains">Prochains tournois</h2>
<?php if ($prochains === []): ?>
<p class="vide"><strong>Aucun tournoi prévu.</strong><a href="<?= e(url('/tournois')) ?>">Trouver un tournoi près de chez vous</a></p>
<?php else: ?>
<ul class="liste-lignes">
<?php foreach ($prochains as ['inscription' => $inscription, 'pastille' => [$texte, $style]]): ?>
<li><a href="<?= e(url('/tournoi/' . $inscription->tournoiId)) ?>" class="ligne"><span><strong><?= e($inscription->tournoi->nom) ?></strong> <span class="ligne__detail">· <?= e(date_relative($inscription->tournoi->dateDebut)) ?></span></span><span class="pastille pastille--<?= e($style) ?>"><?= e($texte) ?></span></a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>
</main>
</div>
