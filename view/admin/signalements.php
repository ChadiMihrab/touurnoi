<?php
/**
 * Modération des tournois signalés (EF16) : masquer le tournoi ou classer sans suite.
 * Variables : $nbNonLues, $signalements, $tournois (id → Tournoi), $pseudos.
 */
$titrePage = 'Signalements';
$enAttente = array_filter($signalements, fn (Signalement $s) => $s->estEnAttente());
$traites = array_filter($signalements, fn (Signalement $s) => !$s->estEnAttente());
?>
<div class="espace">
<?php $railActif = '/admin/signalements'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<section class="liste-section" aria-labelledby="titre-attente">
<h2 id="titre-attente">À traiter (<?= count($enAttente) ?>)</h2>
<?php if ($enAttente === []): ?>
<p class="vide"><strong>Rien à traiter.</strong>Les tournois signalés par les joueurs apparaîtront ici.</p>
<?php endif; ?>
<?php foreach ($enAttente as $signalement): $tournoi = $tournois[$signalement->tournoiId] ?? null; ?>
<article class="litige">
<div class="litige__haut">
<h3 class="litige__titre"><?php if ($tournoi): ?><a href="<?= e(url('/tournoi/' . $tournoi->id)) ?>"><?= e($tournoi->nom) ?></a> <span class="ligne__detail">· par <?= e($pseudos[$tournoi->organisateurId] ?? '?') ?></span><?php else: ?>Tournoi supprimé<?php endif; ?></h3>
<span class="pastille pastille--direct">En attente</span>
</div>
<p>« <?= e($signalement->motif) ?> » <span class="ligne__detail">— <?= e($pseudos[$signalement->auteurId] ?? '?') ?>, <?= e(date_notification($signalement->date)) ?></span></p>
<div class="actions">
<form method="post" action="<?= e(url('/admin/signalements/' . $signalement->id . '/masquer')) ?>" data-confirmer="Masquer ce tournoi ? Il disparaîtra du site et l’organisateur sera prévenu."><?= csrf_champ() ?><button type="submit" class="btn btn-danger btn--s">Masquer le tournoi</button></form>
<form method="post" action="<?= e(url('/admin/signalements/' . $signalement->id . '/ignorer')) ?>"><?= csrf_champ() ?><button type="submit" class="btn btn-contour btn--s">Classer sans suite</button></form>
</div>
</article>
<?php endforeach; ?>
</section>

<?php if ($traites !== []): ?>
<section class="liste-section" aria-labelledby="titre-traites">
<h2 id="titre-traites">Déjà traités</h2>
<?php foreach (array_reverse($traites) as $signalement): $tournoi = $tournois[$signalement->tournoiId] ?? null; ?>
<article class="litige litige--resolu">
<div class="litige__haut">
<h3 class="litige__titre"><?= e($tournoi?->nom ?? 'Tournoi supprimé') ?></h3>
<span class="pastille pastille--gris">Traité</span>
</div>
<p>« <?= e($signalement->motif) ?> » <span class="ligne__detail">— <?= e($pseudos[$signalement->auteurId] ?? '?') ?></span></p>
<p><strong>Décision :</strong> <?= e($signalement->decision ?? '–') ?></p>
</article>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
</div>
