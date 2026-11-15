<?php
/**
 * Page publique d'un tournoi (maquette 4) : tableau en direct, joueurs, résultats.
 * Variables : $tournoi, $onglet, $vueListe, $matchs, $inscriptions, $nbInscrits, $nbParticipants,
 *             $pseudos, $monInscription, $positionAttente, $estOrganisateur, $derniereMaj.
 *
 * Le JavaScript (assets/js/app.js) interroge /api/tournois/{id} toutes les 10 secondes :
 * si un match a changé (« derniereMaj »), le contenu de la page est rechargé sans clignoter.
 */
$adresse = url('/tournoi/' . $tournoi->id);
$aUnTableau = $matchs !== [];
$contexteTour = TableauService::contexte($matchs);

// Ligne d'informations sous le titre : « Sam. 17 oct. · Foyer étudiant · 8 joueurs »
$infos = date_courte($tournoi->dateDebut) . ' · ' . $tournoi->lieu . ' · '
    . ($aUnTableau ? pluriel($nbParticipants, 'joueur') : $nbInscrits . '/' . $tournoi->nbPlaces . ' inscrits');

// Joueurs présents dans le tableau (pour l'onglet Joueurs)
$dansLeTableau = [];
foreach ($matchs as $rencontre) {
    foreach ([$rencontre->joueur1Id, $rencontre->joueur2Id] as $idJoueur) {
        if ($idJoueur !== null) {
            $dansLeTableau[$idJoueur] = true;
        }
    }
}
$inscrits = array_values(array_filter($inscriptions, fn (Inscription $i) => $i->estInscrit()));
$enAttente = array_values(array_filter($inscriptions, fn (Inscription $i) => $i->estEnAttente()));
usort($inscrits, fn ($a, $b) => [$a->teteDeSerie ?? 999, $a->dateInscription] <=> [$b->teteDeSerie ?? 999, $b->dateInscription]);

// Match de l'utilisateur connecté dans ce tournoi (bouton « Saisir mon score »)
$monMatch = null;
if ($utilisateur !== null) {
    foreach ($matchs as $rencontre) {
        if ($rencontre->concerne($utilisateur->id) && !$rencontre->estTerminee() && $rencontre->aDeuxJoueurs()) {
            $monMatch = $rencontre;
            break;
        }
    }
}
$lienOnglet = fn (string $nomOnglet): string => e($adresse . '?onglet=' . $nomOnglet);
$peutSignaler = $utilisateur !== null && !$estOrganisateur && !$utilisateur->estAdmin();
?>
<div class="page">
<?php $variante = 'simple'; require __DIR__ . '/partials/entete.php'; ?>

<main id="contenu" class="contenu-tournoi" data-direct="<?= e(url('/api/tournois/' . $tournoi->id)) ?>" data-maj="<?= (int) $derniereMaj ?>">
<?php if ($tournoi->masque): ?>
<p class="message message--erreur">Ce tournoi a été masqué par l’équipe Touurnoi : il n’est plus visible du public.</p>
<?php elseif ($tournoi->estBrouillon()): ?>
<p class="message message--info">Brouillon : seul vous voyez cette page. Publiez le tournoi pour ouvrir les inscriptions.</p>
<?php endif; ?>

<section class="tete-tournoi" data-direct-zone="tete">
<div class="tete-tournoi__texte">
<div class="tete-tournoi__badges">
<?php if ($tournoi->estEnCours()): ?>
<span class="badge-live"><?= icone('direct') ?>LIVE</span>
<?php elseif ($tournoi->estOuvert()): ?>
<span class="badge-statut badge-statut--accent"><?= $tournoi->checkinOuvert ? 'Check-in ouvert' : 'Inscriptions ouvertes' ?></span>
<?php else: ?>
<span class="badge-statut badge-statut--gris"><?= e($tournoi->statut->libelle()) ?></span>
<?php endif; ?>
<span class="surtitre"><?= e($tournoi->libelleJeu()) ?></span>
</div>
<h1><?= e($tournoi->nom) ?></h1>
<p class="tete-tournoi__infos"><?= e($infos) ?></p>
</div>
<div class="tete-tournoi__boutons">
<?php if ($aUnTableau): ?>
<button type="button" class="btn-icone" aria-label="Mode grand écran" data-plein-ecran><?= icone('plein-ecran') ?></button>
<?php endif; ?>
<button type="button" class="btn btn-primaire btn-partager" data-partager="<?= e($adresse) ?>" data-titre="<?= e($tournoi->nom) ?>">Partager</button>
</div>
</section>

