<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Comments\CommentSourceUrlResolver;
use Contao\CommentsModel;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\PageModel;
use Contao\System;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Sends "your comment was published" to the commenter's own e-mail address the moment a
 * comment's 'published' field genuinely transitions from false to true -- not on every save that
 * merely repeats an already-published value. Modelled directly on VeloWetzikon_Backend's own
 * ReportModerationService::update() + report_published.html.twig/.txt.twig (same wording pattern,
 * same bulletproof-table e-mail shell), adapted for comments being optionally anonymous (the
 * "Hallo {{ name }}" paragraph is simply omitted when there's no name, same as the confirmation
 * e-mail already does -- see comment_published.html.twig/.txt.twig).
 *
 * Deliberately a plain notify(CommentsModel) method, not a hook/event listener itself -- 'published'
 * can become true from two genuinely different places, neither of which is a single shared choke
 * point:
 * - CommentDoubleOptInListener::onKernelRequest(), when an archive WITHOUT moderation auto-
 *   publishes a comment right after its e-mail is confirmed. That call goes through
 *   CommentsModel::save() directly (a plain Model write, not a backend form submission), which
 *   never fires any tl_comments DCA save_callback at all.
 * - tl_comments.published's own save_callback (contao/dca/tl_comments.php), when an admin
 *   manually publishes a moderated comment in the backend edit view or via the list's toggle
 *   icon -- the one path that DOES go through Contao's DC_Table/widget save machinery, and so is
 *   the only place a save_callback can observe it at all.
 * Both call sites already know (or can cheaply check) whether this is a genuine false -> true
 * transition before calling this method, so this class itself doesn't need to re-derive that --
 * it only builds and sends the e-mail (2026-12-26).
 *
 * getInstance() exists purely for the DCA save_callback call site (contao/dca/tl_comments.php): a
 * plain array callback living in a DCA file has no constructor to inject this service into, and
 * every App\ service in this project is private by default (no services.yaml -- tried adding one
 * just to mark this one service public, which broke autowiring project-wide: Contao's own
 * App-bundle only auto-registers src/* as long as NO project services.yaml exists at all, the
 * moment one appears it defers entirely to what that file declares instead, the same "config.yaml
 * existing means you own bundle config now" convention this project's own config.yaml already
 * documents for framework.mailer). System::importStatic() -- what every other DCA array callback
 * in this project already goes through -- falls back to calling a class's own getInstance() when
 * the container doesn't have() it, which is exactly the officially-supported extension point for
 * this situation rather than fighting the container directly (2026-12-26).
 */
class CommentPublishedNotificationListener
{
    public function __construct(
        private readonly CommentSourceUrlResolver $urlResolver,
        private readonly ContentUrlGenerator $urlGenerator,
        private readonly RequestStack $requestStack,
        private readonly MailerInterface $mailer,
    ) {
    }

    public static function getInstance(): self
    {
        $container = System::getContainer();
        $urlGenerator = $container->get('contao.routing.content_url_generator');

        return new self(
            new CommentSourceUrlResolver($urlGenerator),
            $urlGenerator,
            $container->get('request_stack'),
            $container->get('mailer'),
        );
    }

    public function notify(CommentsModel $comment): void
    {
        $articleUrl = $this->urlResolver->resolveUrl($comment->source, (int) $comment->parent);

        if (null === $articleUrl || !$comment->email) {
            // Unknown/unsupported source, or -- shouldn't happen given the double opt-in already
            // required a real address to get this far, but the type system doesn't know that --
            // no e-mail to send to. An admin can still see the comment is live in the backend.
            return;
        }

        $articleTitle = $this->urlResolver->resolveTitle($comment->source, (int) $comment->parent);

        $request = $this->requestStack->getCurrentRequest();
        $siteUrl = $request?->getSchemeAndHttpHost().'/' ?? 'https://velofreundliches-wetzikon.ch/';

        $impressumPage = PageModel::findByIdOrAlias('impressum');
        $impressumUrl = $impressumPage ? $this->urlGenerator->generate($impressumPage, [], UrlGeneratorInterface::ABSOLUTE_URL) : $siteUrl;

        $subject = null !== $articleTitle
            ? \sprintf('Dein Kommentar zu «%s» wurde veröffentlicht', $articleTitle)
            : 'Dein Kommentar wurde veröffentlicht';

        $email = (new TemplatedEmail())
            ->from(new Address('notifications@velofreundliches-wetzikon.ch', 'Velofreundliches Wetzikon'))
            ->to((string) $comment->email)
            ->subject($subject)
            ->htmlTemplate('emails/comment_published.html.twig')
            ->textTemplate('emails/comment_published_text.twig')
            ->context([
                'name' => (string) ($comment->name ?? ''),
                'articleTitle' => $articleTitle,
                'articleUrl' => $articleUrl,
                'siteUrl' => $siteUrl,
                'impressumUrl' => $impressumUrl,
            ])
        ;

        $this->mailer->send($email);
    }
}
