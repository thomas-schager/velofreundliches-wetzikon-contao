<?php

declare(strict_types=1);

namespace App\Dca;

use Contao\Config;
use Contao\DataContainer;
use Contao\Date;
use Contao\Idna;
use Contao\StringUtil;
use Contao\System;

/**
 * Adds two status badges to each row of the tl_comments backend list (/contao?do=comments):
 * e-mail confirmation and publication state. Alongside the 'filter' => true added to the
 * email_confirmed field itself in contao/dca/tl_comments.php, which lets an admin narrow the
 * grid to only confirmed/unconfirmed rows, these badges make both states visible per row without
 * opening each one or applying that filter.
 *
 * Wraps the vendor-rendered row markup (Contao\CommentsBundle's tl_comments::listComments(),
 * called the exact same way DC_Table itself would have called it absent this override) rather
 * than reimplementing the parent-link/name/date/preview block it builds -- except for the
 * comment text itself, pre-shortened to COMMENT_PREVIEW_CHARS before being handed to that method
 * (see render()), and 'limitHeight' => 0 in contao/dca/tl_comments.php, which together replace
 * Contao's own pixel-height-based clipping (104px, cutting off at an unpredictable point
 * depending on line-wrap width) with a fixed, predictable character count instead.
 *
 * Both badges are spliced in together, as one line, between listComments()'s two top-level
 * blocks (".cte_type", the name/date/parent-link line, and ".cte_preview", the comment text) --
 * not appended after everything, which is where the e-mail badge started out, back when
 * 'limitHeight' => 104 was still in effect and could clip appended-after content away with the
 * rest of a long comment.
 *
 * Badge colors are deliberately real green/red (e-mail) and black/grey (published) -- unlike an
 * earlier version of this class, which avoided color precisely because ".cte_type.published"/
 * ".unpublished" (Contao's own backend CSS, see vendor's list-view.pcss) already colors the
 * name/IP line green or red by itself. That line is now forced back to plain black via the
 * injected <style> below instead, so the badges are the only color signal left per row, and can
 * safely use color on their own terms (2026-12-11).
 *
 * The published badge needs to stay in sync when an admin clicks the eye icon, which toggles
 * purely client-side (Contao's own AjaxRequest.toggleField(), see core.js) and does not re-render
 * this row's label -- see assetsOnce() below for how that's kept in sync, and how a comment whose
 * e-mail isn't confirmed yet is blocked from being published that way with a clear warning,
 * mirroring the existing server-side guard (tl_comments.published's save_callback in
 * contao/dca/tl_comments.php) that this same AJAX request would otherwise hit silently.
 */
class CommentListLabel
{
    private const COMMENT_PREVIEW_CHARS = 160;

    private static bool $assetsEmitted = false;

    /**
     * Signature matches what DC_Table::generateRecordLabel() calls a label_callback with for
     * every non-tree list mode (see DataContainer::generateRecordLabel()) -- $label/$args aren't
     * needed here since the vendor callback rebuilds the row from $row itself, same as before.
     */
    public function render(array $row, string $label, DataContainer $dc, array $args): string
    {
        $badges = $this->badges($row);

        // A copy, not a mutation of $row itself -- listComments() only reads from it, but there's
        // no reason to risk surprising a future change to this method (or to the badges above,
        // which need the real, untruncated row) by handing out a row whose 'comment' doesn't
        // match the database.
        $rowForVendor = $row;
        $rowForVendor['comment'] = $this->shortenComment((string) $row['comment']);

        $html = System::importStatic('tl_comments')->listComments($rowForVendor);
        $html = $this->replaceFirstLine($html, $row);

        // ".cte_preview" is listComments()'s own, stable public marker for where its second
        // block starts -- splicing the badges in right before it (as a new sibling, not inside
        // either existing div) doesn't depend on that method's internal markup beyond this one
        // boundary. Falls back to appending at the end if that boundary isn't found (a future
        // vendor change), so the badges never silently disappear.
        $spliced = preg_replace('/(<div class="cte_preview">)/', $badges.'$1', $html, 1, $count);

        return ($count ? $spliced : $html.$badges).$this->assetsOnce();
    }

