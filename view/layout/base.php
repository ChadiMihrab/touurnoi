<?php
/**
 * Mise en page commune à toutes les pages : <head>, styles, script, message temporaire.
 * $contenu contient le HTML de la vue demandée.
 */
$titreComplet = isset($titre) && $titre !== null ? $titre . ' · ' . APP_NOM : APP_NOM . ' — Organisez votre tournoi en 5 minutes';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titreComplet) ?></title>
<meta name="description" content="Touurnoi : créez un tournoi en 5 minutes, gérez les inscriptions et suivez les scores en direct. Pour tous les jeux.">
<meta name="theme-color" content="#F4F5F0">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(url('/assets/fonts/manrope-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('/assets/fonts/unbounded-latin-800-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<script>document.documentElement.classList.add('js');</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<a class="lien-evitement" href="#contenu">Aller au contenu</a>
<?= $contenu ?>
<?php $flash = flash_prendre(); ?>
<?php if ($flash !== null): ?>
<p class="toast<?= $flash['type'] === 'erreur' ? ' toast--erreur' : '' ?>" role="status" data-toast><?= e($flash['message']) ?></p>
<?php endif; ?>
</body>
</html>
