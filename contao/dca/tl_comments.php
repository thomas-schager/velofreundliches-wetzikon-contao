<?php

declare(strict_types=1);

// Tracks whether the commenter's own e-mail address has been confirmed via the double opt-in
// link sent on submission (see src/EventListener/CommentDoubleOptInListener.php). Independent of
// this same table's own 'published' field (the archive's moderation gate): a comment only ever
// becomes publicly visible once BOTH are true. Purely a visibility aid for admins reviewing the
// backend list/edit view -- the opt-in token itself (contao.opt_in, 'ccnf' prefix) is the actual
// source of truth at confirm-time, this column is not re-verified against it afterwards.
$GLOBALS['TL_DCA']['tl_comments']['fields']['email_confirmed'] = [
    'label'     => ['E-Mail bestätigt', 'Wurde die E-Mail-Adresse per Bestätigungslink verifiziert?'],
    // Same pattern as tl_news.published's own 'filter' => true -- adds a "ja/nein" dropdown to
    // the backend list's panel (/contao?do=comments), so an admin can narrow the grid to just
    // unconfirmed (or confirmed) comments instead of having to scan every row by eye.
    'filter'    => true,
    'inputType' => 'checkbox',
    // Replaces the checkbox in the edit view with a read-only status pill -- an admin ticking
    // this themselves would be "confirming" an e-mail address they don't own, the opposite of
    // what the double opt-in (CommentDoubleOptInListener) is for. See
    // App\Dca\CommentEmailConfirmedField for why 'inputType' above is left in place regardless
    // (2026-12-26).
    'input_field_callback' => [\App\Dca\CommentEmailConfirmedField::class, 'render'],
    'eval'      => ['tl_class' => 'w50', 'doNotCopy' => true],
    'sql'       => ['type' => 'boolean', 'default' => false],
];

$GLOBALS['TL_DCA']['tl_comments']['palettes']['default'] = str_replace(
    '{publish_legend},published',
    '{publish_legend},published,email_confirmed',
    $GLOBALS['TL_DCA']['tl_comments']['palettes']['default'],
);

// Vendor's own 'name' field is 'mandatory' => true (see comments-bundle's tl_comments.php DCA) --
// this is the BACKEND edit view's own field definition, a completely separate thing from the
// public comment form's widget (Comments.php builds that one itself at submit time; made optional
// there via CommentOptionalNameListener's getAttributesFromDca hook, deliberately scoped to NOT
// touch any DCA-driven field like this one). Left mandatory here, an admin couldn't save a
// perfectly legitimate, already-submitted nameless comment without typing a name in themselves
// (reported live against /contao?do=comments&table=tl_comments&act=edit&id=26, 2026-12-26).
$GLOBALS['TL_DCA']['tl_comments']['fields']['name']['eval']['mandatory'] = false;

// Same server-side guard as the 'published' save_callback below, but preventive instead of
// after-the-fact: disables the "Veröffentlicht" checkbox outright in the edit view while the
// e-mail isn't confirmed, so an admin can't even tick it and then hit the save_callback's error --
// matches the list view's own click-blocking (CommentListLabel's injected script) one interaction
// surface earlier. Needs the record's current state BEFORE the field renders, which plain DCA
// eval arrays can't express conditionally on their own -- onload_callback is the standard Contao
// pattern for "look up the record, then adjust TL_DCA for this one request" (fires once per
// edit-view load, early enough to affect every field's own row() call that follows). Deliberately
// NOT also disabling the field for 'editAll' (multi-edit): tl_comments has no realistic multi-edit
// entry point in this backend, so that path is left exactly as the save_callback alone protects it
// (2026-12-26).
$GLOBALS['TL_DCA']['tl_comments']['config']['onload_callback'][] = static function (\Contao\DataContainer $dc): void {
    if ('edit' !== \Contao\Input::get('act') || !($id = \Contao\Input::get('id'))) {
        return;
    }

    $comment = \Contao\CommentsModel::findById($id);

    if (null !== $comment && !$comment->email_confirmed) {
        $GLOBALS['TL_DCA']['tl_comments']['fields']['published']['eval']['disabled'] = true;
        $GLOBALS['TL_DCA']['tl_comments']['fields']['published']['label'][1] =
            ($GLOBALS['TL_DCA']['tl_comments']['fields']['published']['label'][1] ?? $GLOBALS['TL_LANG']['tl_comments']['published'][1] ?? '')
            .' Kann erst aktiviert werden, sobald die E-Mail-Adresse bestätigt ist (siehe Feld unten).';
    }
};