<nav class="onglets" aria-label="Sections du tournoi">
<a href="<?= $lienOnglet('tableau') ?>" class="onglet"<?= $onglet === 'tableau' ? ' aria-current="page"' : '' ?>>Tableau</a>
<a href="<?= $lienOnglet('joueurs') ?>" class="onglet"<?= $onglet === 'joueurs' ? ' aria-current="page"' : '' ?>>Joueurs</a>
<a href="<?= $lienOnglet('resultats') ?>" class="onglet"<?= $onglet === 'resultats' ? ' aria-current="page"' : '' ?>>Résultats</a>
</nav>

<div class="corps-tournoi" data-direct-zone="corps">
<?php /* ---------- Panneau principal : contenu de l'onglet ---------- */ ?>
<section class="panneau" aria-label="<?= e(['tableau' => 'Tableau du tournoi', 'joueurs' => 'Joueurs inscrits', 'resultats' => 'Résultats'][$onglet]) ?>">

<?php if ($onglet === 'tableau'): ?>
<?php if (!$aUnTableau): ?>
<p class="vide"><strong>Le tableau n’est pas encore généré.</strong>Il sera publié ici au lancement du tournoi, <?= e(date_longue($tournoi->dateDebut)) ?>, avec les joueurs présents au check-in.</p>
<?php elseif ($vueListe): ?>
<?php require __DIR__ . '/partials/tableau_liste.php'; ?>
<?php else: ?>
<?php require __DIR__ . '/partials/tableau_complet.php'; ?>
<?php endif; ?>
<?php if ($aUnTableau): ?>
<div class="panneau__bas">
<a href="<?= e($adresse . ($vueListe ? '' : '?vue=liste')) ?>"><?= $vueListe ? 'Version graphique du tableau' : 'Version liste (lecteur d’écran)' ?></a>
<?php if ($peutSignaler): ?>
<a href="<?= e(url('/tournoi/' . $tournoi->id . '/signaler')) ?>" class="lien-discret">Signaler ce tournoi</a>
<?php endif; ?>
</div>
<?php endif; ?>

<?php elseif ($onglet === 'joueurs'): ?>
<p class="resume-tournoi"><?= e($tournoi->format->libelle()) ?> · <?= e(pluriel($tournoi->manchesGagnantes, 'manche gagnante', 'manches gagnantes')) ?> · <?= $tournoi->placement === 'tetes' ? 'têtes de série' : 'tirage au sort' ?> · <?= pluriel(count($inscrits), 'inscrit') ?> sur <?= $tournoi->nbPlaces ?></p>
<?php if ($inscrits === []): ?>
<p class="vide"><strong>Personne n’est encore inscrit.</strong>Partagez le lien du tournoi pour remplir le tableau.</p>
<?php else: ?>
<ul class="liste-joueurs">
<?php foreach ($inscrits as $inscription): ?>
<?php
    $etatJoueur = match (true) {
        $aUnTableau && !isset($dansLeTableau[$inscription->joueurId]) => ['Absent', 'gris'],
        $aUnTableau => null,
        $inscription->checkIn => ['Présent', 'accent'],
        default => null,
    };
?>
<li>
<span class="liste-joueurs__nom"><?php if ($tournoi->placement === 'tetes' && $inscription->teteDeSerie !== null): ?><span class="liste-joueurs__tete" title="Tête de série n°<?= $inscription->teteDeSerie ?>"><?= $inscription->teteDeSerie ?></span><?php endif; ?><?= e($pseudos[$inscription->joueurId] ?? '?') ?></span>
<?php if ($etatJoueur !== null): ?><span class="pastille pastille--<?= $etatJoueur[1] ?>"><?= $etatJoueur[0] ?></span><?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php if ($enAttente !== []): ?>
<h2 class="sous-titre-tableau">Liste d’attente</h2>
<ol class="liste-joueurs liste-joueurs--attente">
<?php foreach ($enAttente as $position => $inscription): ?>
<li><span class="liste-joueurs__nom"><span class="liste-joueurs__tete"><?= $position + 1 ?></span><?= e($pseudos[$inscription->joueurId] ?? '?') ?></span></li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<?php if ($tournoi->description !== ''): ?>
<h2 class="sous-titre-tableau">À propos</h2>
<p class="texte-description"><?= nl2br(e($tournoi->description)) ?></p>
<?php endif; ?>

