#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
preview_builder.py — non-destructive preview for church website improvements.

Creates `preview/` next to the real site. Originals are backed up in
`_backup/<timestamp>/`. No live template is ever touched.

Usage
-----
    python3 preview_builder.py                 # backup + build preview
    python3 preview_builder.py --build-only    # rebuild preview only
    python3 preview_builder.py --backup-only   # backup originals only
    python3 preview_builder.py --restore       # restore latest backup
    python3 preview_builder.py --list          # list generated variants

Extending
---------
To add a variant:
    1. Add its file to the FILES dict under a key like "variants/09-my-idea.php"
    2. Add a card to index_html() (search for "preview-card")
    3. Re-run the script

The preview expects your site served at the project root (e.g. `php -S`).
It uses root-relative URLs for CSS and assets so it works from any depth.
"""

from __future__ import annotations

import argparse
import shutil
import sys
from datetime import datetime
from pathlib import Path
from textwrap import dedent

# ── Configuration ─────────────────────────────────────────────────────────────
PROJECT_ROOT = Path(__file__).resolve().parent
PREVIEW_DIR = PROJECT_ROOT / "preview"
BACKUP_DIR = PROJECT_ROOT / "_backup"

# Files we back up before generating anything (safety net).
ORIGINAL_FILES = [
    "templates/public/accueil.php",
    "templates/public/vie-de-eglise.php",
    "templates/public/qui-sommes-nous.php",
    "templates/public/sections/foi.php",
    "templates/public/sections/horaires.php",
    "templates/public/sections/rendez-vous.php",
    "templates/public/sections/nous-trouver.php",
    "templates/public/sections/bapteme.php",
    "templates/public/sections/blog.php",
    "templates/public/sections/dons.php",
    "templates/public/connexion.php",
    "templates/public/inscription.php",
    "templates/public/mot-de-passe-oublie.php",
    "templates/public/nouveau-mot-de-passe.php",
    "page-publique.php",
]


def phpc(content: str) -> str:
    """Normalize a raw PHP template: dedent, drop leading newline."""
    return dedent(content).lstrip("\n")


# ── Generated files ───────────────────────────────────────────────────────────
FILES: dict[str, str] = {}

# ── Shared preview plumbing ───────────────────────────────────────────────────
FILES["_bootstrap.php"] = phpc(r"""
    <?php
    // Preview bootstrap: loads your real helpers/config so preview pages
    // can call e(), asset(), etc. Falls back to safe defaults if not found.
    // Adjust $bootstrap below if your project layout differs.
    $bootstrap = dirname(__DIR__) . '/bootstrap.php';
    if (file_exists($bootstrap)) {
        require_once $bootstrap;
    }

    // ── Fallbacks ────────────────────────────────────────────────────────────
    if (!function_exists('e')) {
        function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
    }
    if (!function_exists('asset')) {
        function asset($p) { return '/assets/' . ltrim($p, '/'); }
    }
    if (!function_exists('champ_csrf')) {
        function champ_csrf() { return '<input type="hidden" name="_csrf" value="preview">'; }
    }
    if (!function_exists('date_longue')) {
        function date_longue($date, $ucfirst = false) {
            $d = new DateTimeImmutable($date);
            $mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
            $jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
            $txt = $jours[(int) $d->format('w')] . ' ' . (int) $d->format('j') . ' ' . $mois[(int) $d->format('n') - 1];
            return $ucfirst ? ucfirst($txt) : $txt;
        }
    }
    if (!function_exists('heure_courte')) {
        function heure_courte($h) { return $h; }
    }
    // Config values (safe defaults if config/app.php not loaded)
    $GLOBALS['__preview_eglise'] = $GLOBALS['__preview_eglise'] ?? [
        'nom_officiel'        => 'Église de Réveil Beauvais',
        'adresse'             => '30-32 rue Bossuet',
        'code_postal_ville'   => '60000 Beauvais',
        'email_donnees'       => 'eglisereveilbeauvais@gmail.com',
        'telephone'           => '—',
    ];
