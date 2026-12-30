<?php

declare(strict_types=1);

// ============================================================
// Native "Bild hinzufügen" (addImage) default image size
// ============================================================

// Shared across every native content element that offers image insertion (text, image,
// accordionSingle, ...) -- editors leaving the size dropdown on "Automatisch"/blank previously
// shipped the uploaded original untouched (found on an actual news article's inline image,
// 2026-11-27: a plain <img> at its full 1280x720 upload size, no compression at all). Defaults
// new rows to the project's own "Inhaltsbild (AVIF/WebP)" tl_image_size preset (downsized,
// AVIF/WebP ahead of the original format) instead -- an editor can still pick a different size
// or "Automatisch" deliberately, same as any other Contao default. Custom velo_* elements never
// expose this field (each handles its own image sizing in PHP, e.g. VeloHeroController), so
// this only ever reaches genuinely native usage.
//
// Must be the full [width, height, sizeId] array, not a bare sizeId string -- found 2026-12-30
// while investigating why a test page's inserted image still ended up with no size at all
// despite this default already being in place since 2026-11-27. DC_Table::edit() only
// serialize()s this default when it's already a PHP array (see its "is_array($default) ?
// serialize($default) : $default" line, drivers/DC_Table.php); a bare string like the '3' this
// used to be is handed to the ImageSize widget as-is, which then does "if (!is_array($this->
// varValue)) { $this->varValue = array($this->varValue); }" -- turning '3' into ['3'], a
// *1-element* array. The widget reads the sizeId to pre-select from index [2] of that array,
// which doesn't exist on a 1-element array, so the dropdown actually renders on its blank
// "Automatisch" option, not on "Inhaltsbild (AVIF/WebP)" -- an editor who never touches that
// field still saves whatever that blank option's value is (empty), i.e. exactly the original
// bug this default was meant to prevent. A real 3-element array here lets DC_Table serialize()
// it the same way a saved record already stores it, so the widget's $this->varValue[2] lookup
// actually finds '3' and pre-selects the right option.
$GLOBALS['TL_DCA']['tl_content']['fields']['size']['default'] = array('', '', '3');

// ============================================================
// Palettes for custom Velo content elements
// ============================================================

// Fully static -- fixed copy, no backend fields at all (see Velo404Controller/velo_404.html.twig).
$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_404'] =
    '{type_legend},type;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_hero'] =
    '{type_legend},type;'.
    '{hero_legend},velo_eyebrow,velo_hero_title,velo_lead;'.
    '{buttons_legend},velo_btn_primary_label,velo_btn_primary_page;'.
    '{stats_legend},velo_stats;'.
    '{image_legend:hide},addImage;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_melde'] =
    '{type_legend},type;'.
    '{melde_legend},velo_eyebrow,headline,text,velo_btn_label,velo_btn_icon,velo_melde_card,velo_melde_origin_info;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_lead'] =
    '{type_legend},type,headline;'.
    '{lead_legend},velo_lead;'.
    '{invisible_legend:hide},invisible,start,stop';

// velo_news_mode drives whether velo_news_item (which specific article) is shown at all --
// "manual" needs it, "latest" resolves the article itself at render time, nothing to pick.
$GLOBALS['TL_DCA']['tl_content']['palettes']['__selector__'][] = 'velo_news_mode';
$GLOBALS['TL_DCA']['tl_content']['subpalettes']['velo_news_mode_manual'] = 'velo_news_item';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_news_showcase'] =
    '{type_legend},type;'.
    '{showcase_legend},velo_news_mode;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_steps'] =
    '{type_legend},type;'.
    '{section_legend},velo_section_eyebrow,velo_section_heading;'.
    '{steps_legend},velo_steps;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_levels'] =
    '{type_legend},type;'.
    '{section_legend},velo_section_eyebrow,velo_section_heading,velo_section_lead;'.
    '{levels_legend},velo_levels;'.
    '{invisible_legend:hide},invisible,start,stop';

