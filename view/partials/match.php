<?php
/**
 * Boîte d'un match dans le tableau. Variables : $m (Rencontre), $pseudos (id → pseudo).
 */
$nomJoueur = fn (?int $id): string => $id !== null ? ($pseudos[$id] ?? '?') : 'À déterminer';
$enJeu = in_array($m->statut, [StatutMatch::EN_COURS, StatutMatch::SCORE_A_VALIDER, StatutMatch::EN_LITIGE], true);
?>
<?php if ($m->estTerminee() && $m->exempt && $m->vainqueurId !== null): ?>
<div class="match"><div class="match__ligne match__ligne--gagnant"><span>▸ <?= e($nomJoueur($m->vainqueurId)) ?></span><span></span></div><div class="match__ligne match__ligne--perdant"><span>Exempt</span><span></span></div></div>
<?php elseif ($m->estTerminee() && $m->vainqueurId === null): ?>
<div class="match match--inconnu" role="img" aria-label="Match sans joueur">–</div>
<?php elseif ($m->estTerminee()): ?>
<div class="match"><?php foreach ([[$m->joueur1Id, $m->score1], [$m->joueur2Id, $m->score2]] as [$joueur, $score]): $gagnant = $joueur === $m->vainqueurId; ?><div class="match__ligne <?= $gagnant ? 'match__ligne--gagnant' : 'match__ligne--perdant' ?>"><span><?= $gagnant ? '▸ ' : '' ?><?= e($nomJoueur($joueur)) ?></span><span><?= e($score) ?></span></div><?php endforeach; ?></div>
<?php elseif ($enJeu): ?>
<div class="match match--en-cours<?= $m->statut === StatutMatch::EN_LITIGE ? ' match--litige' : '' ?>"><div class="match__ligne"><span><?= e($nomJoueur($m->joueur1Id)) ?></span><span><?= e($m->score1 ?? 0) ?></span></div><div class="match__ligne"><span><?= e($nomJoueur($m->joueur2Id)) ?></span><span><?= e($m->score2 ?? 0) ?></span></div><p class="match__etat"><?= match ($m->statut) { StatutMatch::SCORE_A_VALIDER => 'Score à valider', StatutMatch::EN_LITIGE => 'Litige', default => 'En cours' } ?></p></div>
<?php elseif ($m->joueur1Id !== null || $m->joueur2Id !== null): ?>
<div class="match match--a-venir"><?php foreach ([$m->joueur1Id, $m->joueur2Id] as $joueur): ?><div class="match__ligne<?= $joueur === null ? ' match__ligne--inconnu' : '' ?>"><span><?= e($nomJoueur($joueur)) ?></span><span class="match__tiret">–</span></div><?php endforeach; ?></div>
<?php else: ?>
<div class="match match--inconnu" role="img" aria-label="Match à déterminer">?</div>
<?php endif; ?>
