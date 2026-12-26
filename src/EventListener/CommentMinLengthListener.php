<?php

declare(strict_types=1);

namespace App\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;

/**
 * Enforces VeloWetzikon_Backend's own "at least 20 characters" rule
 * (ReportSubmissionService::submit(), `mb_strlen($comment) < 20`) for the Contao comment form's
 * textarea too -- not just the matching client-side counter/hint in mod_comment_form.html.twig
 * (which a visitor could bypass with JS disabled or a raw POST).
 *
 * Comments.php (contao/comments-bundle) hard-codes the 'comment' field's `eval` array itself
 * (no `minlength` key, and no hook before the widget is built that would let project code add
 * one) -- there's no supported way to make it pass a different `eval` array in. getAttributesFromDca
 * (Contao\Widget) is the one general extension point in between: Comments.php's widget loop
 * calls it to turn that `eval` array into the attributes `new $strClass(...)` actually receives,
 * and it runs the 'getAttributesFromDca' hook on the result before returning. Widget::validate()
 * already understands a $minlength property natively (checks `mb_strlen($varInput) <
 * $this->minlength` on the trimmed value, same as the Backend's own check) -- it's just never
 * populated for this field, so setting it here is enough; no other change needed (2026-12-19).
 *
 * Scoped to name === 'comment' + type === 'textarea' + an empty strTable/strField (both default
 * to '' for Comments.php's call specifically, since it doesn't pass the optional $strField/
 * $strTable/$objDca arguments at all -- every DCA-driven widget elsewhere always has a real table
 * name). This hook fires for every widget on every DCA-driven form sitewide, so this guard
 * matters: without it, any other textarea named "comment" (backend DCA fields, tl_form_field
 * instances) would also get a 20-character minimum it never asked for.
 */
class CommentMinLengthListener
{
    private const MIN_LENGTH = 20;

    #[AsHook('getAttributesFromDca')]
    public function onGetAttributesFromDca(array $arrAttributes): array
    {
        if (
            ($arrAttributes['name'] ?? null) === 'comment'
            && ($arrAttributes['type'] ?? null) === 'textarea'
            && ($arrAttributes['strTable'] ?? '') === ''
            && ($arrAttributes['strField'] ?? '') === ''
        ) {
            $arrAttributes['minlength'] = self::MIN_LENGTH;
        }

        return $arrAttributes;
    }
}
