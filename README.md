# Touurnoi

Front-end fonctionnel du projet Touurnoi, réalisé par **Yani MEFTAHI** et **Chadi MIHRAB**.

Touurnoi sert à organiser un tournoi (jeu vidéo, échecs, ping-pong, baby-foot…) en quelques minutes : inscriptions avec liste d'attente, check-in, tableau généré automatiquement, scores saisis par les joueurs depuis leur téléphone et suivis en direct.

## Lancer le projet

Il faut seulement **PHP 8.1 ou plus**. Pas de base de données, rien à installer.

**Avec le serveur intégré de PHP**, depuis le dossier du projet :

```bash
php -S localhost:8000 index.php
```

puis ouvrir <http://localhost:8000>.

**Avec MAMP** (Mac ou Windows) :

1. Copier le dossier `touurnoi` dans le dossier `htdocs` de MAMP (`/Applications/MAMP/htdocs` sur Mac, `C:\MAMP\htdocs` sur Windows).
2. Dans les réglages de MAMP, choisir une version de PHP **8.1 ou plus**, puis démarrer les serveurs.
3. Ouvrir <http://localhost:8888/touurnoi/> (8888 est le port d'Apache par défaut dans MAMP).

**Avec XAMPP ou WAMP** : même principe, le dossier dans `htdocs` (ou `www`), puis `http://localhost/touurnoi/`.

Le fichier `.htaccess` (module `mod_rewrite`) envoie toutes les adresses vers `index.php` et bloque l'accès direct aux dossiers internes. Le projet a été testé avec le serveur intégré de PHP 8.3 et avec Apache 2.4 dans un sous-dossier, comme sous MAMP.

## Comptes de démonstration

Mot de passe de tous les comptes : **`touurnoi`**

| Compte | Rôle | Ce qu'on peut tester |
|---|---|---|
| `noa@touurnoi.fr` | joueuse | demi-finale en cours contre Lina_, check-in de l'Open d'échecs, liste d'attente |
| `lina@touurnoi.fr` | joueuse | confirmer ou contester le score saisi par Noa |
| `tom@touurnoi.fr`, `yanis@touurnoi.fr` | joueurs | l'autre demi-finale |
| `bde@touurnoi.fr` | organisateur | gestion de la Coupe du BDE (scores, litiges), création d'un tournoi |
| `pixel@touurnoi.fr` | organisateur | Mario Kart Cup en poules, prête à être lancée |
| `admin@touurnoi.fr` | administratrice | comptes, jeux, tournois signalés |

Les comptes sont aussi rappelés sur la page de connexion (bouton « Comptes de démo »).

## Comment marche la démo

- **Données fictives** : elles sont dans `data/*.json`. Au premier passage, elles sont copiées dans la session : chaque visiteur a sa propre copie et peut tout essayer sans gêner les autres. La page `/reinitialiser` remet tout à zéro.
- **Date figée** : l'application se croit le **samedi 17 octobre 2026 à 15h00**, jour de la Coupe du BDE dans les maquettes, puis l'heure avance normalement pendant la visite.
- **Jouer les deux joueurs d'un match** dans le même navigateur : se déconnecter (icône en bas du menu de gauche) puis se reconnecter avec l'autre compte. Les données de la session sont conservées.
- **API simulée** : `GET /api/tournois` et `GET /api/tournois/{id}` renvoient du JSON. La page d'un tournoi s'en sert pour se mettre à jour toute seule toutes les 10 secondes.

Un scénario de 5 minutes :

1. `noa@touurnoi.fr` → « Saisir le score » → 2 – 1 → « Envoyer ».
2. Ouvrir `/tournoi/1` dans un autre onglet et le laisser ouvert.
3. Se déconnecter, `lina@touurnoi.fr` → « Confirmer le score ». Dans l'autre onglet, le tableau se met à jour et Noa passe en finale.
4. `bde@touurnoi.fr` → « Créer un tournoi » → « + Joueurs de démo » → « Lancer le tournoi ».
5. `admin@touurnoi.fr` → « Signalements » → masquer le tournoi « GROS CASH PRIZE 1000€ !!! ».

## Organisation du code

Architecture MVC, comme le projet vu en cours (`Php-archi`) :

```
index.php            point d'entrée unique : session, chargement des classes, routeur
router.php           table des routes (GET/POST) + vérification du jeton CSRF
config.php           constantes (date de la démo, durée de session, nombre de postes…)
helpers.php          fonctions utiles aux vues : e(), url(), dates en français, icônes…
controller/          un contrôleur par partie du site (Tournoi, Rencontre, Organisateur, Admin…)
model/               classes du diagramme UML (Utilisateur, Joueur, Tournoi, Rencontre…) et énumérations
DTO/                 données des formulaires et leurs règles de validation
repository/          lecture et écriture des données (JsonStore = « base de données » en session)
service/             règles métier : génération du tableau, avancement des joueurs, inscriptions
view/                pages HTML (layout, partials, une vue par page) : elles affichent seulement
                     ce que le contrôleur leur passe, sans lire les données ni rien calculer
assets/              CSS, JavaScript, polices, favicon
data/                données fictives en JSON
docs/                maquettes en HTML et captures (maquettes / application)
tests/               tests de bout en bout et comparaison au pixel (Python + Playwright)
outils/              script qui a généré les données de démonstration
```

## Choix techniques

- **PHP sans framework**, dans la continuité du cours : les pages sont construites côté serveur et chaque formulaire est un vrai formulaire HTML. Sans JavaScript, tout marche sauf le bouton « Partager » et la mise à jour automatique.
- **CSS écrit à la main**, dans une seule feuille (`assets/css/style.css`). Les couleurs, tailles et marges des maquettes sont reprises telles quelles et regroupées en variables.
- **JavaScript sans bibliothèque** (`assets/js/app.js`), seulement pour le confort : boutons + et − du score, aperçu de la création, partage du lien, mise à jour en direct, menu mobile.
- **Polices hébergées avec le site** (Unbounded et Manrope), sans appel à Google Fonts.
- **Sécurité** : mots de passe hachés (`password_hash`), jeton CSRF sur chaque formulaire, tout affichage échappé (`e()`), nouvel identifiant de session à la connexion, déconnexion après 30 minutes d'inactivité, contrôle des droits sur chaque action.

## Tests

Avec Python 3, Playwright et Pillow (`pip install playwright pillow && playwright install chromium`), le serveur étant lancé :

```bash
python3 tests/parcours.py    # 25 vérifications sur 5 parcours complets (joueur, organisateur, poules, compte, admin)
python3 tests/captures.py    # capture les maquettes et l'application, puis compare au pixel
```

Résultat de `tests/captures.py` (part des pixels différents sur la hauteur de la maquette) :

| Page | Écart | Explication |
|---|---|---|
| 1. Accueil | 0 % | identique |
| 2. Connexion | 0,11 % | bouton « Comptes de démo » ajouté en haut à droite |
| 3. Tableau de bord | 0,16 % | « Smash du Pixel » au lieu de « Ping-pong » (cohérence des données), icône de déconnexion |
| 4. Page d'un tournoi | 0 % | identique (pied de page ajouté sous la maquette) |
| 5. Création (étape 2) | 0 % | identique |
| 6. Saisie du score | 0,002 % | 6 pixels d'anticrénelage |
| 6. Score envoyé | 0 % | identique |

## Licences

Polices Unbounded et Manrope : SIL Open Font License 1.1 (`assets/fonts/LICENSE-*.txt`).
