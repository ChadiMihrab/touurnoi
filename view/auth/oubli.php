<?php
/**
 * Mot de passe oublié. Variables : $valeurs, $erreurs, $lienDemo, $envoye (après envoi).
 * Aucun e-mail ne part vraiment : en démonstration, le lien est affiché sur la page.
 */
$envoye ??= false;
?>
<div class="page-auth">
<header class="page-auth__entete">
<a href="<?= e(url('/')) ?>" class="logo logo--simple"><?= icone('logo') ?><span class="logo__texte">TOUURNOI</span></a>
</header>

<main id="contenu" class="page-auth__contenu">
<div class="carte-auth">
<h1>Mot de passe oublié</h1>
<?php if ($envoye): ?>
<p class="message message--succes" role="status">Si un compte utilise <?= e($valeurs['email']) ?>, un lien pour choisir un nouveau mot de passe vient de lui être envoyé. Il reste valable une heure.</p>
<?php if ($lienDemo !== null): ?>
<p class="message message--info">Démo : l’e-mail n’est pas vraiment envoyé. <a href="<?= e(url($lienDemo)) ?>">Ouvrir le lien reçu</a></p>
<?php endif; ?>
<a href="<?= e(url('/connexion')) ?>" class="btn btn-contour bouton-auth">Retour à la connexion</a>
<?php else: ?>
<p class="carte-auth__intro">Indiquez l’adresse de votre compte : vous recevrez un lien pour en choisir un nouveau.</p>
<form class="formulaire-auth" method="post" action="<?= e(url('/mot-de-passe-oublie')) ?>" novalidate>
<?= csrf_champ() ?>
<div class="groupe">
<label for="email" class="etiquette">E-MAIL</label>
<input id="email" name="email" type="email" class="champ champ--gris" placeholder="vous@exemple.fr" autocomplete="email" required value="<?= e($valeurs['email'] ?? '') ?>"<?= attributs_erreur($erreurs, 'email') ?>>
<?= message_erreur($erreurs, 'email') ?>
</div>
<button type="submit" class="btn btn-primaire bouton-auth">Recevoir le lien</button>
</form>
<p class="carte-auth__bas"><a href="<?= e(url('/connexion')) ?>">Retour à la connexion</a></p>
<?php endif; ?>
</div>
</main>

<p class="page-auth__pied"><a href="<?= e(url('/tournois')) ?>">Suivre un tournoi sans compte</a></p>
</div>
