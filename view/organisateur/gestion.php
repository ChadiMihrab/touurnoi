<?php
/**
 * Gestion d'un tournoi par son organisateur : inscrits et têtes de série (EF12), lancement (EF13),
 * correction des scores et litiges (EF14).
 * Variables : $nbNonLues, $tournoi, $onglet, $inscriptions, $positions, $nbInscrits, $matchs,
 *             $contexte, $litiges, $pseudos.
 */
$titrePage = $tournoi->nom;
$actionsHaut = '<a href="' . e(url('/tournoi/' . $tournoi->id)) . '" class="btn btn-contour btn--s">Page publique</a>';
$base = '/organiser/tournoi/' . $tournoi->id;
$aUnTableau = $matchs !== [];
$inscrits = array_values(array_filter($inscriptions, fn (Inscription $i) => $i->estInscrit()));
$attente = array_values(array_filter($inscriptions, fn (Inscription $i) => $i->estEnAttente()));
$presents = count(array_filter($inscrits, fn (Inscription $i) => $i->checkIn));
$joues = count(array_filter($matchs, fn (Rencontre $m) => $m->estTerminee() && !$m->exempt));
$aJouer = count(array_filter($matchs, fn (Rencontre $m) => !$m->exempt && !($m->estTerminee() && $m->vainqueurId === null)));
$litigesOuverts = count(array_filter($litiges, fn (Litige $l) => $l->estOuvert()));
$editionTetes = $tournoi->placement === 'tetes' && !$aUnTableau;
$lien = fn (string $nom): string => e(url($base . '?onglet=' . $nom));
$retirable = $tournoi->estOuvert() || $tournoi->estBrouillon(); // après le lancement, le tableau est figé
?>
<div class="espace">
<?php $railActif = '/mes-tournois'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>
<p class="intro-espace"><span class="surtitre"><?= e($tournoi->libelleJeu()) ?></span> <?= e(date_courte($tournoi->dateDebut)) ?>, <?= e(heure($tournoi->dateDebut)) ?> · <?= e($tournoi->lieu) ?> · <?= e($tournoi->format->libelle()) ?> · <?= e($tournoi->libelleManches()) ?></p>

<section class="resume-gestion" aria-label="Chiffres du tournoi">
<div class="chiffre"><p class="chiffre__valeur"><?= $nbInscrits ?><span class="chiffre__sur">/<?= $tournoi->nbPlaces ?></span></p><p class="chiffre__libelle">Inscrits</p></div>
<div class="chiffre"><p class="chiffre__valeur"><?= count($attente) ?></p><p class="chiffre__libelle">En liste d’attente</p></div>
<div class="chiffre"><p class="chiffre__valeur chiffre__valeur--accent"><?= $presents ?></p><p class="chiffre__libelle">Présents (check-in)</p></div>
<div class="chiffre"><p class="chiffre__valeur"><?= $aUnTableau ? $joues . '<span class="chiffre__sur">/' . $aJouer . '</span>' : '–' ?></p><p class="chiffre__libelle">Matchs joués</p></div>
</section>

