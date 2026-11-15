<?php
/**
 * Création de compte (même mise en page que la maquette 2). Variables : $valeurs, $erreurs.
 * Le champ « Association » n'apparaît que pour un compte organisateur (règle CSS :has, sans JavaScript).
 */
$role = $valeurs['role'] ?? 'joueur';
?>
<div class="page-auth">
<header class="page-auth__entete">
<a href="<?= e(url('/')) ?>" class="logo logo--simple"><?= icone('logo') ?><span class="logo__texte">TOUURNOI</span></a>
</header>

<main id="contenu" class="page-auth__contenu">
<div class="carte-auth">
<h1>Créer un compte</h1>
<?php if ($erreurs !== []): ?>
<p class="message message--erreur" role="alert">Le formulaire contient <?= pluriel(count($erreurs), 'erreur') ?> : corrigez les champs indiqués.</p>
<?php endif; ?>
<form class="formulaire-auth" method="post" action="<?= e(url('/inscription')) ?>" novalidate>
<?= csrf_champ() ?>
<fieldset class="groupe groupe--sans-cadre">
<legend class="etiquette">TYPE DE COMPTE</legend>
<div class="choix-role">
<label><input type="radio" name="role" value="joueur" id="role-joueur"<?= $role !== 'organisateur' ? ' checked' : '' ?>>Joueur</label>
<label><input type="radio" name="role" value="organisateur" id="role-organisateur"<?= $role === 'organisateur' ? ' checked' : '' ?>>Organisateur</label>
</div>
<?= message_erreur($erreurs, 'role') ?>
</fieldset>
<div class="groupe">
<label for="prenom" class="etiquette">PRÉNOM</label>
<input id="prenom" name="prenom" type="text" class="champ champ--gris" autocomplete="given-name" maxlength="40" required value="<?= e($valeurs['prenom'] ?? '') ?>"<?= attributs_erreur($erreurs, 'prenom') ?>>
<?= message_erreur($erreurs, 'prenom') ?>
</div>
<div class="groupe">
<label for="pseudo" class="etiquette">PSEUDO</label>
<input id="pseudo" name="pseudo" type="text" class="champ champ--gris" autocomplete="username" maxlength="20" required value="<?= e($valeurs['pseudo'] ?? '') ?>" aria-describedby="aide-pseudo<?= isset($erreurs['pseudo']) ? ' erreur-pseudo' : '' ?>"<?= isset($erreurs['pseudo']) ? ' aria-invalid="true"' : '' ?>>
<p class="aide" id="aide-pseudo">Affiché dans les tableaux. 3 à 20 caractères.</p>
<?= message_erreur($erreurs, 'pseudo') ?>
</div>
<div class="groupe" data-pour-organisateur>
<label for="association" class="etiquette">ASSOCIATION OU STRUCTURE</label>
<input id="association" name="association" type="text" class="champ champ--gris" autocomplete="organization" maxlength="60" value="<?= e($valeurs['association'] ?? '') ?>"<?= attributs_erreur($erreurs, 'association') ?>>
<?= message_erreur($erreurs, 'association') ?>
</div>
<div class="groupe">
<label for="email" class="etiquette">E-MAIL</label>
<input id="email" name="email" type="email" class="champ champ--gris" placeholder="vous@exemple.fr" autocomplete="email" required value="<?= e($valeurs['email'] ?? '') ?>"<?= attributs_erreur($erreurs, 'email') ?>>
<?= message_erreur($erreurs, 'email') ?>
</div>
<div class="groupe">
<label for="mot_de_passe" class="etiquette">MOT DE PASSE</label>
<input id="mot_de_passe" name="mot_de_passe" type="password" class="champ champ--gris" placeholder="8 caractères minimum" autocomplete="new-password" minlength="8" required<?= attributs_erreur($erreurs, 'mot_de_passe') ?>>
<?= message_erreur($erreurs, 'mot_de_passe') ?>
</div>
<div class="groupe">
<label for="confirmation" class="etiquette">CONFIRMATION</label>
<input id="confirmation" name="confirmation" type="password" class="champ champ--gris" autocomplete="new-password" required<?= attributs_erreur($erreurs, 'confirmation') ?>>
<?= message_erreur($erreurs, 'confirmation') ?>
</div>
<div class="groupe">
<label class="case-a-cocher"><input type="checkbox" name="conditions" value="1"<?= !empty($valeurs['conditions']) ? ' checked' : '' ?><?= attributs_erreur($erreurs, 'conditions') ?>><span>J’accepte les <a href="<?= e(url('/mentions-legales')) ?>">conditions d’utilisation</a> et la politique de confidentialité.</span></label>
<?= message_erreur($erreurs, 'conditions') ?>
</div>
<button type="submit" class="btn btn-primaire bouton-auth">Créer mon compte</button>
</form>
<p class="carte-auth__bas">Déjà inscrit ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
</div>
</main>

<p class="page-auth__pied"><a href="<?= e(url('/tournois')) ?>">Suivre un tournoi sans compte</a></p>
</div>
