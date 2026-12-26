<?php

declare(strict_types=1);

// Comments-bundle's own MSC.com_email ("E-Mail (wird nicht veröffentlicht)") doubles as both the
// field label AND the field-note text at once -- too long for a label on its own line. Shortened
// to just "E-Mail"; the "not published" explanation (plus why it's collected at all -- the
// double opt-in confirmation link) now lives in its own <p class="field-note"> instead, added
// via mod_comment_form.html.twig right after this field specifically, matching
// VeloWetzikon_Backend's own field-note pattern. Global MSC key, but comments-bundle is its only
// user (confirmed via grep across vendor/contao), so this can't affect anything else.
$GLOBALS['TL_LANG']['MSC']['com_email'] = 'E-Mail';

// Matches VeloWetzikon_Backend's own "Name (optional)" label wording -- goes with
// CommentOptionalNameListener (src/EventListener/), which is what actually makes the field
// optional to submit; this is just the matching label text. Plain text, not a styled
// <span class="field-optional"> the way Backend's own label markup does it: the widget's label
// is rendered through Contao's Twig template for this widget type (form_text.html.twig), using
// the insert_tag_raw filter -- that filter only PRESERVES an already-safe value's safety, it does
// not mark a plain string safe, so Twig's autoescape still HTML-escapes this value like any other
// string. A span embedded here would show up as literal escaped text in the label instead of
// rendering, so this stays plain text rather than fighting the escaper for a one-word styling
// difference (2026-12-21). Global MSC key, but comments-bundle is its only user (confirmed via
// grep across vendor/contao), so this can't affect anything else.
$GLOBALS['TL_LANG']['MSC']['com_name'] = 'Name (optional)';
