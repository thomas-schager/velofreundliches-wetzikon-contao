<?php

declare(strict_types=1);

namespace App\Dca;

use Contao\DataContainer;

/**
 * Replaces the plain "E-Mail bestätigt" checkbox in the comment edit view
 * (/contao?do=comments&table=tl_comments&act=edit&id=...) with a read-only status pill -- an
 * admin ticking that checkbox themselves would be "confirming" an e-mail address they don't
 * actually own, defeating the whole point of CommentDoubleOptInListener's double opt-in (only the
 * commenter clicking the link sent to their own inbox should ever be able to set this). The only
 * way email_confirmed can become true is still that listener's onKernelRequest() flipping it once
 * the real opt-in token is confirmed; this DCA field becomes purely informational.
 *
 * Registered as tl_comments.fields.email_confirmed's 'input_field_callback' (see
 * contao/dca/tl_comments.php) -- DataContainer::row() checks for this callback BEFORE it ever
 * builds the normal checkbox widget, and returns whatever this method gives it directly, so no
 * checkbox element -- and therefore no POSTed value for this field at all -- ever reaches the
 * form again. 'inputType' => 'checkbox' is left in place on the field itself regardless (not
 * read by row() once this callback exists, but still what every other part of the DCA -- e.g.
 * the list panel's "filter" dropdown -- expects a boolean field to look like).
 *
 * Same pill shape/colors as CommentListLabel's own list-view badges (colors_and_type.css's
 * .vw-tag is the model for both, inlined here too since the backend doesn't load that
 * stylesheet) -- deliberately not factored into a shared helper for what's a handful of lines
 * used in exactly two places.
 */
class CommentEmailConfirmedField
{
    public function render(DataContainer $dc, string $xlabel): string
    {
        $confirmed = (bool) $dc->activeRecord->email_confirmed;

        $pill = $this->pill(
            $confirmed ? '✓ E-Mail bestätigt' : '✕ E-Mail nicht bestätigt',
            $confirmed ? '#e6efe0' : 'rgba(220,52,6,0.12)',
            $confirmed ? '#225210' : '#a82704',
        );

        // Matches exactly what DataContainer::row() itself would add for a normal single
        // checkbox field (tl_class "w\d+" + inputType "checkbox" -> also gets "cbx"): without it,
        // this row fell back to the backend theme's generic ".widget { margin: ... }" alone, with
        // none of ".cbx { min-height: 46px }" -- next to a real checkbox-row sibling like
        // "published" below it, that collapsed this one noticeably shorter (2026-12-26).
        $class = trim('widget cbx '.($GLOBALS['TL_DCA']['tl_comments']['fields']['email_confirmed']['eval']['tl_class'] ?? ''));
        $help = $GLOBALS['TL_DCA']['tl_comments']['fields']['email_confirmed']['label'][1] ?? '';

        // The gap ABOVE this row still read as too tight even with "cbx" added above -- traced to
        // backend.def95b73.css's unscoped ".tl_checkbox_single_container { margin: 16px 0 0 }":
        // that's where a normal checkbox field's actual top spacing comes from (".widget-group"
        // itself has zero grid-gap between rows, and plain ".widget" only ever sets left/right
        // margin, never top -- "cbx"'s own min-height only guarantees a row's minimum HEIGHT, not
        // spacing from whatever precedes it). Every native checkbox widget wraps itself in a
        // "ctrl_<field>"-id'd div with exactly this class (see e.g. tl_files::protectFolder() for
        // the same pattern); wrapping the pill in it the same way, rather than putting it
        // directly inside the outer .widget div, is what actually closes that gap (2026-12-26).
        return '
<div class="'.$class.'">
  <div id="ctrl_email_confirmed" class="tl_checkbox_single_container">'.$pill.'</div>
  <p class="tl_help tl_tip">'.$help.' Wird ausschliesslich automatisch gesetzt, sobald die kommentierende Person selbst den Bestätigungslink in ihrer E-Mail anklickt -- ein Administrator kann eine fremde E-Mail-Adresse hier nicht manuell bestätigen.</p>
</div>';
    }

    private function pill(string $text, string $background, string $color): string
    {
        $style = 'display:inline-flex;align-items:center;border-radius:999px;padding:4px 10px;'
            .'font:500 12px Roboto,Helvetica Neue,Helvetica,Arial,sans-serif;line-height:1;'
            ."background:{$background};color:{$color};";

        return '<div style="'.$style.'">'.$text.'</div>';
    }
}
