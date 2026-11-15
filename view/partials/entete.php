<?php
/**
 * En-tête des pages publiques.
 * $variante = 'complet' (accueil, liste : navigation + boutons) ou 'simple' (page d'un tournoi : logo + un bouton).
 */
$variante ??= 'complet';
?>
<?php if ($variante === 'simple'): ?>
<header class="entete">
<div class="entete__interieur">
<a href="<?= e(url('/')) ?>" class="logo"><?= icone('logo') ?><span class="logo__texte">TOUURNOI</span></a>
<?php if ($utilisateur): ?>
<a href="<?= e(url($utilisateur->accueil())) ?>" class="btn btn-contour btn--s">Mon espace</a>
<?php else: ?>
<a href="<?= e(url('/connexion?retour=' . rawurlencode(chemin_demande()))) ?>" class="btn btn-contour btn--s">Connexion</a>
<?php endif; ?>
</div>
</header>
<?php else: ?>
<header class="entete entete--menu" data-entete>
<div class="entete__interieur">
<a href="<?= e(url('/')) ?>" class="logo"><?= icone('logo') ?><span class="logo__texte">TOUURNOI</span></a>
<button type="button" class="bouton-menu" aria-expanded="false" aria-controls="navigation" data-bouton-menu><?= icone('menu') ?><span class="visuellement-cache">Menu</span></button>
<nav class="nav-principale" id="navigation" aria-label="Navigation principale">
<a href="<?= e(url('/tournois')) ?>"<?= page_active('/tournois') ? ' aria-current="page"' : '' ?>>Tournois</a>
<a href="<?= e(url('/organiser')) ?>">Organiser</a>
</nav>
<div class="entete__actions">
<?php if ($utilisateur): ?>
<a href="<?= e(url($utilisateur->accueil())) ?>" class="lien-connexion">Mon espace</a>
<?php else: ?>
<a href="<?= e(url('/connexion')) ?>" class="lien-connexion">Connexion</a>
<?php endif; ?>
<?php if (!$utilisateur || !$utilisateur->estAdmin()): ?>
<a href="<?= e(url('/organiser')) ?>" class="btn btn-primaire btn--s">Créer un tournoi</a>
<?php endif; ?>
</div>
</div>
</header>
<?php endif; ?>
