<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Comments\CommentSourceUrlResolver;
use Contao\Comments;
use Contao\CommentsModel;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\Database;
use Contao\PageModel;
use Contao\System;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Double opt-in for comments: makes sure a published comment really came from the e-mail address
 * its author typed in, by gating publication on a confirmation link -- reuses Contao's own
 * contao.opt_in service (the same primitive the comments bundle itself already uses for its
 * "notify me of new comments" subscription confirmation, see Comments::addCommentsSubscription())
 * rather than inventing a second token mechanism.
 *
 * Two listeners, two moments:
 * - onAddComment (addComment hook, fires once a new comment is saved): immediately forces the
 *   just-inserted row back to unpublished regardless of the archive's own "moderate" setting --
 *   nothing is ever auto-published purely because moderation happened to be off, since that
 *   would skip the e-mail check entirely -- then creates and sends the opt-in token.
 * - onKernelRequest (kernel.request, fires on every request): checks for our own
 *   ?confirmComment=<token> query parameter, confirms the opt-in token if valid, flips
 *   email_confirmed, and -- only if the archive doesn't ALSO require manual admin moderation --
 *   publishes the comment and runs the existing "notify subscribers" step Comments.php would
 *   otherwise have run immediately. Always redirects back to the comment's own page afterwards.
 *
 *   This deliberately does NOT use the legacy 'generatePage' hook (fired from
 *   Contao\PageRegular::prepare()) the way an earlier version of this listener did -- this site's
 *   layouts use Contao 5's "modern" content-composition rendering (see
 *   AbstractPageController::renderPage()/handleModernLayout()), which never instantiates
 *   PageRegular and so never fires that hook at all. Confirmed by tracing a live request: the
 *   hook loop in PageRegular::prepare() was simply never reached. A raw kernel.request listener
 *   has no dependency on which page-rendering path Contao picks, so it can't break the same way
 *   again if the layout type changes (2026-11-30).
 *
 * Deliberately does NOT attempt to suppress or rewrite the admin "new comment" notification
 * e-mail Comments.php sends unconditionally a few lines after the addComment hook fires -- there
 * is no hook point before that happens. When an archive has moderation off, that e-mail's wording
 * assumes the comment is already live; in reality it's now pending e-mail confirmation first.
 * Harmless (the admin just finds out slightly before it's actually visible), not worth the much
 * larger change (fully decorating/overriding the Comments class) it would take to fix.
 */
class CommentDoubleOptInListener
{
    private const TOKEN_PREFIX = 'ccnf';

    // Matches VeloWetzikon_Backend's own ReportSubmissionService::CONFIRMATION_TTL_HOURS exactly
    // (48, not Contao's own OptIn::create() default of 24) -- one named constant, used both for
    // the actual token expiry below and for the 'ttlHours' copy in the e-mail templates, so the
    // two can't drift apart the way a hardcoded "24" in two separate places could (2026-12-21).
    private const TOKEN_TTL_HOURS = 48;

    public function __construct(
        private readonly CommentSourceUrlResolver $urlResolver,
        private readonly ContaoFramework $framework,
        private readonly ContentUrlGenerator $urlGenerator,
        private readonly RequestStack $requestStack,
        private readonly MailerInterface $mailer,
        private readonly CommentPublishedNotificationListener $publishedNotifier,
    ) {
    }

    #[AsHook('addComment')]
    public function onAddComment(int $insertId, array $arrSet, Comments $comments): void
    {
        // published is a real boolean column (see tl_comments's own DCA), not the legacy
        // varchar '' / '1' convention some older Contao fields still use.
        Database::getInstance()
            ->prepare('UPDATE tl_comments SET published=0 WHERE id=?')
            ->execute($insertId)
        ;

        $url = $this->urlResolver->resolveUrl($arrSet['source'], (int) $arrSet['parent']);

        if (null === $url) {
            // Unknown/unsupported source -- nothing to link back to, so nothing we can safely
            // auto-confirm either; an admin can still publish it manually in the backend.
            return;
        }

        $optIn = System::getContainer()->get('contao.opt_in');
        $token = $optIn->create(
            self::TOKEN_PREFIX,
            (string) $arrSet['email'],
            ['tl_comments' => [$insertId]],
            new \DateTime('+'.self::TOKEN_TTL_HOURS.' hours'),
        );

        $separator = str_contains($url, '?') ? '&' : '?';
        $confirmUrl = $url . $separator . 'confirmComment=' . $token->getIdentifier();

        // Does NOT call $token->send() -- that method hardcodes Contao's own legacy Email class
        // (plain text only, From taken from $GLOBALS['TL_ADMIN_EMAIL']/TL_ADMIN_NAME, i.e. the
        // backend's "Administrator e-mail address" system setting) with no way to attach an HTML
        // part. Sending via Symfony Mailer's TemplatedEmail directly instead gives this e-mail the
        // same bulletproof-table HTML (+ plain-text fallback) as VeloWetzikon_Backend's own
        // confirmation e-mails -- see templates/emails/comment_confirmation.html.twig/.txt.twig
        // and VeloWetzikon_Design_Tokens/design-system/email.html for the shared pattern. From is
        // therefore set explicitly here too, matching the Backend project's own Address literal,
        // rather than relying on the system setting (2026-11-30).
        $request = $this->requestStack->getCurrentRequest();
        $siteUrl = $request?->getSchemeAndHttpHost().'/' ?? 'https://velofreundliches-wetzikon.ch/';

        $impressumPage = PageModel::findByIdOrAlias('impressum');
        $impressumUrl = $impressumPage ? $this->urlGenerator->generate($impressumPage, [], UrlGeneratorInterface::ABSOLUTE_URL) : $siteUrl;

        // Same resolution the e-mail body's own "zum Artikel «...»" clause uses (see the Twig
        // templates) -- read once here too so the subject line can name the article as well,
        // rather than resolving it twice. Falls back to the old generic subject if it's null (an
        // unsupported/unresolvable source -- see CommentSourceUrlResolver's own doc comment),
        // same as the body already falls back to dropping its "zum Artikel" clause entirely
        // (2026-12-26).
        $articleTitle = $this->urlResolver->resolveTitle($arrSet['source'], (int) $arrSet['parent']);
        $subject = null !== $articleTitle
            ? \sprintf('Bitte bestätige deinen Kommentar zu «%s»', $articleTitle)
            : 'Bitte bestätige deinen Kommentar auf velofreundliches-wetzikon.ch';

        $email = (new TemplatedEmail())
            ->from(new Address('notifications@velofreundliches-wetzikon.ch', 'Velofreundliches Wetzikon'))
            ->to((string) $arrSet['email'])
            ->subject($subject)
            ->htmlTemplate('emails/comment_confirmation.html.twig')
            ->textTemplate('emails/comment_confirmation_text.twig')
            ->context([
                'name' => (string) ($arrSet['name'] ?? ''),
                'articleTitle' => $articleTitle,
                'confirmUrl' => $confirmUrl,
                'siteUrl' => $siteUrl,
                'impressumUrl' => $impressumUrl,
                'ttlHours' => self::TOKEN_TTL_HOURS,
            ])
        ;

        $this->mailer->send($email);

        // Mirrors Comments::renderCommentForm()'s own moderate-flash (same flash key, same
        // template support already in mod_comment_form.html.twig) -- if moderation is ALSO on
        // for this archive, that code runs a few lines later and overwrites this with its own
        // generic "awaiting approval" text, which is still roughly accurate. If moderation is
        // off, this is the only message the commenter ever sees (vendor code sets none in that
        // case, since it normally assumes the comment is already live).
        System::getContainer()->get('request_stack')->getSession()->getFlashBag()->set(
            'comment_added',
            'Danke für deinen Kommentar! Bitte bestätige noch deine E-Mail-Adresse über den Link, den wir dir gerade geschickt haben -- erst danach wird er veröffentlicht.',
        );
    }

    #[AsEventListener(event: 'kernel.request')]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $token = $request->query->get('confirmComment');

        if (!$token) {
            return;
        }

        // Comment/News models and Comments::notifyCommentsSubscribers() below all go through
        // Contao's legacy framework (Model/Registry/Database), which isn't booted by default this
        // early in the request -- same defensive call AbstractPageController::getLayout() makes
        // before touching a legacy model. Idempotent if something already initialised it.
        $this->framework->initialize();

        $optIn = System::getContainer()->get('contao.opt_in');
        $optInToken = $optIn->find($token);

        if (null === $optInToken || !str_starts_with($optInToken->getIdentifier(), self::TOKEN_PREFIX.'-')) {
            // Unknown token -- still redirect (to this same URL, minus the token) so the visitor
            // sees the "link ungültig" modal instead of a silently unconfirmed comment form.
            $event->setResponse($this->redirectWithStatus($request, 'invalid'));

            return;
        }

        if (!$optInToken->isValid()) {
            // isValid() is false either because the TOKEN_TTL_HOURS window passed without ever
            // confirming, or
            // because a newer token for the same comment superseded this one (e.g. a second
            // confirmation e-mail was sent) -- both read the same to the commenter: this link no
            // longer works. A token that WAS confirmed stays valid for 3 years (see
            // OptInToken::confirm()), so this branch can only mean "never confirmed, now dead".
            $event->setResponse($this->redirectWithStatus($request, 'expired'));

            return;
        }

        $related = $optInToken->getRelatedRecords();
        $commentId = $related['tl_comments'][0] ?? null;
        $comment = null !== $commentId ? CommentsModel::findById($commentId) : null;

        if (null === $comment) {
            $event->setResponse($this->redirectWithStatus($request, 'invalid'));

            return;
        }

        if (!$optInToken->isConfirmed()) {
            $optInToken->confirm();

            $comment->email_confirmed = true;

            if (!$this->urlResolver->requiresModeration($comment->source, (int) $comment->parent)) {
                $comment->published = true;
            }

            $comment->save();

            if ($comment->published) {
                Comments::notifyCommentsSubscribers($comment);

                // Reaches here only once per comment (gated by the isConfirmed() check above) and
                // only when published was just set to true a few lines up from false (it starts
                // false in onAddComment() and nothing else can have changed it before this point)
                // -- a genuine transition, not a repeat (2026-12-26).
                $this->publishedNotifier->notify($comment);
            }
        }

        $backUrl = $this->urlResolver->resolveUrl($comment->source, (int) $comment->parent);
        $status = $comment->published ? 'confirmed' : 'moderation';

        $event->setResponse($this->redirectWithStatus($request, $status, $backUrl));
    }

    /**
     * Builds the redirect target (defaulting to the current URL, minus the confirmComment token)
     * plus a ?commentConfirm=<status> flag that the modal in page/layout/velo.html.twig's
     * end_of_body script picks up on the next page load to show the matching message.
     */
    private function redirectWithStatus(Request $request, string $status, ?string $url = null): RedirectResponse
    {
        if (null === $url) {
            $query = $request->query->all();
            unset($query['confirmComment']);
            $qs = http_build_query($query);
            $url = $request->getSchemeAndHttpHost().$request->getBasePath().$request->getPathInfo().($qs ? '?'.$qs : '');
        }

        $separator = str_contains($url, '?') ? '&' : '?';

        return new RedirectResponse($url.$separator.'commentConfirm='.$status);
    }
}
