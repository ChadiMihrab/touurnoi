<?php
/**
 * Connexion (maquette 2). Variables : $retour, $valeurs, $erreurs.
 */
?>
<div class="page-auth">
<header class="page-auth__entete">
<a href="<?= e(url('/')) ?>" class="logo logo--simple"><?= icone('logo') ?><span class="logo__texte">TOUURNOI</span></a>
<?php require __DIR__ . '/../partials/demo_comptes.php'; ?>
</header>

<main id="contenu" class="page-auth__contenu">
<div class="carte-auth">
<h1>Connexion</h1>
<?php if (isset($erreurs['general'])): ?>
<p class="message message--erreur" role="alert"><?= e($erreurs['general']) ?></p>
<?php endif; ?>
<form class="formulaire-auth" method="post" action="<?= e(url('/connexion')) ?>" novalidate>
<?= csrf_champ() ?>
<input type="hidden" name="retour" value="<?= e($retour) ?>">
<div class="groupe">
<label for="email" class="etiquette">E-MAIL</label>
<input id="email" name="email" type="email" class="champ champ--gris" placeholder="vous@exemple.fr" autocomplete="email" required value="<?= e($valeurs['email'] ?? '') ?>"<?= attributs_erreur($erreurs, 'email') ?>>
<?= message_erreur($erreurs, 'email') ?>
</div>
<div class="groupe">
<label for="mot_de_passe" class="etiquette">MOT DE PASSE</label>
<input id="mot_de_passe" name="mot_de_passe" type="password" class="champ champ--gris" placeholder="••••••••" autocomplete="current-password" required<?= attributs_erreur($erreurs, 'mot_de_passe') ?>>
<?= message_erreur($erreurs, 'mot_de_passe') ?>
</div>
<a href="<?= e(url('/mot-de-passe-oublie')) ?>" class="lien-oubli">Oublié ?</a>
<button type="submit" class="btn btn-primaire bouton-auth">Se connecter</button>
</form>
<p class="carte-auth__bas">Nouveau ? <a href="<?= e(url('/inscription')) ?>">Créer un compte</a></p>
</div>
</main>

<p class="page-auth__pied"><a href="<?= e(url('/tournois')) ?>">Suivre un tournoi sans compte</a></p>
</div>
