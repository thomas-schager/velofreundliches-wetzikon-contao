<?php

declare(strict_types=1);

// ============================================================
// Palette legend labels for custom Velo content elements
// (field labels themselves are set inline via 'label' => [...] in contao/dca/tl_content.php;
// legend/fieldset group titles can only be set via $GLOBALS['TL_LANG'], not inline)
// ============================================================

// ============================================================
// Element type labels (shown in the "new content element" picker)
// ============================================================

$GLOBALS['TL_LANG']['CTE']['velo_404'] = [
    'Velo: Seite nicht gefunden (404)',
    'Statischer Inhalt der 404-Fehlerseite, keine Felder.',
];

$GLOBALS['TL_LANG']['CTE']['velo_park_test'] = [
    'Velo: Parkplatztest',
    'Testbericht zu einem Veloparkplatz: Lead, Besonderheiten, Karte, Erklärung.',
];

$GLOBALS['TL_LANG']['CTE']['velo_feature_photo'] = [
    'Velo: Foto mit Bildunterschrift',
    'Einzelfoto ohne Karten-Rahmen, mit Bildunterschrift (Eyebrow + Text), klickbar für Lightbox.',
];

$GLOBALS['TL_LANG']['CTE']['velo_gallery'] = [
    'Velo: Foto-Galerie',
    'Hauptfoto + Thumbnail-Leiste, mit Lightbox zum Vergrössern.',
];

$GLOBALS['TL_LANG']['CTE']['velo_melde'] = [
    'Velo: Meldekarte',
    'Eingebettete Vorschau einer VeloMelder-Meldekarte, mit Link zur vollen Karte.',
];

$GLOBALS['TL_LANG']['CTE']['velo_hero'] = [
    'Velo: Hero auf Startseite',
    'Grosser Seiteneinstieg: H1, Lead-Text, Statistiken, Haupt-Button.',
];

$GLOBALS['TL_LANG']['CTE']['velo_news_showcase'] = [
    'Velo: News-Showcase',
    'Grosse, vollständige Vorschau eines einzelnen News-Artikels.',
];

$GLOBALS['TL_LANG']['CTE']['velo_lead'] = [
    'Velo: Lead-Text',
    'Überschrift mit Lead-Text-Absatz darunter, z.B. als Seiteneinstieg.',
];

$GLOBALS['TL_LANG']['CTE']['velo_signup'] = [
    'Velo: Werde Unterstützer:in',
    'Statische Anmeldesektion für Unterstützer:innen (E-Mail + Sicherheitsfrage), fixe Texte.',
];

$GLOBALS['TL_LANG']['tl_content']['content_legend'] = 'Textinhalt';
$GLOBALS['TL_LANG']['tl_content']['showcase_legend'] = 'Anzeigeoptionen';
$GLOBALS['TL_LANG']['tl_content']['images_legend'] = 'Bilder';
$GLOBALS['TL_LANG']['tl_content']['hero_legend'] = 'Texte';
// Shared with velo_join's own buttons fieldset -- "Call to Action" fits there just as well.
$GLOBALS['TL_LANG']['tl_content']['buttons_legend'] = 'Call to Action';
$GLOBALS['TL_LANG']['tl_content']['highlights_legend'] = 'Highlights';
$GLOBALS['TL_LANG']['tl_content']['explanation_legend'] = 'Textliche Beschreibung';
$GLOBALS['TL_LANG']['tl_content']['note_legend'] = 'Note';
$GLOBALS['TL_LANG']['tl_content']['criteria_legend'] = 'Kriterien';
$GLOBALS['TL_LANG']['tl_content']['map_legend'] = 'Karte';
$GLOBALS['TL_LANG']['tl_content']['melde_legend'] = 'Details';
$GLOBALS['TL_LANG']['tl_content']['lead_legend'] = 'Lead-Text';
$GLOBALS['TL_LANG']['tl_content']['steps_legend'] = 'Schritte';
$GLOBALS['TL_LANG']['tl_content']['levels_legend'] = 'Level-Karten';
