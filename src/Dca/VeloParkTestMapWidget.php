<?php

declare(strict_types=1);

namespace App\Dca;

use Contao\DataContainer;

/**
 * Renders a Leaflet map card above velo_park_test's existing velo_pt_lat/velo_pt_lng/
 * velo_pt_address text fields (see contao/dca/tl_content.php's velo_park_test palette) so an
 * editor can click or drag a pin instead of having to already know the decimal coordinates.
 * Reuses the project's one canonical map look -- Leaflet 1.9.4, CARTO Voyager street tiles +
 * Esri satellite toggle, teardrop pin -- documented in full in
 * velofreundliches-wetzikon-design-system's design-system/map.html and already used identically
 * in velo-melder.html and the Backend project's admin/meldung_detail.html.twig; same CDN version
 * and the same CARTO_API_KEY (a free key with no account needed, see that doc) rather than
 * inventing a second map style or key.
 *
 * velo_pt_lat/velo_pt_lng/velo_pt_address themselves are left completely untouched as normal
 * Contao text widgets -- a field with its own input_field_callback skips Contao's widget
 * instantiation AND its validate/save step entirely (see DataContainer::row(): the callback
 * return is an early return, before the real widget is ever built), so rendering the real inputs
 * ourselves was not a safe option. Instead, this is a separate, additional pseudo-field (no
 * 'sql', same pattern as velo_melde_origin_info) placed right before them in the palette: it only
 * reaches into the DOM and writes into the already-normally-rendered #ctrl_velo_pt_lat/
 * #ctrl_velo_pt_lng/#ctrl_velo_pt_address inputs via JS (files/themes/velo/js/
 * velo_park_test_map.js), and listens for manual edits on lat/lng to move the pin back -- both
 * directions stay fully functional, so an editor can still paste an exact known coordinate
 * instead of using the map. Every pin move (click, drag, or a manual lat/lng edit) also
 * re-resolves Adresse via the same Photon reverse-geocode lookup/parsing as the Backend project's
 * admin/meldung_detail.html.twig (reverseGeocode()).
 *
 * This method returns markup + data-* attributes ONLY -- no <script>/<link> tags of its own (see
 * velo_park_test_map.js's own docblock for why: Contao's "Speichern" button re-renders the edit
 * form in place, without a real page navigation, and a <script> tag inserted that way never
 * executes). The actual Leaflet library and the init logic are registered once, in the
 * TL_CSS/TL_JAVASCRIPT arrays below -- Contao's own template system injects those through the
 * same reliable, once-per-genuine-page-load mechanism every other backend JS feature (TinyMCE,
 * the date picker, ...) already relies on.
 */
final class VeloParkTestMapWidget
{
    // Wetzikon town centre -- used as the map's starting view whenever no coordinate is set yet
    // (a new element, or one that was never pinned), same default as design-system/map.html.
    private const DEFAULT_LAT = 47.3235;
    private const DEFAULT_LNG = 8.7985;

    public function render(DataContainer $dc, string $xlabel = ''): string
    {
        $GLOBALS['TL_CSS'][] = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css';
        $GLOBALS['TL_JAVASCRIPT'][] = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js';
        $GLOBALS['TL_JAVASCRIPT'][] = '/files/themes/velo/js/velo_park_test_map.js';

        $record = $dc->getCurrentRecord() ?? [];
        $lat = (string) ($record['velo_pt_lat'] ?? '');
        $lng = (string) ($record['velo_pt_lng'] ?? '');
        $hasPoint = $lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng);

        $centerLat = $hasPoint ? (float) $lat : self::DEFAULT_LAT;
        $centerLng = $hasPoint ? (float) $lng : self::DEFAULT_LNG;
        $zoom = $hasPoint ? 16 : 14;
        $hasPointAttr = $hasPoint ? '1' : '0';
        $mapId = 'vw-pt-map-' . $dc->id;

        return <<<HTML
            <div class="widget vw-pt-map-field">
                <h3>Standort auf der Karte wählen</h3>
                <style>
                    .vw-pt-map-card {
                        border: 1px solid #c9c9c6; border-radius: 4px; overflow: hidden; margin-top: 6px;
                    }
                    .vw-pt-map-wrap { position: relative; }
                    .vw-pt-map { height: 320px; width: 100%; }
                    .vw-pt-map-toggle {
                        position: absolute; top: 10px; right: 10px; z-index: 1000;
                        display: flex; border: 1px solid #bbb; border-radius: 4px; overflow: hidden;
                        box-shadow: 0 1px 4px rgba(0,0,0,0.25);
                    }
                    .vw-pt-map-toggle-btn {
                        padding: 6px 10px; font-size: 12px; font-weight: 500; font-family: inherit;
                        background: #fff; color: #444; border: none; cursor: pointer;
                    }
                    .vw-pt-map-toggle-btn + .vw-pt-map-toggle-btn { border-left: 1px solid #bbb; }
                    .vw-pt-map-toggle-btn.active { background: #2c2c2c; color: #fff; }
                    .vw-pt-map-hint { margin: 4px 0 0; font-size: 12px; color: #777; }
                </style>
                <p class="vw-pt-map-hint">Klicken oder den Pin ziehen, um den Standort festzulegen -- die Felder «Breitengrad»/«Längengrad» und «Adresse» unten aktualisieren sich automatisch (und umgekehrt bei Breitengrad/Längengrad).</p>
                <div class="vw-pt-map-card">
                    <div class="vw-pt-map-wrap">
                        <div id="{$mapId}" class="vw-pt-map" data-center-lat="{$centerLat}" data-center-lng="{$centerLng}" data-zoom="{$zoom}" data-has-point="{$hasPointAttr}"></div>
                        <div class="vw-pt-map-toggle">
                            <button type="button" class="vw-pt-map-toggle-btn active" data-layer="street">Strasse</button>
                            <button type="button" class="vw-pt-map-toggle-btn" data-layer="satellite">Satellit</button>
                        </div>
                    </div>
                </div>
            </div>
            HTML;
    }
}