<?php else: /* résultats */ ?>
<?php
    $ordre = ['Vainqueur' => 1, 'Finaliste' => 2, '3e' => 3, 'Demi-finale' => 3];
    $podium = array_filter($inscrits, fn (Inscription $i) => isset($ordre[$i->resultat ?? '']));
    usort($podium, fn ($a, $b) => $ordre[$a->resultat] <=> $ordre[$b->resultat]);
    $joues = array_reverse(array_values(array_filter($matchs, fn (Rencontre $r) => $r->estTerminee() && !$r->exempt && $r->vainqueurId !== null)));
?>
<?php if ($tournoi->estTermine() && $podium !== []): ?>
<ol class="podium">
<?php foreach ($podium as $inscription): ?>
<li><span class="podium__rang"><?= e(['Vainqueur' => '1er', 'Finaliste' => '2e'][$inscription->resultat] ?? '3e') ?></span><span class="podium__nom"><?= e($pseudos[$inscription->joueurId] ?? '?') ?></span></li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<?php if ($joues === []): ?>
<p class="vide"><strong>Aucun match terminé pour l’instant.</strong>Les scores validés apparaîtront ici.</p>
<?php else: ?>
<ol class="resultats">
<?php foreach ($joues as $rencontre): ?>
<li><span class="resultats__tour"><?= e(TableauService::nomTour($rencontre, $contexteTour)) ?></span><span><strong><?= e($pseudos[$rencontre->vainqueurId] ?? '?') ?></strong> bat <?= e($pseudos[$rencontre->perdantId()] ?? '?') ?> <?= e(max($rencontre->score1, $rencontre->score2) . '–' . min($rencontre->score1, $rencontre->score2)) ?></span></li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<?php endif; ?>
</section>

<?php /* ---------- Colonne de droite : encart selon l'état du tournoi ---------- */ ?>
<div class="colonne-tournoi">
<?php if ($tournoi->estEnCours()): ?>
<?php
    $prochain = TableauService::prochainMatch($matchs);
    $enJeuMaintenant = null;
    foreach ($matchs as $rencontre) {
        if ($rencontre->statut === StatutMatch::EN_COURS && $rencontre->aDeuxJoueurs()) {
            $enJeuMaintenant = $rencontre;
            break;
        }
    }
    $affiche = $prochain ?? $enJeuMaintenant;
?>
<aside class="encart" aria-labelledby="titre-encart">
<h2 id="titre-encart"><?= $prochain !== null ? 'Prochain match' : ($enJeuMaintenant !== null ? 'En ce moment' : 'Tableau') ?></h2>
<?php if ($affiche !== null): ?>
<p class="encart__titre"><?= e($pseudos[$affiche->joueur1Id] ?? '?') ?> vs <?= e($pseudos[$affiche->joueur2Id] ?? '?') ?></p>
<p class="encart__texte"><?= e(implode(' · ', array_filter([
    $affiche->poste ? 'Poste ' . $affiche->poste : null,
    $affiche === $prochain && $affiche->heurePrevue ? 'vers ' . str_replace(':', 'h', $affiche->heurePrevue) : null,
    $affiche === $prochain ? null : TableauService::nomTour($affiche, $contexteTour),
]))) ?></p>
<?php else: ?>
<p class="encart__texte">Les derniers scores sont en cours de validation.</p>
<?php endif; ?>
<?php if ($monMatch !== null): ?>
<a href="<?= e(url('/match/' . $monMatch->id)) ?>" class="btn btn-clair btn--xs encart__bouton">Mon match : saisir le score</a>
<?php elseif ($estOrganisateur): ?>
<a href="<?= e(url('/organiser/tournoi/' . $tournoi->id)) ?>" class="btn btn-clair btn--xs encart__bouton">Gérer les matchs</a>
<?php endif; ?>
</aside>

<?php elseif ($tournoi->estTermine()): ?>
<?php $finale = TableauService::matchFinal($matchs); ?>
<aside class="encart" aria-labelledby="titre-encart">
<h2 id="titre-encart">Vainqueur</h2>
<?php if ($finale !== null && $finale->vainqueurId !== null): ?>
<p class="encart__titre"><?= e($pseudos[$finale->vainqueurId] ?? '?') ?></p>
<p class="encart__texte">Finale gagnée <?= e(max($finale->score1, $finale->score2) . '–' . min($finale->score1, $finale->score2)) ?> contre <?= e($pseudos[$finale->perdantId()] ?? '?') ?></p>
<?php else: ?>
<p class="encart__titre">Tournoi terminé</p>
<p class="encart__texte"><?= e(date_courte($tournoi->dateDebut)) ?> · <?= pluriel(count($inscrits), 'joueur') ?></p>
<?php endif; ?>
</aside>

