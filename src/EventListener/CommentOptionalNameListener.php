<?php

declare(strict_types=1);

namespace App\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;

/**
 * Makes the 'name' field optional on the Contao comment form, matching
 * VeloWetzikon_Backend's own velomelder-gelbes-band.html ("Name (optional)" -- "Das Feld kann
 * leer bleiben, ein Name gibt deinem Feedback jedoch Gewicht.").
 *
 * Same situation and same fix as CommentMinLengthListener: Comments.php (contao/comments-bundle)
 * hard-codes 'name' => ['eval' => ['mandatory'=>true, 'maxlength'=>64]] itself, with no hook
 * before the widget is built that a project could use to change that `eval` array. It also
 * copies `mandatory` into `required` BEFORE calling getAttributesFromDca() (`$arrField['eval']
 * ['required'] = $arrField['eval']['mandatory'] ?? null;`), so both keys already read `true` by
 * the time this hook runs and both need overriding here, not just one.
 *
 * Scoped the same way: name === 'name' && type === 'text' && an empty strTable/strField (both
 * default to '' for Comments.php's call specifically, since it never passes the optional
 * $strField/$strTable/$objDca arguments at all -- every DCA-driven widget elsewhere always has a
 * real table name). Without this guard, every other text field literally named "name" anywhere
 * else on the site (backend DCA fields, tl_form_field instances) would also lose its mandatory
 * flag.
 *
 * MSC.com_name itself is overridden (contao/languages/de/default.php) to read "Name (optional)"
 * -- plain text, not a styled span: the label actually renders through Contao's Twig template
 * (form_text.html.twig), which HTML-escapes it same as any other string, not through the legacy
 * form_text.html5 (unescaped raw echo) this project assumed at first (2026-12-21).
 */
class CommentOptionalNameListener
{
    #[AsHook('getAttributesFromDca')]
    public function onGetAttributesFromDca(array $arrAttributes): array
    {
        if (
            ($arrAttributes['name'] ?? null) === 'name'
            && ($arrAttributes['type'] ?? null) === 'text'
            && ($arrAttributes['strTable'] ?? '') === ''
            && ($arrAttributes['strField'] ?? '') === ''
        ) {
            $arrAttributes['mandatory'] = false;
            $arrAttributes['required'] = false;
        }

        return $arrAttributes;
    }
}
