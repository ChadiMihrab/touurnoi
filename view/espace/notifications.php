<?php
/**
 * Notifications (EF09). Variables : $notifications, $nbNonLues.
 * Un clic sur une notification la marque comme lue puis ouvre la page concernée.
 */
$titrePage = 'Notifications';
$actionsHaut = $nbNonLues > 0
    ? '<form method="post" action="' . e(url('/notifications/tout-lire')) . '">' . csrf_champ()
      . '<button type="submit" class="btn btn-contour btn--s">Tout marquer comme lu</button></form>'
    : '';
?>
<div class="espace">
<?php $railActif = ''; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<?php if ($notifications === []): ?>
<p class="vide"><strong>Rien de neuf.</strong>Les inscriptions, les matchs à jouer et les scores à confirmer s’afficheront ici.</p>
<?php else: ?>
<ul class="liste-lignes">
<?php foreach ($notifications as $notification): ?>
<li>
<a href="<?= e(url('/notifications/' . $notification->id)) ?>" class="notification<?= $notification->lue ? '' : ' notification--non-lue' ?>">
<span class="notification__point" aria-hidden="true"></span>
<div>
<?php if (!$notification->lue): ?><span class="visuellement-cache">Non lue : </span><?php endif; ?>
<p class="notification__message"><?= e($notification->message) ?></p>
<p class="notification__date"><?= e(ucfirst(date_notification($notification->dateEnvoi))) ?></p>
</div>
</a>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</main>
</div>
