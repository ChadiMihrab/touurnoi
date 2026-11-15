<?php
/**
 * Remise à zéro de la démonstration : recharge les fichiers JSON dans la session.
 */
?>
<div class="page">
<?php require __DIR__ . '/../partials/entete.php'; ?>

<main id="contenu" class="contenu-liste contenu-etroit">
<h1 class="titre-page">Réinitialiser la démo</h1>
<p class="intro-page">Chaque visiteur a sa propre copie des données : vos essais (scores, inscriptions, tournois créés) ne gênent personne. Ce bouton remet tout comme au départ, le samedi 17 octobre à 15h00.</p>
<form method="post" action="<?= e(url('/reinitialiser')) ?>" class="bloc formulaire">
<?= csrf_champ() ?>
<p class="aide">Vous serez déconnecté. Mot de passe de tous les comptes de démo : <strong>touurnoi</strong>.</p>
<ul class="regles">
<li><strong>noa@touurnoi.fr</strong> : joueuse, demi-finale en cours contre Lina_</li>
<li><strong>lina@touurnoi.fr</strong> : son adversaire</li>
<li><strong>bde@touurnoi.fr</strong> : organisateur de la Coupe du BDE</li>
<li><strong>admin@touurnoi.fr</strong> : administratrice (comptes, jeux, signalements)</li>
</ul>
<div class="actions"><button type="submit" class="btn btn-primaire btn--m">Remettre les données à zéro</button></div>
</form>
</main>

<?php require __DIR__ . '/../partials/pied.php'; ?>
</div>