// Prototyped in /tmp as "Variante A4" (velo-unterstuetzer-anmeldung-hell-v2.html) -- email +
// Sicherheitsfrage signup form, frontend-only validation for now (see velo_signup.html.twig's
// inline <script>), no backend/API call yet. Fully static copy now (2026-11-28, matching the
// live "Werde Unterstützer:in" section at /initiative/unterstuetzen exactly) -- no backend
// fields at all, same pattern as velo_404.
$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_signup'] =
    '{type_legend},type;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_positions'] =
    '{type_legend},type;'.
    '{section_legend},velo_section_eyebrow,velo_section_heading,velo_section_lead;'.
    '{cards_legend},velo_cards;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_join'] =
    '{type_legend},type,headline;'.
    '{join_legend},velo_eyebrow,text;'.
    '{buttons_legend},velo_btn_primary_label,velo_btn_primary_href,velo_btn_secondary_label,velo_btn_secondary_href;'.
    '{benefits_legend},velo_benefits;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_newsletter'] =
    '{type_legend},type,headline;'.
    '{newsletter_legend},velo_eyebrow,text,velo_form_id;'.
    '{benefits_legend},velo_benefits;'.
    '{invisible_legend:hide},invisible,start,stop';

// Lighter, shorter alternative to velo_newsletter -- inline banner instead of a full dark
// section (chosen from 3 drafts compared in /tmp, see the design-tokens repo discussion).
// Trial element for one page: fully fixed, no editable content fields at all -- headline, text
// and the form are hardcoded directly in the template (see velo_newsletter_compact.html.twig)
// rather than configurable per instance. Only the technical fields (publish/schedule) remain.
$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_newsletter_compact'] =
    '{type_legend},type;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_tabs'] =
    '{type_legend},type;'.
    '{tabs_legend},velo_tabs;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_gallery'] =
    '{type_legend},type,headline;'.
    '{images_legend},velo_gallery_images;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_feature_photo'] =
    '{type_legend},type;'.
    '{content_legend},velo_eyebrow,velo_fp_text;'.
    '{image_legend},velo_fp_image,velo_fp_alt;'.
    '{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['palettes']['velo_park_test'] =
    '{type_legend},type,velo_pt_title,velo_pt_title_tag,velo_lead;'.
    '{highlights_legend},velo_pt_highlights;'.
    '{explanation_legend},velo_pt_explanation;'.
    '{note_legend},velo_pt_note;'.
    '{criteria_legend},velo_pt_crit_access,velo_pt_crit_steps_entrance,velo_pt_crit_steps_carts,velo_pt_crit_trailer_space,velo_pt_crit_free_spaces,velo_pt_crit_weather;'.
    '{map_legend},velo_pt_map_picker,velo_pt_address,velo_pt_lat,velo_pt_lng;'.
    '{invisible_legend:hide},invisible,start,stop';

// ============================================================
// Fields shared across multiple elements
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_eyebrow'] = [
    'label'     => ['Eyebrow', 'Kleiner Text über der Überschrift (z.B. «Interessengemeinschaft · Wetzikon ZH»)'],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql'       => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_lead'] = [
    'label'     => ['Lead-Text', 'Lead-Text'],
    'inputType' => 'textarea',
    /* 'long' (not just 'clr') to match the title field it follows in every palette that uses
       it (velo_hero_title, velo_pt_title, both 'clr long') -- without it, this field fell back
       to a narrower default width instead of spanning the same full width as its neighbour,
       which read as an indent in the backend edit form. */
    'eval'      => ['rows' => 3, 'tl_class' => 'clr long'],
    'sql'       => 'text NULL',
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_btn_primary_label'] = [
    'label'     => ['Primär-Button Text', ''],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 100, 'tl_class' => 'w50'],
    'sql'       => "varchar(100) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_btn_primary_href'] = [
    'label'     => ['Primär-Button URL / Seite', ''],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql'       => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_btn_secondary_label'] = [
    'label'     => ['Sekundär-Button Text', ''],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 100, 'tl_class' => 'w50'],
    'sql'       => "varchar(100) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_btn_secondary_href'] = [
    'label'     => ['Sekundär-Button URL / Seite', ''],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql'       => "varchar(255) NOT NULL default ''",
];