<?php /* ---------- Actions selon l'état du tournoi ---------- */ ?>
<section class="bandeau bandeau--actions" aria-label="Actions">
<?php if ($tournoi->estBrouillon()): ?>
<p><strong>Brouillon</strong> <span class="bandeau__detail">· invisible pour les joueurs</span></p>
<div class="actions">
<a href="<?= e(url($base . '/modifier')) ?>" class="btn btn-contour btn--s">Modifier</a>
<form method="post" action="<?= e(url($base . '/supprimer')) ?>" data-confirmer="Supprimer définitivement ce brouillon ?"><?= csrf_champ() ?><button type="submit" class="btn btn-danger btn--s">Supprimer</button></form>
<form method="post" action="<?= e(url($base . '/publier')) ?>"><?= csrf_champ() ?><button type="submit" class="btn btn-primaire btn--s">Publier</button></form>
</div>
<?php elseif ($tournoi->estOuvert()): ?>
<p><strong><?= $tournoi->checkinOuvert ? 'Check-in ouvert' : 'Inscriptions ouvertes' ?></strong> <span class="bandeau__detail">· <?= $tournoi->checkinOuvert ? pluriel($presents, 'joueur présent', 'joueurs présents') . ' sur ' . count($inscrits) : 'check-in prévu de ' . e($tournoi->debutCheckin()) . ' à ' . e($tournoi->finCheckin()) ?></span></p>
<div class="actions">
<a href="<?= e(url($base . '/modifier')) ?>" class="btn btn-contour btn--s">Modifier</a>
<form method="post" action="<?= e(url($base . '/demo-inscrits')) ?>" title="Démonstration : complète le tournoi avec des joueurs de test"><?= csrf_champ() ?><button type="submit" class="btn btn-contour btn--s">+ Joueurs de démo</button></form>
<form method="post" action="<?= e(url($base . '/check-in')) ?>"><?= csrf_champ() ?><button type="submit" class="btn btn-contour-accent btn--s"><?= $tournoi->checkinOuvert ? 'Fermer le check-in' : 'Ouvrir le check-in' ?></button></form>
<form method="post" action="<?= e(url($base . '/lancer')) ?>" data-confirmer="Lancer le tournoi ? Le tableau sera généré avec <?= $presents > 0 ? 'les ' . $presents . ' joueurs présents' : 'tous les inscrits' ?> et ne pourra plus être modifié."><?= csrf_champ() ?><button type="submit" class="btn btn-primaire btn--s">Lancer le tournoi</button></form>
</div>
<?php elseif ($tournoi->estEnCours()): ?>
<p><strong>Tournoi en cours</strong> <span class="bandeau__detail">· <?= pluriel($aJouer - $joues, 'match restant', 'matchs restants') ?><?= $litigesOuverts > 0 ? ' · ' . pluriel($litigesOuverts, 'litige', 'litiges') . ' à trancher' : '' ?></span></p>
<a href="<?= e(url('/tournoi/' . $tournoi->id)) ?>" class="btn btn-contour-accent btn--s">Voir le tableau en direct</a>
<?php else: ?>
<p><strong>Tournoi terminé</strong> <span class="bandeau__detail">· <?= e(date_courte($tournoi->dateDebut)) ?></span></p>
<a href="<?= e(url('/tournoi/' . $tournoi->id . '?onglet=resultats')) ?>" class="btn btn-contour-accent btn--s">Voir les résultats</a>
<?php endif; ?>
</section>

<nav class="onglets" aria-label="Gestion du tournoi">
<a href="<?= $lien('inscrits') ?>" class="onglet"<?= $onglet === 'inscrits' ? ' aria-current="page"' : '' ?>>Inscrits (<?= count($inscrits) ?>)</a>
<a href="<?= $lien('matchs') ?>" class="onglet"<?= $onglet === 'matchs' ? ' aria-current="page"' : '' ?>>Matchs</a>
<a href="<?= $lien('litiges') ?>" class="onglet"<?= $onglet === 'litiges' ? ' aria-current="page"' : '' ?>>Litiges<?= $litigesOuverts > 0 ? ' (' . $litigesOuverts . ')' : '' ?></a>
</nav>

