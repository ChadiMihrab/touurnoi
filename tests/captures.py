"""Captures des 6 maquettes et des mêmes pages de l'application, puis comparaison au pixel.

Prérequis : pip install playwright pillow && playwright install chromium
Usage : php -S 127.0.0.1:8000 index.php   (dans un autre terminal, à la racine du projet)
        python3 tests/captures.py [http://127.0.0.1:8000]

Les maquettes (docs/maquettes/*.html) sont servies par le même serveur. Chaque page de
l'application est capturée dans l'état montré par la maquette (connecté ou non, score 2–1…).
Résultat : docs/captures/maquettes/*.png, docs/captures/application/*.png et, pour chaque page,
la part de pixels différents sur la hauteur de la maquette.
"""
import sys
from pathlib import Path

from PIL import Image, ImageChops
from playwright.sync_api import sync_playwright

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8000'
RACINE = Path(__file__).resolve().parent.parent
SORTIE = RACINE / 'docs' / 'captures'

# nom, largeur, hauteur, page de l'application, compte connecté, actions avant la capture
PAGES = [
    ('1-accueil', 1280, 1200, '/', None, []),
    ('2-connexion', 1280, 800, '/connexion', None, []),
    ('3-tableau-de-bord', 1280, 900, '/tableau-de-bord', 'noa@touurnoi.fr', []),
    ('4-tournoi', 1280, 960, '/tournoi/1', None, []),
    ('5-creation', 1280, 900, '/organiser', 'bde@touurnoi.fr', [
        ('remplir', '#nom', 'Jeudi soir'), ('choisir', '#jeu', '3'), ('remplir', '#date', '2026-10-22'),
        ('remplir', '#heure', '19:00'), ('remplir', '#lieu', 'Gymnase'), ('remplir', '#ville', 'Paris'),
        ('cliquer', '.actions-creation .btn-primaire')]),
    ('6-score', 390, 844, '/match/5', 'noa@touurnoi.fr', [('cliquer', '[data-plus=score_moi]')]),
    ('6-score-envoye', 390, 844, '/match/5', 'noa@touurnoi.fr', [
        ('cliquer', '[data-plus=score_moi]'), ('cliquer', '[data-envoyer]')]),
]


def capturer(page, chemin_image):
    page.mouse.move(0, 0)  # pas d'effet de survol
    page.evaluate('document.fonts.ready')
    page.wait_for_timeout(150)
    page.screenshot(path=str(chemin_image), full_page=True)


def comparer(nom):
    a = Image.open(SORTIE / 'maquettes' / f'{nom}.png').convert('RGB')
    b = Image.open(SORTIE / 'application' / f'{nom}.png').convert('RGB')
    h, w = min(a.height, b.height), min(a.width, b.width)
    diff = ImageChops.difference(a.crop((0, 0, w, h)), b.crop((0, 0, w, h))).convert('L')
    stricts = sum(diff.point(lambda v: 255 if v > 0 else 0).histogram()[255:])
    return 100 * stricts / (w * h), diff.getbbox()


with sync_playwright() as p:
    navigateur = p.chromium.launch()
    for nom, largeur, hauteur, chemin, compte, actions in PAGES:
        for dossier in ('maquettes', 'application'):
            (SORTIE / dossier).mkdir(parents=True, exist_ok=True)
            contexte = navigateur.new_context(viewport={'width': largeur, 'height': hauteur}, locale='fr-FR')
            page = contexte.new_page()
            if dossier == 'maquettes':
                page.goto(f'{BASE}/docs/maquettes/{nom}.html')
            else:
                if compte:
                    page.goto(BASE + '/connexion')
                    page.fill('input[name=email]', compte)
                    page.fill('input[name=mot_de_passe]', 'touurnoi')
                    page.click('.formulaire-auth button[type=submit]')
                    page.wait_for_load_state('networkidle')
                page.goto(BASE + chemin)
                for action, cible, *valeur in actions:
                    if action == 'remplir':
                        page.fill(cible, valeur[0])
                    elif action == 'choisir':
                        page.select_option(cible, valeur[0])
                    else:
                        page.click(cible)
                        page.wait_for_load_state('networkidle')
            page.wait_for_load_state('networkidle')
            capturer(page, SORTIE / dossier / f'{nom}.png')
            contexte.close()
        part, zone = comparer(nom)
        print(f'{nom:18s} pixels différents : {part:6.3f} %   zone : {zone or "aucune"}')
    navigateur.close()