// ============================================================
// velo_hero specific
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_hero_title'] = [
    'label'     => ['H1-Titel (HTML erlaubt)', 'Titel der Seite. HTML-Tags wie <em> sind erlaubt.'],
    'inputType' => 'text',
    'eval'      => ['allowHtml' => true, 'maxlength' => 512, 'tl_class' => 'clr long'],
    'sql'       => "varchar(512) NOT NULL default ''",
];

/* Page picker instead of the free-text velo_btn_primary_href/velo_btn_secondary_href used
   elsewhere (velo_join) -- hero buttons should only ever point at a real Contao page, so storing
   the page ID lets VeloHeroController resolve the actual URL via ContentUrlGenerator, which stays
   correct if the page is ever moved/renamed. Canonical pattern copied from Contao core's own
   tl_module.jumpTo field. */
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_btn_primary_page'] = [
    'label'      => ['Primär-Button Ziel-Seite', 'Seite, auf die der Button verlinkt'],
    'inputType'  => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval'       => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'sql'        => "int(10) unsigned NOT NULL default 0",
    'relation'   => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_stats'] = [
    'label'     => ['Statistiken', '3 Zahlen mit Beschriftung (z.B. «412 Mitglieder»)'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'minCount'        => 0,
        'maxCount'        => 3,
        'columnFields'    => [
            'value' => [
                'label'     => 'Wert',
                'inputType' => 'text',
                'eval'      => ['style' => 'width:100px'],
            ],
            'label' => [
                'label'     => 'Beschriftung',
                'inputType' => 'text',
                'eval'      => ['style' => 'width:200px'],
            ],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

// ============================================================
// velo_melde specific
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_btn_label'] = [
    'label'     => ['Button-Text', 'Text des Buttons, der zur Meldekarte verlinkt'],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 100, 'tl_class' => 'w50'],
    'sql'       => "varchar(100) NOT NULL default 'Stelle melden'",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_btn_icon'] = [
    'label'     => ['Button-Icon', 'Name eines Lucide-Icons (z.B. "map-pin-plus"), siehe lucide.dev/icons'],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 100, 'tl_class' => 'w50'],
    'sql'       => "varchar(100) NOT NULL default 'map-pin-plus'",
];

/* The option VALUE is a short stable key, not the literal path -- VeloMeldeController maps it
   to the actual URL path (see MELDE_CARD_PATHS there), same indirection pattern as
   VeloParkTestController::CRITERIA_OPTIONS. Keeps the stored DB value decoupled from the path,
   so the path can change in one place without touching existing content rows, and new cards
   only ever need a new option here + a new map entry in the controller. */
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_melde_card'] = [
    'label'     => ['Meldekarte', 'Auf welche Velomelder-Karte dieses Element verlinkt'],
    'inputType' => 'select',
    'options'   => [
        'gelbes-band' => 'Feedback gelbes Band (/velomelder-gelbes-band.html)',
    ],
    'eval'      => ['mandatory' => true, 'tl_class' => 'w50'],
    'sql'       => "varchar(64) NOT NULL default ''",
];

/* Read-only info, no DB column -- just surfaces the environment-specific VeloMelder origin
   (see velomelder_backend_origin, config/config.yaml / .env) right in the backend edit view,
   so an editor can see at a glance which backend (local/test/prod) this environment currently
   points at, without needing to go check .env. Purely informational, not editable here on
   purpose: the origin is environment config, not content, and must stay in sync with what the
   frontend actually renders -- a second, DB-stored copy could drift from it. */
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_melde_origin_info'] = [
    'input_field_callback' => static function (): string {
        $origin = \Contao\System::getContainer()->get('twig')->getGlobals()['velomelder_backend_origin'] ?? '';

        // 12px, not var(--space-3) -- the backend doesn't load the frontend theme's CSS tokens,
        // so this has to be a literal value; 12px matches --space-3 on that scale.
        return '<p class="tl_info" style="margin-top:12px;">Aktuelle Basis-URL (abhängig von Umgebung): <code>'
            . ($origin !== '' ? \Contao\StringUtil::specialchars($origin) : '–')
            . '</code></p>';
    },
    'eval' => ['tl_class' => 'clr'],
];