<?php if ($onglet === 'inscrits'): ?>
<?php /* Un seul formulaire : « Enregistrer » envoie les têtes de série, chaque « Retirer » a sa propre adresse (formaction). */ ?>
<form method="post" action="<?= e(url($base . '/tetes-de-serie')) ?>" class="formulaire">
<?= csrf_champ() ?>
<?php if ($editionTetes): ?><button type="submit" class="visuellement-cache" tabindex="-1" aria-hidden="true">Enregistrer</button><?php endif; ?>
<?php if ($inscriptions === []): ?>
<p class="vide"><strong>Aucun inscrit pour l’instant.</strong>Partagez le lien du tournoi : <?= e(url('/tournoi/' . $tournoi->id)) ?></p>
<?php else: ?>
<div class="defilement">
<table class="tableau-donnees">
<caption class="visuellement-cache">Joueurs inscrits et liste d’attente</caption>
<thead><tr>
<th scope="col">Joueur</th><th scope="col">Inscription</th><th scope="col">Statut</th>
<?php if ($tournoi->placement === 'tetes'): ?><th scope="col" class="num">Tête de série</th><?php endif; ?>
<?php if ($retirable): ?><th scope="col" class="num"><span class="visuellement-cache">Actions</span></th><?php endif; ?>
</tr></thead>
<tbody>
<?php foreach (array_merge($inscrits, $attente) as $inscription): $pseudo = $pseudos[$inscription->joueurId] ?? '?'; ?>
<tr>
<td><strong><?= e($pseudo) ?></strong></td>
<td><?= e(date_notification($inscription->dateInscription)) ?></td>
<td><?php if ($inscription->estEnAttente()): ?><span class="pastille pastille--gris">Attente n°<?= $positions[$inscription->id] ?? '?' ?></span><?php elseif ($inscription->checkIn): ?><span class="pastille pastille--accent">Présent</span><?php else: ?><span class="pastille pastille--gris">Inscrit</span><?php endif; ?></td>
<?php if ($tournoi->placement === 'tetes'): ?>
<td class="num"><?php if ($editionTetes && $inscription->estInscrit()): ?><label class="visuellement-cache" for="tete-<?= $inscription->id ?>">Tête de série de <?= e($pseudo) ?></label><input id="tete-<?= $inscription->id ?>" name="tetes[<?= $inscription->id ?>]" type="number" min="1" max="<?= $tournoi->nbPlaces ?>" class="champ champ--petit champ-tete" value="<?= e($inscription->teteDeSerie) ?>"><?php else: ?><?= $inscription->teteDeSerie !== null ? e($inscription->teteDeSerie) : '–' ?><?php endif; ?></td>
<?php endif; ?>
<?php if ($retirable): ?>
<td class="num"><button type="submit" class="btn btn-texte btn--xs" formaction="<?= e(url('/organiser/inscription/' . $inscription->id . '/retirer')) ?>" data-confirmer="Retirer <?= e($pseudo) ?> du tournoi ? Il sera prévenu par une notification.">Retirer<span class="visuellement-cache"> <?= e($pseudo) ?></span></button></td>
<?php endif; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php if ($editionTetes && $inscrits !== []): ?>
<div class="actions actions--entre">
<p class="aide">Numéro 1 = meilleur joueur. Les têtes de série sont placées pour ne pas se croiser avant la fin ; les autres sont tirés au sort.</p>
<button type="submit" class="btn btn-primaire btn--s">Enregistrer les têtes de série</button>
</div>
<?php endif; ?>
<?php endif; ?>
</form>

<?php elseif ($onglet === 'matchs'): ?>
<?php if (!$aUnTableau): ?>
<p class="vide"><strong>Le tableau n’est pas encore généré.</strong>Lancez le tournoi le jour J, après le check-in : les matchs apparaîtront ici.</p>
<?php else: ?>
<?php
    $parTour = [];
    foreach ($matchs as $m) {
        if ($m->exempt || ($m->estTerminee() && $m->vainqueurId === null)) {
            continue; // exemptions et matchs vides : rien à gérer
        }
        $parTour[TableauService::nomTour($m, $contexte)][] = $m;
    }
?>
<?php foreach ($parTour as $nomDuTour => $matchsDuTour): ?>
<section class="liste-section" aria-label="<?= e($nomDuTour) ?>">
<h2><?= e($nomDuTour) ?></h2>
<ul class="liste-lignes">
<?php foreach ($matchsDuTour as $m): $j1 = $pseudos[$m->joueur1Id] ?? 'À déterminer'; $j2 = $pseudos[$m->joueur2Id] ?? 'À déterminer'; ?>
<li class="ligne">
<span><strong><?= e($j1) ?></strong> vs <strong><?= e($j2) ?></strong><?= $m->poste && $m->aDeuxJoueurs() ? ' <span class="ligne__detail">· poste ' . $m->poste . '</span>' : '' ?></span>
<div class="ligne__droite">
<?php
    [$texte, $style] = match ($m->statut) {
        StatutMatch::EN_COURS => ['En cours', 'direct'],
        StatutMatch::SCORE_A_VALIDER => ['Score à valider', 'accent'],
        StatutMatch::EN_LITIGE => ['Litige', 'direct'],
        StatutMatch::TERMINE => ['Terminé', 'gris'],
        default => ['À venir', 'gris'],
    };
