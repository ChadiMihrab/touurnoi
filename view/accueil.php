<?php
/**
 * Accueil (maquette 1). Variables : $tournois (3 prochains), $inscrits (id → nombre).
 */
?>
<div class="page">
<?php require __DIR__ . '/partials/entete.php'; ?>

<main id="contenu">
<section class="hero">
<div class="hero__texte">
<h1 class="hero__titre">Votre tournoi,<br><span>prêt en 5 min.</span></h1>
<p class="hero__accroche">Inscriptions, tableau et scores en direct. Tous les jeux.</p>
<div class="hero__boutons">
<a href="<?= e(url('/organiser')) ?>" class="btn btn-primaire btn--l">Créer un tournoi</a>
<a href="<?= e(url('/tournois')) ?>" class="btn btn-contour btn--l">Trouver un tournoi</a>
</div>
</div>

<?php /* Illustration fixe d'un tableau en direct (comme sur la maquette) */ ?>
<div class="apercu-direct" role="img" aria-label="Exemple : finale en direct entre Noa_K et Yanis">
<div class="apercu-direct__haut">
<p class="apercu-direct__nom">Coupe du BDE</p>
<span class="badge-live"><?= icone('direct') ?>LIVE</span>
</div>
<div class="apercu-direct__grille">
<div class="apercu-direct__colonne">
<div class="match"><div class="match__ligne match__ligne--gagnant"><span>▸ Noa_K</span><span>2</span></div><div class="match__ligne match__ligne--perdant"><span>Lina_</span><span>1</span></div></div>
<div class="match"><div class="match__ligne match__ligne--perdant"><span>Tom_R</span><span>0</span></div><div class="match__ligne match__ligne--gagnant"><span>▸ Yanis</span><span>2</span></div></div>
</div>
<div class="match match--en-cours"><p class="match__titre">Finale</p><div class="match__ligne"><span>Noa_K</span><span>1</span></div><div class="match__ligne"><span>Yanis</span><span>1</span></div></div>
</div>
</div>
</section>

<section class="section-recherche" aria-label="Recherche">
<form class="recherche" method="get" action="<?= e(url('/tournois')) ?>" role="search">
<div class="recherche__groupe">
<label for="recherche-jeu" class="recherche__etiquette">JEU</label>
<input id="recherche-jeu" name="jeu" type="text" class="recherche__champ recherche__champ--jeu" placeholder="Échecs, Smash, ping-pong…">
</div>
<div class="recherche__groupe">
<label for="recherche-ville" class="recherche__etiquette">VILLE</label>
<input id="recherche-ville" name="ville" type="text" class="recherche__champ recherche__champ--ville" placeholder="Paris">
</div>
<button type="submit" class="btn btn-primaire btn--m">Rechercher</button>
</form>
</section>

<section class="section-a-venir" aria-labelledby="titre-a-venir">
<div class="titre-section">
<h2 id="titre-a-venir">À venir</h2>
<a href="<?= e(url('/tournois')) ?>">Tout voir →</a>
</div>
<?php if ($tournois === []): ?>
<p class="vide"><strong>Aucun tournoi pour le moment.</strong>Soyez le premier à en créer un !</p>
<?php else: ?>
<div class="grille-cartes">
<?php foreach ($tournois as $tournoi): $nbInscrits = $inscrits[$tournoi->id] ?? 0; ?>
<?php require __DIR__ . '/partials/carte_tournoi.php'; ?>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>

<section class="section-etapes" aria-label="Comment ça marche">
<ol class="etapes-accueil">
<li><span class="etapes-accueil__numero">1</span><span class="etapes-accueil__texte">Créez</span></li>
<li><span class="etapes-accueil__numero">2</span><span class="etapes-accueil__texte">Partagez le lien</span></li>
<li><span class="etapes-accueil__numero">3</span><span class="etapes-accueil__texte">Jouez, c’est en direct</span></li>
</ol>
</section>
</main>

<?php require __DIR__ . '/partials/pied.php'; ?>
</div>