// ============================================================
// velo_news_showcase specific
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_news_mode'] = [
    'label'     => ['Anzeige', 'Neuester Beitrag über alle Kategorien hinweg, oder ein bestimmter, manuell ausgewählter Beitrag'],
    'inputType' => 'select',
    'options'   => [
        'latest' => 'Neuester Beitrag (automatisch, alle Kategorien)',
        'manual' => 'Bestimmter Beitrag (manuell ausgewählt)',
    ],
    'eval'      => ['mandatory' => true, 'submitOnChange' => true, 'tl_class' => 'w50'],
    'sql'       => "varchar(16) NOT NULL default 'latest'",
];

/* Options populated live from tl_news (id => "Archiv — Titel [Datum Zeit] (Status)") rather
   than a hand-duplicated list -- same reasoning as velo_form_id below and velo_melde_card
   above: the DB is the only source of truth, so a new/renamed/removed article is reflected here
   automatically. The publish-status/"anzeigen ab|bis" suffix exists so picking an article that
   won't actually be shown (see VeloNewsShowcaseController -- it falls back to the latest
   published item instead of ever rendering a link to an unreadable "not found" page) is visible
   right here in the dropdown, not a silent surprise discovered only on the live page. */
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_news_item'] = [
    'label'     => ['Beitrag', 'Welcher News-Beitrag gezeigt werden soll'],
    'inputType' => 'select',
    'options_callback' => static function (): array {
        $items = \Contao\NewsModel::findAll(['order' => 'date DESC']);
        $opts  = [];
        if ($items !== null) {
            $now = time();
            foreach ($items as $item) {
                $archive = $item->getRelated('pid');
                $label = ($archive ? $archive->title . ' — ' : '') . $item->headline;
                $label .= ' [' . date('d.m.Y H:i', (int) $item->date) . ']';

                $notes = [];
                if (!$item->published) {
                    $notes[] = 'nicht publiziert';
                }
                if ($item->start && (int) $item->start > $now) {
                    $notes[] = 'anzeigen ab ' . date('d.m.Y', (int) $item->start);
                }
                if ($item->stop && (int) $item->stop < $now) {
                    $notes[] = 'anzeigen bis ' . date('d.m.Y', (int) $item->stop);
                }
                if ($notes !== []) {
                    $label .= ' (' . implode(', ', $notes) . ')';
                }

                $opts[(string) $item->id] = $label;
            }
        }
        return $opts;
    },
    'eval'      => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql'       => "int(10) unsigned NOT NULL default 0",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_form_id'] = [
    'label'     => ['Formular', 'Das Formular, das im Modal angezeigt wird'],
    'inputType' => 'select',
    'options_callback' => static function (): array {
        $forms = \Contao\FormModel::findAll();
        $opts  = ['' => '— keines —'];
        if ($forms !== null) {
            foreach ($forms as $f) {
                $opts[(string) $f->id] = $f->title;
            }
        }
        return $opts;
    },
    'eval' => ['tl_class' => 'w50'],
    'sql'  => "varchar(10) NOT NULL default ''",
];

