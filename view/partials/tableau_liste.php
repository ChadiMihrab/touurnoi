<?php
/**
 * Version liste du tableau (lecteurs d'écran, petits écrans).
 * Variables : $tableau (matchs déjà rangés par tour), $pseudos.
 */
$nom = fn (?int $id): string => pseudo($pseudos, $id, 'à déterminer');
?>
<ol class="liste-tours">
<?php foreach ($tableau['parTour'] as $tour => $matchsDuTour): ?>
<li>
<h3><?= e($tour) ?></h3>
<ol>
<?php foreach ($matchsDuTour as $m): ?>
<li>
<?php if ($m->exempt): ?>
<span><?= e($nom($m->vainqueurId)) ?> passe au tour suivant (exempt)</span><span></span>
<?php elseif ($m->estTerminee()): ?>
<span><?= e($nom($m->joueur1Id)) ?> <?= e($m->score1) ?>–<?= e($m->score2) ?> <?= e($nom($m->joueur2Id)) ?></span><span>Vainqueur : <?= e($nom($m->vainqueurId)) ?></span>
<?php else: ?>
<span><?= e($nom($m->joueur1Id)) ?> contre <?= e($nom($m->joueur2Id)) ?></span><span><?= e($m->statut->libelle()) ?><?= $m->statut === StatutMatch::EN_COURS && $m->score1 !== null ? ' (' . e($m->score1 . '–' . $m->score2) . ')' : '' ?></span>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ol>
</li>
<?php endforeach; ?>
</ol>