// Per-row visibility alongside the filter above: a small badge appended to each row's existing
// markup so the confirmation state is visible at a glance without opening a row or applying the
// filter. See App\Dca\CommentListLabel for why this wraps rather than replaces the vendor
// callback's own row rendering.
$GLOBALS['TL_DCA']['tl_comments']['list']['label']['label_callback'] = [\App\Dca\CommentListLabel::class, 'render'];

// Replaces the vendor default (104px) -- CommentListLabel now shortens the comment preview to a
// fixed character count itself (StringUtil::substrHtml, predictable regardless of line-wrap
// width) before handing it to listComments(), so the pixel-height clipping this value drives
// (and its "Bereich öffnen" expand button) would otherwise double up on top of that, truncating
// a preview that's already short enough to not need it, or that already ends with "…".
$GLOBALS['TL_DCA']['tl_comments']['list']['sorting']['limitHeight'] = 0;

// Safety net alongside the automatic gate in CommentDoubleOptInListener and the onload_callback
// above: even if 'published' somehow still ends up getting submitted unconfirmed -- a disabled
// field being POSTed anyway despite the browser not normally doing that, or the list view's own
// AJAX toggle (act=toggle), which goes through this same save_callback but isn't affected by the
// eval['disabled'] above at all -- this still rejects the save server-side. "E-Mail bestätigt" can
// no longer be ticked manually at all (see App\Dca\CommentEmailConfirmedField), so this can now
// only ever be satisfied by the real double opt-in confirmation (2026-12-26).
$GLOBALS['TL_DCA']['tl_comments']['fields']['published']['save_callback'][] = static function (mixed $value, \Contao\DataContainer $dc) {
    if ($value && !($dc->activeRecord->email_confirmed ?? false)) {
        throw new \Exception('Dieser Kommentar kann erst veröffentlicht werden, wenn die E-Mail-Adresse bestätigt ist.');
    }

    return $value;
};

// Sends the "your comment was published" e-mail (CommentPublishedNotificationListener) the OTHER
// way 'published' can become true -- an admin manually publishing a moderated comment in the
// backend. This is a separate save_callback, not more logic bolted onto the guard above, so a
// future change to one can't accidentally affect the other. $dc->activeRecord->published is
// still the OLD value here (this save hasn't committed yet) -- comparing it against $value is
// exactly how to tell a genuine false -> true transition apart from a redundant save that merely
// repeats an already-published row, the same distinction CommentDoubleOptInListener::
// onKernelRequest() gets for free from its own isConfirmed() guard (2026-12-26).
$GLOBALS['TL_DCA']['tl_comments']['fields']['published']['save_callback'][] = static function (mixed $value, \Contao\DataContainer $dc) {
    if ($value && !($dc->activeRecord->published ?? false)) {
        $comment = \Contao\CommentsModel::findById($dc->id);

        if (null !== $comment) {
            // System::importStatic(), not ->getContainer()->get() directly -- this service is
            // private (see its own getInstance()'s doc comment for why that's deliberate), and
            // importStatic() is what falls back to a class's own getInstance() in that case,
            // same as every other array-style DCA callback in this project already goes through.
            \Contao\System::importStatic(\App\EventListener\CommentPublishedNotificationListener::class)->notify($comment);
        }
    }

    return $value;
};