// ============================================================
// velo_positions specific
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_section_eyebrow'] = [
    'label'     => ['Abschnitts-Eyebrow', ''],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 100, 'tl_class' => 'w50'],
    'sql'       => "varchar(100) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_section_heading'] = [
    'label'     => ['Abschnitts-Überschrift', ''],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql'       => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_section_lead'] = [
    'label'     => ['Abschnitts-Lead', ''],
    'inputType' => 'textarea',
    'eval'      => ['rows' => 2, 'tl_class' => 'clr'],
    'sql'       => 'text NULL',
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_cards'] = [
    'label'     => ['Positions-Karten', 'Bis zu 3 Karten mit Icon, Eyebrow, Titel, Text und Link'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'minCount'     => 1,
        'maxCount'     => 3,
        'columnFields' => [
            'icon'       => ['label' => 'Icon (Lucide)', 'inputType' => 'text', 'eval' => ['style' => 'width:120px']],
            'eyebrow'    => ['label' => 'Eyebrow', 'inputType' => 'text', 'eval' => ['style' => 'width:120px']],
            'title'      => ['label' => 'Titel', 'inputType' => 'text', 'eval' => ['style' => 'width:160px']],
            'body'       => ['label' => 'Text', 'inputType' => 'text', 'eval' => ['style' => 'width:200px']],
            'href'       => ['label' => 'Link-URL', 'inputType' => 'text', 'eval' => ['style' => 'width:140px']],
            'link_label' => ['label' => 'Link-Text', 'inputType' => 'text', 'eval' => ['style' => 'width:120px']],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

// ============================================================
// velo_steps specific
// ============================================================

/* Numbered "how it works" steps (01, 02, ...) -- the numeral itself isn't editable, it's derived
   from the item's position in the list (see VeloStepsController), so editors only maintain icon/
   title/text and reordering the rows renumbers them automatically. */
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_steps'] = [
    'label'     => ['Schritte', 'Nummerierte Schritte (01, 02, ...) mit Icon, Titel und Text'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'minCount'     => 1,
        'maxCount'     => 6,
        'columnFields' => [
            'icon'  => ['label' => 'Icon (Lucide)', 'inputType' => 'text', 'eval' => ['style' => 'width:120px']],
            'title' => ['label' => 'Titel', 'inputType' => 'text', 'eval' => ['style' => 'width:200px']],
            'body'  => ['label' => 'Text', 'inputType' => 'text', 'eval' => ['style' => 'width:320px']],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

// ============================================================
// velo_levels specific
// ============================================================

/* Unterstützer-Level-Karten (velo_levels) -- Basis: das "Jeder Input ist wertvoll"-Konzept.
   "Dunkel" und "Roter Streifen oben" mappen im Controller/Template auf bestehende Klassen
   (.vw-card--dark bzw. das bereits vorhandene .vw-card--campaign) statt neuer, separater
   Varianten -- keine Eyebrow und kein Tag pro Karte (bewusst, siehe Template). */
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_levels'] = [
    'label'     => ['Level-Karten', 'Bis zu 4 Karten: Icon, Titel, Untertitel, Kriterien (eine Zeile pro Punkt)'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'minCount'     => 1,
        'maxCount'     => 4,
        'columnFields' => [
            'icon'     => ['label' => 'Icon (Lucide)', 'inputType' => 'text', 'eval' => ['style' => 'width:100px']],
            'variant'  => [
                'label'     => 'Darstellung',
                'inputType' => 'select',
                'options'   => ['light' => 'Hell', 'dark' => 'Dunkel'],
                'eval'      => ['style' => 'width:80px', 'includeBlankOption' => false],
            ],
            'stripe'   => ['label' => 'Roter Streifen oben', 'inputType' => 'checkbox', 'eval' => ['style' => 'width:60px']],
            'title'    => ['label' => 'Titel', 'inputType' => 'text', 'eval' => ['style' => 'width:160px']],
            'subtitle' => ['label' => 'Untertitel', 'inputType' => 'text', 'eval' => ['style' => 'width:200px']],
            'items'    => ['label' => 'Kriterien (1 pro Zeile)', 'inputType' => 'textarea', 'eval' => ['style' => 'width:260px', 'rows' => 3]],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

// ============================================================
// velo_join specific
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_benefits'] = [
    'label'     => ['Stichpunkte-Liste', 'Stichpunkte (Vorteile, Newsletter-Inhalte, etc.)'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'columnFields' => [
            'benefit' => ['label' => 'Vorteil', 'inputType' => 'text', 'eval' => ['style' => 'width:400px']],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

// ============================================================
// velo_tabs specific
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_tabs'] = [
    'label'     => ['Tabs', 'Tabs mit Label und HTML-Inhalt'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'minCount'     => 1,
        'maxCount'     => 6,
        'columnFields' => [
            'label'   => ['label' => 'Tab-Label', 'inputType' => 'text', 'eval' => ['style' => 'width:160px']],
            'content' => ['label' => 'Inhalt (HTML)', 'inputType' => 'textarea', 'eval' => ['style' => 'width:400px; height:120px']],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

// ============================================================
// velo_park_test specific — "Veloparkplätze"-style test reports
// (standalone section: besonderheiten highlights + explanation in the main column,
// note/criteria/map summarized in a wide sidebar card — see velo_park_test.html.twig)
// ============================================================

// Dedicated plain-text title field instead of the generic headline (inputUnit) field -- this
// element needed 'allowHtml' (for inline <em> etc.) plus a full-width text input, neither of
// which the native headline field's combined level+text widget supports. The level itself is
// now editable via velo_pt_title_tag below (separate field, not the native headline widget's
// built-in level dropdown, for the same reason).
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_title'] = [
    'label'     => ['Titel (HTML erlaubt)', 'Titel der Seite. HTML-Tags wie <em> sind erlaubt.'],
    'inputType' => 'text',
    'eval'      => ['allowHtml' => true, 'maxlength' => 255, 'tl_class' => 'clr long'],
    'sql'       => "varchar(255) NOT NULL default ''",
];

// Heading level for velo_pt_title above -- defaults to h1 (this title has always been the
// page's H1 so far), but editors can now pick any level, e.g. when several velo_park_test
// instances sit under one real page heading on the same page. Visual size follows the chosen
// level, same as every other heading on the site (see .vw-parktest__title in site.css) -- this
// used to stay pinned to a fixed size regardless of tag, which looked fine for a single
// page-top instance but left same-tagged headings elsewhere on the page visually
// indistinguishable once pages started stacking several of these (2026-12-27).
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_title_tag'] = [
    'label'     => ['Titel-Ebene', 'Überschriften-Ebene (bestimmt auch die Grösse)'],
    'inputType' => 'select',
    'options'   => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6'],
    'eval'      => ['tl_class' => 'w50 clr'],
    'sql'       => "varchar(2) NOT NULL default 'h1'",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_highlights'] = [
    'label'     => ['Besonderheiten', 'Stichpunkte mit Einordnung: + (positiv), ~ (teils), – (negativ)'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'minCount'     => 1,
        'columnFields' => [
            'sentiment' => [
                'label'     => 'Einordnung',
                'inputType' => 'select',
                'options'   => ['positive' => '+ positiv', 'neutral' => '~ teils', 'negative' => '– negativ'],
                'eval'      => ['style' => 'width:110px'],
            ],
            'text' => [
                'label'     => 'Text',
                'inputType' => 'text',
                'eval'      => ['style' => 'width:420px'],
            ],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_explanation'] = [
    'label'     => ['Erläuterung', 'Freitext unter den Besonderheiten (Notenberechnung, Hintergrund, Links)'],
    'inputType' => 'textarea',
    'eval'      => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
    'sql'       => 'text NULL',
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_note'] = [
    'label'     => ['Note', 'Schulnote 1–6, bis zu 2 Nachkommastellen (z.B. 4.75) — kein Bindestrich/Bereich'],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 4, 'tl_class' => 'w50'],
    'sql'       => "varchar(4) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_crit_access'] = [
    'label'     => ['Erreichbarkeit, Anfahrt', ''],
    'inputType' => 'select',
    'options'   => ['gut' => 'gut', 'mittel' => 'mittel', 'schlecht' => 'schlecht'],
    'eval'      => ['tl_class' => 'w50'],
    'sql'       => "varchar(16) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_crit_steps_entrance'] = [
    'label'     => ['Schritte bis zum Eingang', ''],
    'inputType' => 'select',
    'options'   => ['lt50' => '<50', '50-100' => '50-100', '100plus' => '100+'],
    'eval'      => ['tl_class' => 'w50'],
    'sql'       => "varchar(16) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_crit_steps_carts'] = [
    'label'     => ['Schritte bis zu den Einkaufswagen', ''],
    'inputType' => 'select',
    'options'   => ['lt50' => '<50', '50-100' => '50-100', '100plus' => '100+'],
    'eval'      => ['tl_class' => 'w50'],
    'sql'       => "varchar(16) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_crit_trailer_space'] = [
    'label'     => ['Platz für Veloanhänger & Cargobikes', ''],
    'inputType' => 'select',
    'options'   => ['ja' => 'ja', 'knapp' => 'knapp', 'nein' => 'nein'],
    'eval'      => ['tl_class' => 'w50'],
    'sql'       => "varchar(16) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_crit_free_spaces'] = [
    'label'     => ['Ausreichend Plätze während Stosszeiten', ''],
    'inputType' => 'select',
    'options'   => ['ja' => 'ja', 'teils' => 'teils', 'nein' => 'nein'],
    'eval'      => ['tl_class' => 'w50'],
    'sql'       => "varchar(16) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_crit_weather'] = [
    'label'     => ['Wettergeschützte Velo-Parkplätze', ''],
    'inputType' => 'select',
    'options'   => ['ja' => 'ja', 'wenige' => 'wenige', 'nein' => 'nein'],
    'eval'      => ['tl_class' => 'w50'],
    'sql'       => "varchar(16) NOT NULL default ''",
];

// Pure display -- no DB column of its own. Writes into velo_pt_lat/velo_pt_lng's own, otherwise
// unmodified <input> elements via JS rather than being a widget for either of them itself (see
// VeloParkTestMapWidget's docblock for why: an input_field_callback on velo_pt_lat/velo_pt_lng
// directly would skip Contao's normal validate/save step for that field entirely).
$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_map_picker'] = [
    'input_field_callback' => [\App\Dca\VeloParkTestMapWidget::class, 'render'],
    'eval'                 => ['tl_class' => 'clr'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_address'] = [
    'label'     => ['Adresse', 'Beschriftung über der Karte'],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql'       => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_lat'] = [
    'label'     => ['Breitengrad (lat)', 'Dezimalgrad, z.B. 47.3280714'],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 20, 'tl_class' => 'w50'],
    'sql'       => "varchar(20) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_pt_lng'] = [
    'label'     => ['Längengrad (lng)', 'Dezimalgrad, z.B. 8.7961513'],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 20, 'tl_class' => 'w50'],
    'sql'       => "varchar(20) NOT NULL default ''",
];

// ============================================================
// velo_gallery specific — simple photo gallery (main photo + thumbnail strip + lightbox)
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_gallery_images'] = [
    'label'     => ['Fotos', 'Mindestens 2 Fotos. Reihenfolge per Drag & Drop.'],
    'inputType' => 'multiColumnWizard',
    'eval'      => [
        'minCount'     => 2,
        'columnFields' => [
            'src' => [
                'label'     => 'Foto',
                'inputType' => 'fileTree',
                'eval'      => ['filesOnly' => true, 'fieldType' => 'radio', 'mandatory' => true, 'style' => 'width:300px'],
            ],
            'alt' => [
                'label'     => 'Alt-Text',
                'inputType' => 'text',
                'eval'      => ['style' => 'width:300px'],
            ],
        ],
        'tl_class' => 'clr',
    ],
    'sql'  => 'blob NULL',
];

// ============================================================
// velo_feature_photo specific — standout, narrower photo+text card (photo left, text right
// on wider screens; stacks on mobile)
// ============================================================

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_fp_image'] = [
    'label'     => ['Foto', ''],
    'inputType' => 'fileTree',
    'eval'      => ['filesOnly' => true, 'fieldType' => 'radio', 'mandatory' => true, 'tl_class' => 'clr'],
    'sql'       => 'binary(16) NULL',
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_fp_alt'] = [
    'label'     => ['Alt-Text', ''],
    'inputType' => 'text',
    'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
    'sql'       => "varchar(255) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['velo_fp_text'] = [
    'label'     => ['Text', '2-3 Abschnitte oder eine Liste'],
    'inputType' => 'textarea',
    'eval'      => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
    'sql'       => 'text NULL',
];