?>
<span class="pastille pastille--<?= $style ?>"><?= $texte ?></span>
<?php if ($m->aDeuxJoueurs()): ?>
<form method="post" action="<?= e(url('/organiser/match/' . $m->id . '/score')) ?>" class="formulaire-ligne">
<?= csrf_champ() ?>
<label class="visuellement-cache" for="s1-<?= $m->id ?>">Manches de <?= e($j1) ?></label>
<input id="s1-<?= $m->id ?>" name="score1" type="number" min="0" max="<?= $tournoi->manchesGagnantes ?>" class="champ champ--petit score-mini" value="<?= e($m->score1) ?>" required>
<span aria-hidden="true">–</span>
<label class="visuellement-cache" for="s2-<?= $m->id ?>">Manches de <?= e($j2) ?></label>
<input id="s2-<?= $m->id ?>" name="score2" type="number" min="0" max="<?= $tournoi->manchesGagnantes ?>" class="champ champ--petit score-mini" value="<?= e($m->score2) ?>" required>
<button type="submit" class="btn btn-contour btn--xs"><?= $m->estTerminee() ? 'Corriger' : 'Valider' ?><span class="visuellement-cache"> le score de <?= e($j1) ?> contre <?= e($j2) ?></span></button>
</form>
<?php endif; ?>
</div>
</li>
<?php endforeach; ?>
</ul>
</section>
<?php endforeach; ?>
<?php endif; ?>

<?php else: /* litiges */ ?>
<?php if ($litiges === []): ?>
<p class="vide"><strong>Aucun litige.</strong>Quand un joueur conteste un score ou signale un problème, vous le verrez ici.</p>
<?php else: ?>
<?php $rencontres = new RencontreRepository(); ?>
<?php foreach ($litiges as $litige): /* déjà triés : ouverts d’abord, plus récents en tête */ $m = $rencontres->trouver($litige->rencontreId); if ($m === null) continue; $j1 = $pseudos[$m->joueur1Id] ?? '?'; $j2 = $pseudos[$m->joueur2Id] ?? '?'; ?>
<article class="litige<?= $litige->estOuvert() ? '' : ' litige--resolu' ?>">
<div class="litige__haut">
<h2 class="litige__titre"><?= e($j1) ?> vs <?= e($j2) ?> <span class="ligne__detail">· <?= e(TableauService::nomTour($m, $contexte)) ?></span></h2>
<span class="pastille pastille--<?= $litige->estOuvert() ? 'direct' : 'gris' ?>"><?= $litige->estOuvert() ? 'À trancher' : 'Résolu' ?></span>
</div>
<p>« <?= e($litige->motif) ?> » <span class="ligne__detail">— <?= e($pseudos[$litige->ouvertPar] ?? '?') ?>, <?= e(date_notification($litige->dateOuverture)) ?></span></p>
<?php if ($litige->estOuvert()): ?>
<form method="post" action="<?= e(url('/organiser/litige/' . $litige->id . '/trancher')) ?>" class="formulaire">
<?= csrf_champ() ?>
<div class="formulaire-ligne">
<label for="l1-<?= $litige->id ?>"><?= e($j1) ?></label>
<input id="l1-<?= $litige->id ?>" name="score1" type="number" min="0" max="<?= $tournoi->manchesGagnantes ?>" class="champ champ--petit score-mini" value="<?= e($m->score1) ?>" required>
<span aria-hidden="true">–</span>
<input id="l2-<?= $litige->id ?>" name="score2" type="number" min="0" max="<?= $tournoi->manchesGagnantes ?>" class="champ champ--petit score-mini" value="<?= e($m->score2) ?>" required aria-label="Manches de <?= e($j2) ?>">
<label for="l2-<?= $litige->id ?>"><?= e($j2) ?></label>
</div>
<div class="groupe">
<label for="decision-<?= $litige->id ?>" class="etiquette">VOTRE DÉCISION (ENVOYÉE AUX DEUX JOUEURS)</label>
<textarea id="decision-<?= $litige->id ?>" name="decision" class="champ" required minlength="5" maxlength="300" placeholder="Ex. : manche rejouée, victoire de <?= e($j1) ?> 2–1."></textarea>
</div>
<div class="actions"><button type="submit" class="btn btn-primaire btn--s">Trancher</button></div>
</form>
<?php else: ?>
<p><strong>Décision :</strong> <?= e($litige->decision) ?></p>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>
</main>
</div>
