<?php
/**
 * « Mes tournois » : participations du joueur et tournois qu'il organise.
 * Variables : $nbNonLues, $participations (Inscription avec ->tournoi), $organises, $nbInscrits.
 */
$titrePage = 'Mes tournois';
$actionsHaut = '<a href="' . e(url('/organiser')) . '" class="btn btn-primaire btn--s">Créer un tournoi</a>';

/** Pastille d'une participation : [texte, style]. */
$etatParticipation = function (Inscription $inscription): array {
    $tournoi = $inscription->tournoi;
    return match (true) {
        $tournoi->estTermine() => [$inscription->resultat ?? 'Terminé', $inscription->resultat === 'Vainqueur' ? 'accent' : 'gris'],
        $tournoi->estEnCours() => ['En cours', 'direct'],
        $inscription->estEnAttente() => ['Attente n°' . $inscription->positionAttente, 'gris'],
        $tournoi->checkinOuvert && !$inscription->checkIn => ['Check-in', 'accent'],
        $inscription->checkIn => ['Présent', 'accent'],
        default => ['Inscrit', 'gris'],
    };
};
$etatOrganise = fn (Tournoi $t, int $n): array => match (true) {
    $t->estBrouillon() => ['Brouillon', 'gris'],
    $t->masque => ['Masqué', 'gris'],
    $t->estEnCours() => ['En cours', 'direct'],
    $t->estTermine() => ['Terminé', 'gris'],
    default => [$n . '/' . $t->nbPlaces . ' inscrits', 'accent'],
};
$aVenir = array_filter($participations, fn (Inscription $i) => !$i->tournoi->estTermine());
$passes = array_filter($participations, fn (Inscription $i) => $i->tournoi->estTermine());
usort($aVenir, fn ($a, $b) => strcmp($a->tournoi->dateDebut, $b->tournoi->dateDebut)); // le plus proche d'abord
usort($passes, fn ($a, $b) => strcmp($b->tournoi->dateDebut, $a->tournoi->dateDebut)); // le plus récent d'abord
?>
<div class="espace">
<?php $railActif = '/mes-tournois'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<?php if ($utilisateur->estJoueur()): ?>
<section class="liste-section" aria-labelledby="titre-a-venir">
<h2 id="titre-a-venir">À venir et en cours</h2>
<?php if ($aVenir === []): ?>
<p class="vide"><strong>Aucune inscription en cours.</strong><a href="<?= e(url('/tournois')) ?>">Trouver un tournoi</a></p>
<?php else: ?>
<ul class="liste-lignes">
<?php foreach ($aVenir as $inscription): [$texte, $style] = $etatParticipation($inscription); ?>
<li><a href="<?= e(url('/tournoi/' . $inscription->tournoiId)) ?>" class="ligne"><span><strong><?= e($inscription->tournoi->nom) ?></strong> <span class="ligne__detail">· <?= e(date_relative($inscription->tournoi->dateDebut)) ?> · <?= e($inscription->tournoi->libelleJeu()) ?></span></span><span class="pastille pastille--<?= $style ?>"><?= e($texte) ?></span></a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>

<section class="liste-section" aria-labelledby="titre-passes">
<h2 id="titre-passes">Historique</h2>
<?php if ($passes === []): ?>
<p class="vide">Vos résultats apparaîtront ici après votre premier tournoi.</p>
<?php else: ?>
<ul class="liste-lignes">
<?php foreach ($passes as $inscription): [$texte, $style] = $etatParticipation($inscription); ?>
<li><a href="<?= e(url('/tournoi/' . $inscription->tournoiId . '?onglet=resultats')) ?>" class="ligne"><span><strong><?= e($inscription->tournoi->nom) ?></strong> <span class="ligne__detail">· <?= e(date_courte($inscription->tournoi->dateDebut, false)) ?> · <?= e($inscription->tournoi->libelleJeu()) ?></span></span><span class="pastille pastille--<?= $style ?>"><?= e($texte) ?></span></a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>
<?php endif; ?>

<section class="liste-section" aria-labelledby="titre-organises">
<h2 id="titre-organises">Tournois que j’organise</h2>
<?php if ($organises === []): ?>
<p class="vide"><strong>Aucun pour l’instant.</strong>Un tournoi se crée en 5 minutes : <a href="<?= e(url('/organiser')) ?>">lancez-vous</a>.</p>
<?php else: ?>
<ul class="liste-lignes">
<?php foreach ($organises as $tournoi): [$texte, $style] = $etatOrganise($tournoi, $nbInscrits[$tournoi->id] ?? 0); ?>
<li><a href="<?= e(url('/organiser/tournoi/' . $tournoi->id)) ?>" class="ligne"><span><strong><?= e($tournoi->nom) ?></strong> <span class="ligne__detail">· <?= e(date_relative($tournoi->dateDebut)) ?> · <?= e($tournoi->libelleJeu()) ?></span></span><span class="pastille pastille--<?= $style ?>"><?= e($texte) ?></span></a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>
</main>
</div>
