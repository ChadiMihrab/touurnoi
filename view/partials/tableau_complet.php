<?php
/**
 * Tableau d'un tournoi selon son format : élimination simple, double élimination ou poules.
 * Variables : $tournoi, $matchs, $pseudos.
 */
$structure = TableauService::organiser($matchs);
$contexte = TableauService::contexte($matchs);
?>
<?php if ($tournoi->format === FormatTournoi::POULES): ?>
<div class="poules">
<?php foreach ($structure['poule'] as $groupe => $matchsPoule): ?>
<section class="poule" aria-label="Poule <?= e($groupe) ?>">
<h3>Poule <?= e($groupe) ?></h3>
<div class="defilement">
<table class="tableau-donnees">
<thead><tr><th scope="col">Joueur</th><th scope="col" class="num">J</th><th scope="col" class="num">V</th><th scope="col" class="num">D</th><th scope="col" class="num">Manches</th></tr></thead>
<tbody>
<?php foreach (TableauService::classementPoule($matchsPoule) as $rang => $ligne): ?>
<tr><td><strong><?= $rang + 1 ?>.</strong> <?= e($pseudos[$ligne['joueurId']] ?? '?') ?></td><td class="num"><?= $ligne['joues'] ?></td><td class="num"><?= $ligne['victoires'] ?></td><td class="num"><?= $ligne['defaites'] ?></td><td class="num"><?= $ligne['pour'] ?>–<?= $ligne['contre'] ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<ul class="poule__matchs">
<?php foreach ($matchsPoule as $m): ?>
<li><span><?= e($pseudos[$m->joueur1Id] ?? '?') ?> – <?= e($pseudos[$m->joueur2Id] ?? '?') ?></span><span><?= $m->estTerminee() ? e($m->score1 . '–' . $m->score2) : e($m->statut->libelle()) ?></span></li>
<?php endforeach; ?>
</ul>
</section>
<?php endforeach; ?>
</div>
<?php else: ?>
<?php if ($contexte['double']): ?><h3 class="sous-titre-tableau">Tableau principal</h3><?php endif; ?>
<?php $tours = $structure['principal']; require __DIR__ . '/tableau_elimination.php'; ?>
<?php if ($contexte['double']): ?>
<?php if ($structure['perdants'] !== []): ?>
<h3 class="sous-titre-tableau">Tableau des perdants</h3>
<div class="tableau-defile">
<div class="tableau tableau--simple">
<?php foreach ($structure['perdants'] as $matchsDuTour): ?>
<div class="tableau__tour">
<p class="tableau__titre"><?= e(TableauService::nomTour($matchsDuTour[0], $contexte, true)) ?></p>
<div class="tableau__cases">
<?php foreach ($matchsDuTour as $m): ?><?php require __DIR__ . '/match.php'; ?><?php endforeach; ?>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>
<h3 class="sous-titre-tableau">Grande finale</h3>
<div class="tableau-finale">
<?php foreach ($structure['finale'][1] ?? [] as $m): ?><?php require __DIR__ . '/match.php'; ?><?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