    /**
     * Replaces listComments()'s own name/e-mail/date/IP prefix (everything up to and including
     * its one <br>) with "<name-or-Anonym> (<email>) – <date> <time> – IP <ip>". Needed since the
     * 'name' field is now optional on the public comment form (CommentOptionalNameListener) --
     * vendor's own prefix wraps $arrRow['name'] in a mailto link with no fallback, which rendered
     * as an empty, invisible link with nothing before the dash once a comment had no name at all.
     *
     * Name and email are both bumped up to 14px (list default is ~12px) -- a UX review flagged
     * that the two pieces of info an admin scans for first when triaging a comment (who, and how
     * to reach them) were the same visual weight as the date/IP metadata after them. Deliberately
     * the same size as each other, no bold -- bold on the name alone was tried first but dropped,
     * since at a glance it read as a status signal (like the badges below) rather than plain
     * emphasis. Email itself is now also a mailto: link (tl_comments.email is 'mandatory'=>true,
     * so this is always present) rather than plain text, for the same reason listComments()'s own
     * vendor markup already links the name -- except that link is replaced wholesale by this
     * method (see above), so the mailto: behaviour has to be re-added here (2026-12-30).
     *
     * Everything AFTER that <br> (the parent-link "title" -- which source/content-type switch,
     * DB lookup and the 'listComments' hook all build, see tl_comments::listComments()) is kept
     * completely untouched: only this class's own vendor-call site would need updating if that
     * logic ever changed, not a second, parallel reimplementation of it here.
     */
    private function replaceFirstLine(string $html, array $row): string
    {
        $name = trim((string) $row['name']);
        $email = StringUtil::specialchars(Idna::decodeEmail((string) $row['email']));
        $date = Date::parse(Config::get('datimFormat'), (int) $row['date']);
        $ip = StringUtil::specialchars((string) $row['ip']);

        $namePart = '<span style="font-size:14px;">'.($name !== '' ? StringUtil::specialchars($name) : 'Anonym').'</span>';
        $emailPart = '<a href="mailto:'.$email.'" style="font-size:14px;">'.$email.'</a>';

        $prefix = $namePart.' ('.$emailPart.') – '.$date.' – IP '.$ip;

        $replaced = preg_replace(
            '/(<div class="cte_type [^"]*">).*?(<br>)/s',
            '$1'.$prefix.'$2',
            $html,
            1,
            $count,
        );

        // Falls back to the untouched vendor markup (name wrapped in an empty mailto link rather
        // than "Anonym (email)" for a nameless comment) if the regex ever stops matching -- e.g. a
        // future vendor markup change -- rather than silently blanking the whole row.
        return $count ? $replaced : $html;
    }

    /**
     * StringUtil::substrHtml() is Contao's own HTML-safe substring -- the same utility
     * DataContainer::generateRecordLabel() itself uses for its generic 'maxCharacters' label
     * option (which doesn't reach this comment text at all, since the label_callback -- this
     * method -- replaces that generic label entirely and builds the comment preview itself from
     * $row directly). It counts only visible text toward the limit and keeps any tags
     * (tl_comments.comment can contain the few tags Comments.php allows, e.g. <br>) balanced
     * rather than cutting one in half.
     */
    private function shortenComment(string $comment): string
    {
        if (mb_strlen(strip_tags($comment)) <= self::COMMENT_PREVIEW_CHARS) {
            return $comment;
        }

        return trim(StringUtil::substrHtml($comment, self::COMMENT_PREVIEW_CHARS)).' …';
    }

    private function badges(array $row): string
    {
        $emailConfirmed = (bool) $row['email_confirmed'];
        $published = (bool) $row['published'];
        // Vendor's own field (tl_comments.addReply, comments-bundle's native "reply to this
        // comment" feature -- see the {author,reply} fields right next to it in the vendor DCA,
        // and com_default.html.twig's own `{% if addReply %}` block on the public side). Not
        // something this project added; just not surfaced anywhere in THIS list view before now.
        $hasReply = (bool) ($row['addReply'] ?? false);

        $email = $this->pill(
            $emailConfirmed ? '✓ E-Mail bestätigt' : '✕ E-Mail nicht bestätigt',
            $emailConfirmed ? '#e6efe0' : 'rgba(220,52,6,0.12)',
            $emailConfirmed ? '#225210' : '#a82704',
        );

        // data-comment-pub-badge/-state/-email-confirmed: read by the sync script below, both to
        // update this badge's own text/color after a toggle click and to decide whether that
        // click should be allowed to go through to publish at all.
        $pubAttrs = 'data-comment-pub-badge data-pub-state="'.($published ? 'published' : 'unpublished').'" data-email-confirmed="'.($emailConfirmed ? '1' : '0').'"';
        $pub = $this->pill(
            $published ? 'Veröffentlicht' : 'Nicht veröffentlicht',
            $published ? '#000000' : '#d9d7d1',
            $published ? '#ffffff' : '#000000',
            $pubAttrs,
        );

        // Only rendered when true (unlike the two badges above, which always show one of two
        // states) -- this is a plain "FYI" indicator, not a workflow state an admin needs to see
        // either way of, and most comments will never have one, so a "Keine Antwort" pill on
        // every single row would mostly just be noise.
        // Blue (#eef4ff/#1a4a9a), not the same green as "E-Mail bestätigt" above -- a UX review
        // flagged the shared green as a collision between two different kinds of signal (a
        // validation state that passed a gate vs. a plain FYI note), making the two pills harder
        // to tell apart at a scan. Reused rather than invented: this is the exact blue this
        // project's own design docs (VeloWetzikon_Design_Tokens/design-system/
        // contao-implementation.html) already use for neutral/informational "template" badges,
        // so "has a reply" gets a color that already means "just FYI" elsewhere in this design
        // system, not a new one-off token (2026-12-30).
        $reply = $hasReply ? $this->pill('↩ Mit Antwort', '#eef4ff', '#1a4a9a') : '';

        return '<div style="display:flex;flex-wrap:wrap;gap:6px;margin:4px 0;">'.$email.$pub.$reply.'</div>';
    }

