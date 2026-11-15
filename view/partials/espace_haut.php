<?php
/**
 * Haut des pages de l'espace connecté : titre, boutons éventuels et cloche des notifications.
 * Variables : $titrePage, $nbNonLues, $actionsHaut (HTML facultatif).
 */
$nbNonLues ??= 0;
$libelleCloche = 'Notifications' . ($nbNonLues > 0 ? ', ' . $nbNonLues . ' non ' . ($nbNonLues > 1 ? 'lues' : 'lue') : '');
?>
<div class="espace-haut">
<h1><?= e($titrePage) ?></h1>
<div class="espace-haut__actions">
<?= $actionsHaut ?? '' ?>
<a href="<?= e(url('/notifications')) ?>" class="btn-icone cloche" aria-label="<?= e($libelleCloche) ?>"<?= page_active('/notifications') ? ' aria-current="page"' : '' ?>>
<?= icone('cloche') ?>
<?php if ($nbNonLues > 0): ?><span class="cloche__nombre" aria-hidden="true"><?= $nbNonLues > 9 ? '9+' : $nbNonLues ?></span><?php endif; ?>
</a>
</div>
</div>