""")

FILES["_header.php"] = phpc(r"""
    <?php
    // Opens the HTML document with the preview banner.
    // Caller sets: $preview_titre, $preview_description, optionally $preview_back.
    $titre = $preview_titre ?? 'Aperçu';
    $desc  = $preview_description ?? '';
    $back  = $preview_back ?? null;
    ?>
    <!doctype html>
    <html lang="fr">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= e($titre) ?> — Aperçu</title>
      <link rel="stylesheet" href="/assets/style.css">
      <link rel="stylesheet" href="/preview/assets/preview.css">
    </head>
    <body>
    <div class="preview-banner" role="note">
      <div class="preview-banner-inner">
        <strong>Aperçu · <?= e($titre) ?></strong>
        <?php if ($desc): ?><span class="preview-desc"><?= e($desc) ?></span><?php endif; ?>
        <?php if ($back): ?><a href="<?= e($back) ?>">← Retour</a><?php endif; ?>
        <a href="/preview/">← Tous les aperçus</a>
        <a href="/">← Site réel</a>
      </div>
    </div>
""")

FILES["_footer.php"] = phpc(r"""
    </body>
    </html>
""")

# ── Preview-only CSS (extends your base styles) ───────────────────────────────
FILES["assets/preview.css"] = phpc(r"""
    /* Preview-only additions. Does not override your base styles. */

    /* Preview banner */
    .preview-banner {
      background: #1a1a2e;
      color: #fff;
      padding: .75rem 1rem;
      position: sticky;
      top: 0;
      z-index: 1000;
      font-size: .9rem;
    }
    .preview-banner-inner {
      max-width: 1100px;
      margin: 0 auto;
      display: flex;
      gap: 1rem;
      align-items: center;
      flex-wrap: wrap;
    }
    .preview-banner a { color: #ffd166; margin-left: auto; }
    .preview-banner a + a { margin-left: .5rem; }
    .preview-desc { opacity: .8; font-weight: normal; }

    /* Compact weekly strip (variant 01) */
    .week-strip {
      list-style: none; padding: 0; margin: 1rem 0;
      display: grid; gap: .5rem;
    }
    .week-strip li {
      display: grid;
      grid-template-columns: 4.5rem 1fr auto;
      gap: .75rem; align-items: baseline;
      padding: .75rem 1rem;
      background: #fff;
      border: 1px solid rgba(0,0,0,.08);
      border-radius: .5rem;
    }
    .week-day { font-weight: 700; color: #2c3e7a; }
    .week-title { font-weight: 500; }
    .week-hour { color: #555; font-variant-numeric: tabular-nums; }

    /* Slim find-us band (variant 01) */
    .find-strip {
      display: flex; gap: 1rem; align-items: center;
      justify-content: space-between; flex-wrap: wrap;
      margin: 1rem 0;
    }
    .socials-inline { opacity: .75; font-size: .95rem; }

    /* Collapsible convictions (variant 02) */
    .convictions details {
      border: 1px solid rgba(0,0,0,.1);
      border-radius: .5rem;
      padding: .75rem 1rem;
      margin-bottom: .5rem;
      background: #fff;
    }
    .convictions details[open] { background: #fafafa; }
    .convictions summary {
      cursor: pointer; font-weight: 600;
      list-style: none;
      display: flex; gap: .75rem; align-items: baseline;
    }
    .convictions summary::-webkit-details-marker { display: none; }
    .convictions summary::before {
      content: "▸"; color: #2c3e7a;
      transition: transform .15s ease; display: inline-block;
    }
    .convictions details[open] summary::before { transform: rotate(90deg); }
    .convictions summary .numero {
      display: inline-block; min-width: 1.75rem; color: #2c3e7a;
    }

    /* Sticky sub-nav (variant 08) */
    .subnav {
      position: sticky;
      top: 3.5rem; /* below preview banner */
      background: #fff;
      border-bottom: 1px solid rgba(0,0,0,.08);
      padding: .5rem 0;
      z-index: 50;
    }
    .subnav ul {
      list-style: none; margin: 0; padding: 0;
      display: flex; gap: 1rem;
      max-width: 1100px; margin: 0 auto;
      overflow-x: auto;
    }
    .subnav a {
      text-decoration: none; white-space: nowrap;
      padding: .35rem .75rem; border-radius: .35rem;
    }
    .subnav a:hover { background: rgba(0,0,0,.05); }
    .subnav a.active { background: #2c3e7a; color: #fff; }

    /* Form a11y demo (variant 06) */
    .erreur-champ {
      color: #b00020; font-size: .9rem; margin: .25rem 0 0;
    }
    .erreur-champ::before { content: "⚠ "; }
    .champ.en-erreur input { border-color: #b00020; }
    .champ .aide {
      font-size: .85rem; color: #666; margin: .25rem 0 0;
    }

    /* Smooth anchors + offset for sticky headers */
    html { scroll-behavior: smooth; }
    section[id] { scroll-margin-top: 5rem; }
""")

# ── Shared data: single source of truth for the weekly rhythm ─────────────────
FILES["variants/_shared/rendez-vous-hebdo.php"] = phpc(r"""
    <?php
    // SINGLE SOURCE OF TRUTH for the weekly rhythm.
    // Both `Horaires` and `Prochains rendez-vous` read from this.
    // When applying to production, move this file to config/rendez-vous.php.
    //
    // Notice how the Monday entry fixes the contradiction between the
    // original horaires.php (which listed a 13-Dec-2026 special event
    // inline) and rendez-vous.php (which labelled it "Lun." with a
    // "1er vendredi du mois" detail). Special events now live in the
    // calendar, not here.

    return [
        [
            'jour'   => 'Ven.',
            'titre'  => 'Rencontre de prière',
            'heure'  => '19h30',
            'detail' => 'Chaque vendredi',
        ],
        [
            'jour'   => 'Dim.',
            'titre'  => 'Culte',
            'heure'  => '10h',
            'detail' => 'Louange, prédication et communion fraternelle',
        ],
        [
            'jour'   => 'Lun.',
            'titre'  => 'Rencontre des sœurs',
            'heure'  => '19h30',
            'detail' => '1er lundi du mois',
        ],
    ];
""")

# ── Variant 01: slim homepage (3 blocks instead of 5) ─────────────────────────
FILES["variants/01-home-slim.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $rendez_vous = require __DIR__ . '/_shared/rendez-vous-hebdo.php';
    $eglise = $GLOBALS['__preview_eglise'];

    $preview_titre = 'Accueil compact';
    $preview_description = '3 blocs au lieu de 5 — blog et newsletter deviennent des liens.';
    require __DIR__ . '/../_header.php';
    ?>
    <main>
      <!-- 1. HERO (2 CTAs, verse kept) -->
      <section id="accueil" class="hero">
        <div class="wrap">
          <div>
            <img class="hero-logo" src="<?= e(asset('img/logo-eglise.png')) ?>"
                 alt="Église de Réveil Beauvais" width="720" height="308">
            <h1>Église évangélique à Beauvais</h1>
            <p class="welcome">Bienvenue chez toi !</p>
            <div class="cta">
              <a class="btn btn-main" href="#semaine">Nos rendez-vous</a>
              <a class="btn btn-ghost" href="#venir">Nous trouver</a>
            </div>
          </div>
          <div class="verse">
            <p class="verse-titre">Verset du jour</p>
            <blockquote>« Ta parole est une lampe à mes pieds, et une lumière sur mon sentier. »</blockquote>
            <cite>Psaume 119:105</cite>
          </div>
        </div>
      </section>

      <!-- 2. THIS WEEK (compact strip, one line per meeting) -->
      <section id="semaine" class="sec">
        <div class="wrap">
          <p class="eyebrow">Chaque semaine</p>
          <h2>Nos rendez-vous</h2>
          <ul class="week-strip">
            <?php foreach ($rendez_vous as $r): ?>
              <li>
                <span class="week-day"><?= e($r['jour']) ?></span>
                <span class="week-title"><?= e($r['titre']) ?></span>
                <span class="week-hour"><?= e($r['heure']) ?> · <?= e($r['detail']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <p class="autres-articles">
            <a href="/vie-de-l-eglise#horaires">Tous les rendez-vous</a>
            · <a href="/blog">Derniers articles du blog</a>
          </p>
        </div>
      </section>

      <!-- 3. FIND US (slim band) -->
      <section id="venir" class="sec alt">
        <div class="wrap">
          <h2>Nous trouver</h2>
          <div class="find-strip">
            <p>
              <strong><?= e($eglise['adresse']) ?>, <?= e($eglise['code_postal_ville']) ?></strong><br>
              <a href="mailto:<?= e($eglise['email_donnees']) ?>"><?= e($eglise['email_donnees']) ?></a>
            </p>
            <a class="btn btn-main"
               href="https://www.google.com/maps/search/?api=1&amp;query=30+rue+Bossuet+60000+Beauvais"
               target="_blank" rel="noopener">Ouvrir dans Google Maps</a>
          </div>
          <p class="socials-inline">
            <a href="https://www.instagram.com/eglisedereveil/" target="_blank" rel="noopener">Instagram</a>
            · <a href="https://www.facebook.com/share/1MBtNjvK6z/" target="_blank" rel="noopener">Facebook</a>
          </p>
        </div>
      </section>
    </main>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Variant 02: collapsible "Ce que nous croyons" ─────────────────────────────
FILES["variants/02-foi-collapsible.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $preview_titre = '« Ce que nous croyons » repliable';
    $preview_description = '7 convictions en <details> natifs — pas de JavaScript.';
    require __DIR__ . '/../_header.php';

    // Same texts as foi.php, but rendered as collapsible sections.
    $convictions = [
        ['La Bible, Parole de Dieu', 'Nous croyons que la Bible est la Parole inspirée de Dieu. Elle nous révèle son caractère, son plan pour l\'humanité et sa volonté pour nos vies. Elle constitue le fondement de notre foi et guide notre manière de vivre.', '2 Timothée 3:16-17 · Psaume 119:105'],
        ['Dieu et Jésus-Christ', 'Nous croyons en un seul Dieu, Père, Fils et Saint-Esprit. Nous croyons que Jésus-Christ est le Fils de Dieu, qu\'il est mort pour nos péchés, qu\'il est ressuscité et qu\'il est le Seigneur et le Sauveur de tous ceux qui placent leur confiance en lui.', 'Matthieu 28:19 · Jean 3:16 · 1 Corinthiens 15:3-4'],
        ['Le salut par la grâce', 'Nous croyons que le salut est un don de Dieu, reçu par la grâce au moyen de la foi en Jésus-Christ. Nous ne pouvons pas gagner le salut par nos propres mérites : nous sommes appelés à nous tourner vers Dieu, à placer notre confiance en Jésus et à accueillir la vie nouvelle qu\'il nous offre.', 'Éphésiens 2:8-10 · Romains 10:9-10'],
        ['Le Saint-Esprit', 'Nous croyons au Saint-Esprit, qui agit dans le cœur des croyants, les conduit dans la vérité, les aide à grandir spirituellement et les rend capables de servir Dieu et leur prochain.', 'Jean 14:26 · Galates 5:22-23'],
        ['L\'Église, une famille spirituelle', 'Nous croyons que l\'Église est une communauté de personnes réunies autour de Jésus-Christ pour adorer Dieu, étudier sa Parole, prier, s\'encourager mutuellement et servir ensemble. Chacun est appelé à trouver sa place et à contribuer à la vie de la communauté.', 'Actes 2:42-47 · 1 Corinthiens 12:12-27'],
        ['L\'amour du prochain et la mission', 'Nous croyons que notre foi est appelée à se manifester concrètement par l\'amour, la compassion, le pardon et le service. Nous souhaitons partager la bonne nouvelle de Jésus-Christ et témoigner de l\'amour de Dieu auprès de tous, sans distinction.', 'Matthieu 22:37-39 · Matthieu 28:19-20'],
        ['L\'espérance en Jésus-Christ', 'Nous croyons que Jésus-Christ reviendra et que Dieu accomplira pleinement son œuvre. Cette espérance nous encourage à vivre dans la foi, à persévérer dans l\'amour et à servir fidèlement Dieu aujourd\'hui.', 'Jean 14:1-3 · Apocalypse 21:1-4'],
    ];
    ?>
    <section id="foi" class="sec">
      <div class="wrap">
        <p class="eyebrow">Notre foi · Nos convictions</p>
        <h2>Ce que nous croyons</h2>
        <p class="lead lead-fort">Une foi fondée sur la Parole de Dieu, centrée sur Jésus-Christ.</p>

        <div class="intro-foi">
          <p>Nous croyons que la foi chrétienne est bien plus qu'une tradition ou une religion : c'est une relation vivante avec Dieu, rendue possible par Jésus-Christ.</p>
          <p>Notre foi s'appuie sur la Bible, que nous reconnaissons comme la référence fondamentale pour notre foi, notre enseignement et notre manière de vivre.</p>
        </div>

        <div class="convictions">
          <?php foreach ($convictions as $n => [$titre, $texte, $refs]): ?>
            <details <?= $n === 0 ? 'open' : '' ?>>
              <summary>
                <span class="numero"><?= $n + 1 ?></span>
                <span><?= e($titre) ?></span>
              </summary>
              <p><?= e($texte) ?></p>
              <p class="references"><?= e($refs) ?></p>
            </details>
          <?php endforeach; ?>
        </div>

        <div class="ensemble" style="margin-top:2rem">
          <h3>Une foi à vivre ensemble</h3>
          <p>Nous ne prétendons pas être parfaits. Nous sommes une communauté en chemin, désireuse de mieux connaître Dieu, de grandir dans sa Parole et de refléter l'amour de Jésus-Christ dans notre quotidien.</p>
          <blockquote>« Ta parole est une lampe à mes pieds, et une lumière sur mon sentier. » <cite>Psaume 119:105</cite></blockquote>
        </div>
      </div>
    </section>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Variant 03a: horaires reads from shared data ──────────────────────────────
FILES["variants/03-calendar-horaires.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $rendez_vous = require __DIR__ . '/_shared/rendez-vous-hebdo.php';
    $preview_titre = 'Horaires — source unique';
    $preview_description = 'Cette section lit depuis _shared/rendez-vous-hebdo.php.';
    require __DIR__ . '/../_header.php';
    ?>
    <section id="horaires" class="sec">
      <div class="wrap">
        <p class="eyebrow">Chaque semaine</p>
        <h2>Nos rendez-vous</h2>
        <div class="times">
          <?php foreach ($rendez_vous as $r): ?>
            <div class="time">
              <div class="hour"><?= e($r['heure']) ?></div>
              <div class="day"><?= e($r['jour']) ?> · <?= e($r['titre']) ?></div>
              <div class="what"><?= e($r['detail']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="aide" style="margin-top:1rem">
          ✅ Fini le « Service de Noël » codé en dur : les événements ponctuels
          vivent dans le calendrier, pas ici.
        </p>
      </div>
    </section>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Variant 03b: rendez-vous reads from shared data ───────────────────────────
FILES["variants/03-calendar-rendezvous.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $rendez_vous = require __DIR__ . '/_shared/rendez-vous-hebdo.php';
    $preview_titre = 'Prochains rendez-vous — source unique';
    $preview_description = 'Cette section lit depuis _shared/rendez-vous-hebdo.php.';
    require __DIR__ . '/../_header.php';
    ?>
    <section id="evenements" class="sec alt">
      <div class="wrap">
        <p class="eyebrow">À venir</p>
        <h2>Prochains rendez-vous</h2>
        <div class="events">
          <?php foreach ($rendez_vous as $r): ?>
            <div class="ev ev-semaine">
              <div class="date"><b><?= e($r['jour']) ?></b><span>Chaque semaine</span></div>
              <div>
                <h3><?= e($r['titre']) ?></h3>
                <p><?= e($r['heure']) ?> · <?= e($r['detail']) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="aide" style="margin-top:1rem">
          ✅ Fini le « Lun. · Rencontre des soeurs · 1er vendredi du mois »
          contradictoire. Une seule vérité, deux vues.
        </p>
      </div>
    </section>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Variant 04: nous-trouver reads from config ────────────────────────────────
FILES["variants/04-nous-trouver-config.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $eglise = $GLOBALS['__preview_eglise'];
    $preview_titre = '« Nous trouver » piloté par la config';
    $preview_description = 'Adresse, email, réseaux lus depuis config/app.php.';
    require __DIR__ . '/../_header.php';
    ?>
    <section id="venir" class="sec">
      <div class="wrap">
        <h2>Nous trouver</h2>
        <div class="visit">
          <div class="panel">
            <h3>Adresse</h3>
            <p class="addr"><?= e($eglise['adresse']) ?><br><?= e($eglise['code_postal_ville']) ?></p>
            <p class="lead">Oise, France</p>
            <a class="btn btn-main"
               href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($eglise['adresse'] . ' ' . $eglise['code_postal_ville']) ?>"
               target="_blank" rel="noopener">Ouvrir dans Google Maps</a>
          </div>
          <div class="panel">
            <h3>Contact</h3>
            <dl class="contact-list">
              <dt>E-mail</dt>
              <dd><a href="mailto:<?= e($eglise['email_donnees']) ?>"><?= e($eglise['email_donnees']) ?></a></dd>
            </dl>
            <div class="socials">
              <a href="https://www.instagram.com/eglisedereveil/" target="_blank" rel="noopener">Instagram · @eglisedereveil</a>
              <a href="https://www.facebook.com/share/1MBtNjvK6z/" target="_blank" rel="noopener">Facebook · Eglise de Réveil Beauvais</a>
            </div>
          </div>
        </div>
        <p class="aide" style="margin-top:1rem">
          ✅ Changez l'adresse dans <code>config/app.php</code> et mettez à jour
          <code>confidentialite.php</code>, <code>mentions-legales.php</code>
          <em>et</em> cette section d'un seul coup.
        </p>
      </div>
    </section>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Variant 05: bapteme uses a real contact route ─────────────────────────────
FILES["variants/05-bapteme-contact.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $preview_titre = 'Baptême — vrai lien de contact';
    $preview_description = 'Le bouton « Nous contacter » pointe vers /contact, pas /#venir.';
    require __DIR__ . '/../_header.php';
    ?>
    <section id="bapteme" class="sec">
      <div class="wrap">
        <h2>Le baptême</h2>
        <div class="bapt">
          <div>
            <p>Vous souhaitez vous faire baptiser, ou simplement mieux comprendre ce qu'est le baptême ?</p>
            <p>Quelle que soit votre question, n'hésitez pas à nous contacter. Nous serons heureux d'en parler avec vous.</p>
          </div>
          <div class="panel">
            <h3>Une question sur le baptême ?</h3>
            <p class="lead">Écrivez-nous ou venez nous voir après le culte du dimanche.</p>
            <a class="btn btn-main" href="/contact">Nous contacter</a>
          </div>
        </div>
        <p class="aide" style="margin-top:1rem">
          ✅ Avant : <code>/#venir</code> — renvoyait vers l'accueil depuis toute autre page.
          <br>Après : <code>/contact</code> — marche depuis n'importe où.
          <br><em>(En prod, créez la route /contact ou utilisez <code>/vie-de-l-eglise#venir</code>.)</em>
        </p>
      </div>
    </section>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Variant 06: accessible form ───────────────────────────────────────────────
FILES["variants/06-forms-a11y.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $preview_titre = 'Formulaires accessibles';
    $preview_description = 'aria-describedby, aria-invalid, erreurs lisibles.';
    require __DIR__ . '/../_header.php';

    // Simulate a form submission with errors for the demo.
    $erreur  = 'Email ou mot de passe incorrect.';
    $email   = 'marie@exemple.fr';
    $rester  = true;
    ?>
    <section class="sec">
      <div class="wrap" style="max-width:520px">
        <h2>Connexion (démo accessibilité)</h2>

        <form method="post" class="formulaire" novalidate>
          <?= champ_csrf() ?>

          <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>

          <div class="champ en-erreur">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= e($email) ?>"
                   autocomplete="email"
                   aria-required="true"
                   aria-invalid="true"
                   aria-describedby="email-aide email-erreur">
            <p class="aide" id="email-aide">Celui de votre compte.</p>
            <p class="erreur-champ" id="email-erreur" role="alert">
              Erreur : cet email n'est pas reconnu.
            </p>
          </div>

          <div class="champ en-erreur">
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe"
                   autocomplete="current-password"
                   aria-required="true"
                   aria-invalid="true"
                   aria-describedby="mdp-aide mdp-erreur">
            <p class="aide" id="mdp-aide">8 caractères minimum.</p>
            <p class="erreur-champ" id="mdp-erreur" role="alert">
              Erreur : mot de passe incorrect.
            </p>
            <a class="lien-oubli" href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
          </div>

          <label class="case">
            <input type="checkbox" name="rester_connecte" value="1"<?= $rester ? ' checked' : '' ?>>
            Rester connecté
          </label>

          <button class="bouton bouton-large">Se connecter</button>
        </form>

        <p class="aide" style="margin-top:1.5rem">
          ✅ <code>aria-invalid="true"</code> sur les champs en erreur.<br>
          ✅ <code>aria-describedby</code> lie chaque champ à son aide <em>et</em> à son erreur.<br>
          ✅ L'erreur commence par le mot « Erreur : » — lisible même sans couleur.<br>
          ✅ <code>role="alert"</code> pour annonce immédiate par lecteur d'écran.
        </p>
      </div>
    </section>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Variant 08: sticky sub-nav demo ───────────────────────────────────────────
FILES["variants/08-sticky-subnav.php"] = phpc(r"""
    <?php
    require __DIR__ . '/../_bootstrap.php';
    $preview_titre = 'Sous-navigation collante';
    $preview_description = 'Ancres rapides en haut de « Vie de l\'église ».';
    require __DIR__ . '/../_header.php';
    ?>
    <nav class="subnav" aria-label="Sections de la page">
      <div class="wrap">
        <ul>
          <li><a href="#horaires" class="active">Horaires</a></li>
          <li><a href="#activites">Activités</a></li>
          <li><a href="#enfants">Enfants</a></li>
          <li><a href="#bapteme">Baptême</a></li>
        </ul>
      </div>
    </nav>

    <section id="horaires" class="sec">
      <div class="wrap"><h2>Horaires</h2><p>Contenu factice pour tester l'ancre. Faites défiler.</p></div>
    </section>
    <section id="activites" class="sec alt" style="min-height:60vh">
      <div class="wrap"><h2>Activités</h2><p>Contenu factice.</p></div>
    </section>
    <section id="enfants" class="sec" style="min-height:60vh">
      <div class="wrap"><h2>Enfants</h2><p>Contenu factice.</p></div>
    </section>
    <section id="bapteme" class="sec alt" style="min-height:60vh">
      <div class="wrap"><h2>Baptême</h2><p>Contenu factice.</p>
        <p class="aide">✅ La barre reste collée en haut. Cliquez sur une ancre : la section visée ne se cache pas sous le bandeau (merci <code>scroll-margin-top</code>).</p>
      </div>
    </section>
    <?php require __DIR__ . '/../_footer.php'; ?>
""")

# ── Hub page ──────────────────────────────────────────────────────────────────
FILES["index.php"] = phpc(r"""
    <!doctype html>
    <html lang="fr">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Aperçus — Église de Réveil Beauvais</title>
      <link rel="stylesheet" href="/assets/style.css">
      <link rel="stylesheet" href="/preview/assets/preview.css">
      <style>
        .preview-list { max-width: 820px; margin: 2rem auto; padding: 0 1rem; }
        .preview-card {
          display: block; padding: 1rem 1.25rem; margin-bottom: .75rem;
          background: #fff; border: 1px solid rgba(0,0,0,.08);
          border-radius: .5rem; text-decoration: none; color: inherit;
          transition: border-color .15s ease, transform .15s ease;
        }
        .preview-card:hover { border-color: #2c3e7a; transform: translateY(-1px); }
        .preview-card h2 { margin: 0 0 .25rem; font-size: 1.1rem; }
        .preview-card p  { margin: 0; color: #555; font-size: .95rem; }
        .preview-card .why { margin-top: .5rem; font-size: .85rem; color: #2c3e7a; }
        .preview-card.info { cursor: default; background: #fff8e1; }
      </style>
    </head>
    <body>
    <div class="preview-banner" role="note">
      <div class="preview-banner-inner">
        <strong>Aperçus</strong>
        <span class="preview-desc">Tester chaque amélioration sans toucher au site réel</span>
        <a href="/">← Site réel</a>
      </div>
    </div>
    <main class="preview-list">
      <h1>Aperçus des améliorations</h1>
      <p>Chaque carte ouvre une page de test isolée. Rien ici n'affecte le site réel.</p>

      <a class="preview-card" href="/preview/variants/01-home-slim.php">
        <h2>1. Accueil compact</h2>
        <p>Hero + semaine + nous trouver — 3 blocs au lieu de 5.</p>
        <p class="why">Gain : moins de scroll, blog et newsletter deviennent des liens.</p>
      </a>

      <a class="preview-card" href="/preview/variants/02-foi-collapsible.php">
        <h2>2. « Ce que nous croyons » repliable</h2>
        <p>Les 7 convictions en <code>&lt;details&gt;</code> natifs.</p>
        <p class="why">Gain : page « Qui sommes-nous » deux fois plus courte, sans JS.</p>
      </a>

      <a class="preview-card" href="/preview/variants/03-calendar-horaires.php">
        <h2>3a. Rendez-vous — source unique (Horaires)</h2>
        <p>La section « Horaires » lit depuis un seul fichier de données.</p>
        <p class="why">Gain : une seule vérité pour la semaine.</p>
      </a>

      <a class="preview-card" href="/preview/variants/03-calendar-rendezvous.php">
        <h2>3b. Rendez-vous — source unique (Accueil)</h2>
        <p>La section « Prochains rendez-vous » lit depuis le même fichier.</p>
        <p class="why">Gain : fini le Vendredi/Lundi contradictoire.</p>
      </a>

      <a class="preview-card" href="/preview/variants/04-nous-trouver-config.php">
        <h2>4. « Nous trouver » piloté par la config</h2>
        <p>Adresse, email, réseaux lus depuis <code>config/app.php</code>.</p>
        <p class="why">Gain : une seule adresse à mettre à jour.</p>
      </a>

      <a class="preview-card" href="/preview/variants/05-bapteme-contact.php">
        <h2>5. Baptême — vrai lien de contact</h2>
        <p>Le bouton « Nous contacter » pointe vers <code>/contact</code>.</p>
        <p class="why">Gain : le bouton marche depuis n'importe quelle page.</p>
      </a>

      <a class="preview-card" href="/preview/variants/06-forms-a11y.php">
        <h2>6. Formulaires accessibles</h2>
        <p><code>aria-describedby</code>, <code>aria-invalid</code>, erreurs lisibles.</p>
        <p class="why">Gain : utilisable par les lecteurs d'écran, plus clair pour tous.</p>
      </a>

      <a class="preview-card" href="/preview/variants/08-sticky-subnav.php">
        <h2>8. Sous-navigation collante</h2>
        <p>Ancres rapides en haut de « Vie de l'église ».</p>
        <p class="why">Gain : navigation d'une page longue sans remonter.</p>
      </a>

      <div class="preview-card info">
        <h2>7. Bandeau des dons — périmètre</h2>
        <p>Ne pas afficher le bandeau des dons sur les pages légales et les formulaires.</p>
        <p class="why">
          Ce n'est pas une page de test : c'est une règle dans
          <code>page-publique.php</code>. Excluez
          <code>connexion</code>, <code>inscription</code>,
          <code>mot-de-passe-oublie</code>, <code>nouveau-mot-de-passe</code>,
          <code>confidentialite</code>, <code>mentions-legales</code>.
          Ajoutez un petit lien « Soutenir » dans le pied de page pour ces pages.
        </p>
      </div>
    </main>
    </body>
    </html>
""")

# # ── README ────────────────────────────────────────────────────────────────────
# FILES["README.md"] = phpc(r"""
#     # Preview des améliorations

#     Ce dossier est **généré** par `preview_builder.py`. Ne le modifiez pas à la
#     main : relancez le script.

#     ## Voir les aperçus

#     Depuis la racine du projet :

#     ```bash
#     php -S localhost:8000
#     # ouvrir http://localhost:8000/preview/