<?php else: /* brouillon ou inscriptions ouvertes */ ?>
<?php $complet = $nbInscrits >= $tournoi->nbPlaces; ?>
<aside class="encart" aria-labelledby="titre-encart">
<h2 id="titre-encart"><?= $tournoi->estBrouillon() ? 'Brouillon' : 'Inscriptions' ?></h2>
<p class="encart__titre"><?= $complet ? 'Complet' : e($nbInscrits . '/' . $tournoi->nbPlaces . ' places') ?></p>
<p class="encart__texte"><?= $tournoi->checkinOuvert
    ? 'Check-in ouvert jusqu’à ' . e($tournoi->finCheckin())
    : 'Check-in de ' . e($tournoi->debutCheckin()) . ' à ' . e($tournoi->finCheckin()) . ', le jour J' ?></p>
<?php if ($estOrganisateur): ?>
<a href="<?= e(url('/organiser/tournoi/' . $tournoi->id)) ?>" class="btn btn-clair btn--xs encart__bouton">Gérer le tournoi</a>
<?php elseif ($utilisateur === null): ?>
<a href="<?= e(url('/connexion?retour=' . rawurlencode('/tournoi/' . $tournoi->id))) ?>" class="btn btn-clair btn--xs encart__bouton"><?= $complet ? 'Rejoindre la liste d’attente' : 'S’inscrire' ?></a>
<?php elseif ($utilisateur->estAdmin()): ?>
<?php elseif ($monInscription === null): ?>
<form method="post" action="<?= e(url('/tournoi/' . $tournoi->id . '/inscription')) ?>">
<?= csrf_champ() ?>
<button type="submit" class="btn btn-clair btn--xs encart__bouton"><?= $complet ? 'Rejoindre la liste d’attente' : 'S’inscrire' ?></button>
</form>
<?php elseif ($monInscription->estEnAttente()): ?>
<p class="encart__statut">Vous êtes n°<?= $positionAttente ?> sur la liste d’attente.</p>
<form method="post" action="<?= e(url('/tournoi/' . $tournoi->id . '/desinscription')) ?>" data-confirmer="Quitter la liste d’attente ?">
<?= csrf_champ() ?>
<button type="submit" class="btn-texte encart__lien">Quitter la liste d’attente</button>
</form>
<?php else: ?>
<?php if ($tournoi->checkinOuvert && !$monInscription->checkIn): ?>
<form method="post" action="<?= e(url('/tournoi/' . $tournoi->id . '/check-in')) ?>">
<?= csrf_champ() ?>
<button type="submit" class="btn btn-clair btn--xs encart__bouton">Confirmer ma présence</button>
</form>
<?php else: ?>
<p class="encart__statut"><?= $monInscription->checkIn ? '✓ Présence confirmée' : '✓ Vous êtes inscrit' ?></p>
<?php endif; ?>
<form method="post" action="<?= e(url('/tournoi/' . $tournoi->id . '/desinscription')) ?>" data-confirmer="Se désinscrire de <?= e($tournoi->nom) ?> ? Votre place ira au premier de la liste d’attente.">
<?= csrf_champ() ?>
<button type="submit" class="btn-texte encart__lien">Se désinscrire</button>
</form>
<?php endif; ?>
</aside>

<aside class="encart encart--blanc" aria-labelledby="titre-infos">
<h2 id="titre-infos">Infos pratiques</h2>
<ul class="encart__liste">
<li><span>Date</span><span><?= e(date_courte($tournoi->dateDebut)) ?>, <?= e(heure($tournoi->dateDebut)) ?></span></li>
<li><span>Lieu</span><span><?= e($tournoi->lieu) ?>, <?= e($tournoi->ville) ?></span></li>
<li><span>Format</span><span><?= e($tournoi->format->libelle()) ?></span></li>
<li><span>Matchs</span><span><?= e(pluriel($tournoi->manchesGagnantes, 'manche gagnante', 'manches gagnantes')) ?></span></li>
<li><span>Placement</span><span><?= $tournoi->placement === 'tetes' ? 'Têtes de série' : 'Tirage au sort' ?></span></li>
</ul>
<?php if ($tournoi->description !== ''): ?>
<p class="encart__description"><?= nl2br(e($tournoi->description)) ?></p>
<?php endif; ?>
<?php if ($peutSignaler): ?>
<a href="<?= e(url('/tournoi/' . $tournoi->id . '/signaler')) ?>" class="lien-discret">Signaler ce tournoi</a>
<?php endif; ?>
</aside>
<?php endif; ?>
</div>
</div>
</main>

<?php require __DIR__ . '/partials/pied.php'; ?>
</div>
