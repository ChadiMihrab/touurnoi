<?php
/**
 * Liste et recherche des tournois (EF01). Variables : $tournois, $inscrits, $recherche (jeu, ville, date, etat).
 * Même barre de recherche et mêmes cartes que l'accueil (maquette 1).
 */
$filtres = ['' => 'Tous', 'ouverts' => 'Inscriptions ouvertes', 'en-cours' => 'En cours', 'termines' => 'Terminés'];
$lienFiltre = function (string $etat) use ($recherche): string {
    $parametres = array_filter(['jeu' => $recherche['jeu'], 'ville' => $recherche['ville'], 'date' => $recherche['date'], 'etat' => $etat], fn ($v) => $v !== '');
    return url('/tournois') . ($parametres ? '?' . http_build_query($parametres) : '');
};
?>
<div class="page">
<?php require __DIR__ . '/partials/entete.php'; ?>

<main id="contenu" class="contenu-liste">
<h1 class="titre-page">Tournois</h1>
<p class="intro-page">Trouvez un tournoi près de chez vous et inscrivez-vous en un clic.</p>

<form class="recherche" method="get" action="<?= e(url('/tournois')) ?>" role="search">
<div class="recherche__groupe">
<label for="recherche-jeu" class="recherche__etiquette">JEU</label>
<input id="recherche-jeu" name="jeu" type="text" class="recherche__champ recherche__champ--jeu" placeholder="Échecs, Smash, ping-pong…" value="<?= e($recherche['jeu']) ?>">
</div>
<div class="recherche__groupe">
<label for="recherche-ville" class="recherche__etiquette">VILLE</label>
<input id="recherche-ville" name="ville" type="text" class="recherche__champ recherche__champ--ville" placeholder="Paris" value="<?= e($recherche['ville']) ?>">
</div>
<div class="recherche__groupe">
<label for="recherche-date" class="recherche__etiquette">À PARTIR DU</label>
<input id="recherche-date" name="date" type="date" class="recherche__champ recherche__champ--date" value="<?= e($recherche['date']) ?>">
</div>
<?php if ($recherche['etat'] !== ''): ?><input type="hidden" name="etat" value="<?= e($recherche['etat']) ?>"><?php endif; ?>
<button type="submit" class="btn btn-primaire btn--m">Rechercher</button>
</form>

<nav class="onglets" aria-label="Filtrer par état">
<?php foreach ($filtres as $etat => $libelle): ?>
<a href="<?= e($lienFiltre($etat)) ?>" class="onglet"<?= $recherche['etat'] === $etat ? ' aria-current="page"' : '' ?>><?= $libelle ?></a>
<?php endforeach; ?>
</nav>

<p class="compteur-resultats" role="status"><?= pluriel(count($tournois), 'tournoi') ?><?= $recherche['jeu'] !== '' ? ' pour « ' . e($recherche['jeu']) . ' »' : '' ?><?= $recherche['ville'] !== '' ? ' à « ' . e($recherche['ville']) . ' »' : '' ?><?= $recherche['date'] !== '' ? ' à partir du ' . e(date_courte($recherche['date'] . 'T00:00', false)) : '' ?></p>

<?php if ($tournois === []): ?>
<p class="vide"><strong>Aucun tournoi ne correspond.</strong>Essayez un autre jeu ou une autre ville, ou <a href="<?= e(url('/organiser')) ?>">créez le vôtre</a>.</p>
<?php else: ?>
<div class="grille-cartes">
<?php foreach ($tournois as $tournoi): $nbInscrits = $inscrits[$tournoi->id] ?? 0; ?>
<?php require __DIR__ . '/partials/carte_tournoi.php'; ?>
<?php endforeach; ?>
</div>
<?php endif; ?>
</main>

<?php require __DIR__ . '/partials/pied.php'; ?>
</div>