    /**
     * Pill shape matches the public site's .vw-tag (colors_and_type.css) -- inline here since
     * the backend doesn't load that stylesheet. "Helvetica Neue" deliberately unquoted (valid
     * CSS either way) -- this sits inside a double-quoted HTML style="..." attribute, where a
     * quoted font name would prematurely close it.
     */
    private function pill(string $text, string $background, string $color, string $attrs = ''): string
    {
        $attrs = $attrs ? $attrs.' ' : '';
        $style = 'display:inline-flex;align-items:center;border-radius:999px;padding:4px 10px;'
            .'font:500 12px Roboto,Helvetica Neue,Helvetica,Arial,sans-serif;line-height:1;'
            ."background:{$background};color:{$color};";

        return '<div '.$attrs.'style="'.$style.'">'.$text.'</div>';
    }

    /**
     * Emitted once (guarded by a static flag, not per row) as part of the first row's label --
     * this list has no dedicated head/foot template hook this project already taps into, and
     * injecting a <style>/<script> here is the same technique Comments.php's own listComments()
     * already relies on for the openModalIframe() onclick handlers, so it's consistent with how
     * this backend view already mixes markup and behaviour rather than introducing a new asset
     * pipeline entry for a few lines of CSS/JS.
     *
     * The <style> forces ".cte_type" (the name/date/parent-link line) and its links back to
     * plain black, overriding Contao's own list-view.pcss rule that colors it green/red by
     * published state -- now that the badges below carry that color signal instead, having both
     * would be redundant and, since they're not always the same color scheme, confusing.
     *
     * It also strips the approved/pending/replied status icon that comments-bundle's own CSS
     * (comments.min.css) paints as a background-image on ".cte_type.published"/".unpublished"/
     * ".published.replied" -- same reasoning as the color override above: the badges below are
     * now the one place that state is shown, so a second, redundant icon baked into the row's
     * background was flagged by a UX review as visual noise rather than information (2026-12-30).
     * padding-left is reset alongside it -- comments-bundle reserves 30px there purely to make
     * room for that icon (see its own ".cte_type{padding-left:30px}" rule), so leaving it in place
     * once the icon is gone would just be a dead gap in front of the name.
     *
     * The <script> has two jobs, both scoped to clicks on this table's one toggle link
     * (act=toggle&field=published -- tl_comments has no other toggleable field, see
     * DefaultOperationsListener::getToggleField()):
     * 1. Block the click outright (capture phase, before Contao's own inline onclick handler can
     *    run) when the row isn't published yet and its e-mail isn't confirmed -- mirrors
     *    tl_comments.published's save_callback, which would otherwise reject this same AJAX
     *    request server-side with no visible feedback (AjaxRequest.toggleField's background
     *    request has no error handling of its own, see core.js) after the icon has already
     *    optimistically flipped.
     * 2. Otherwise, update this row's own published badge to match -- Contao's toggle only
     *    updates the eye icon and .cte_type's published/unpublished class itself (core.js), it
     *    has no way to know this badge exists.
     */
    private function assetsOnce(): string
    {
        if (self::$assetsEmitted) {
            return '';
        }

        self::$assetsEmitted = true;

        return <<<'HTML'
            <style>
            .cte_type, .cte_type a,
            .cte_type.published, .cte_type.published a,
            .cte_type.unpublished, .cte_type.unpublished a { color: #000 !important; }
            .cte_type.published,
            .cte_type.unpublished,
            .cte_type.published.replied { background-image: none !important; padding-left: 6px !important; }
            </style>
            <script>
            (function () {
                if (window.__commentPubBadgeSync) { return; }
                window.__commentPubBadgeSync = true;

                document.addEventListener('click', function (e) {
                    var link = e.target.closest('a[href*="act=toggle"][href*="field=published"]');
                    if (!link) { return; }

                    var row = link.closest('tr');
                    var badge = row ? row.querySelector('[data-comment-pub-badge]') : null;
                    if (!badge) { return; }

                    var wasPublished = badge.dataset.pubState === 'published';
                    var emailConfirmed = badge.dataset.emailConfirmed === '1';

                    if (!wasPublished && !emailConfirmed) {
                        e.preventDefault();
                        e.stopPropagation();
                        alert('Dieser Kommentar kann erst veröffentlicht werden, wenn die E-Mail-Adresse bestätigt ist.');
                        return;
                    }

                    var nowPublished = !wasPublished;
                    badge.dataset.pubState = nowPublished ? 'published' : 'unpublished';
                    badge.textContent = nowPublished ? 'Veröffentlicht' : 'Nicht veröffentlicht';
                    badge.style.background = nowPublished ? '#000000' : '#d9d7d1';
                    badge.style.color = nowPublished ? '#ffffff' : '#000000';
                }, true);
            })();
            </script>
            HTML;
    }
}
