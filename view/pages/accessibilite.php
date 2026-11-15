<?php
/**
 * Déclaration d'accessibilité (auto-évaluation).
 */
?>
<div class="page">
<?php require __DIR__ . '/../partials/entete.php'; ?>

<main id="contenu" class="contenu-liste">
<h1 class="titre-page">Accessibilité</h1>
<div class="texte-legal">
<p>Touurnoi doit pouvoir être utilisé au clavier, avec un lecteur d’écran et sur un petit téléphone, au bord d’une table de ping-pong comme dans une salle de LAN.</p>

<h2>Ce qui est en place</h2>
<ul>
<li>Toutes les actions se font au clavier ; le contour de l’élément actif reste visible.</li>
<li>Un lien « Aller au contenu » en début de page.</li>
<li>Le tableau des matchs existe aussi en version liste, plus simple à lire avec un lecteur d’écran.</li>
<li>Le score saisi et le vainqueur sont annoncés à chaque changement.</li>
<li>Les couleurs de texte respectent un contraste suffisant, et les états ne reposent pas seulement sur la couleur (« En cours », « Litige »…).</li>
<li>Les animations sont coupées si le système le demande.</li>
<li>Le site fonctionne sans JavaScript : seules la mise à jour en direct et les petits raccourcis (boutons + et −, copie du lien) en dépendent.</li>
</ul>

<h2>Limites connues</h2>
<ul>
<li>Le tableau graphique est large : sur téléphone, il défile horizontalement.</li>
<li>Cette déclaration repose sur nos propres vérifications, pas sur un audit externe.</li>
</ul>

<h2>Signaler un problème</h2>
<p>Un obstacle sur une page ? Décrivez-le à l’organisateur du tournoi concerné ou à l’équipe Touurnoi depuis le bouton « Signaler ce tournoi ».</p>
</div>
</main>

<?php require __DIR__ . '/../partials/pied.php'; ?>
</div>
