<?php

declare(strict_types=1);

namespace App\Comments;

use Contao\CommentsModel;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\NewsModel;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Resolves the live, absolute front-end URL a comment belongs to (for the double opt-in
 * confirmation e-mail/redirect, see CommentDoubleOptInListener and CommentConfirmController) and
 * whether that comment's archive/parent requires manual admin moderation on top of the e-mail
 * confirmation. Only tl_news is actually in use on this site today -- the comments bundle also
 * supports tl_calendar_events/tl_faq/tl_content/tl_page as a comment "source", but wiring those
 * up is out of scope until this project actually uses one of them; both methods simply return
 * null for anything else rather than guessing.
 */
final class CommentSourceUrlResolver
{
    public function __construct(private readonly ContentUrlGenerator $urlGenerator)
    {
    }

    public function resolveUrl(string $source, int $parentId): ?string
    {
        $news = $this->findNews($source, $parentId);

        if ($news === null) {
            return null;
        }

        try {
            return $this->urlGenerator->generate($news, [], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (ExceptionInterface) {
            return null;
        }
    }

    /**
     * The article's headline, for the confirmation e-mail's "Danke für deinen Kommentar zum
     * Artikel «...»" copy -- null for the same "not news, or the parent is gone" cases
     * resolveUrl() itself already returns null for, so the template can fall back to a generic
     * phrasing instead of emailing an empty «».
     */
    public function resolveTitle(string $source, int $parentId): ?string
    {
        return $this->findNews($source, $parentId)?->headline;
    }

    /**
     * Whether a comment on this source/parent additionally needs manual admin approval once the
     * e-mail is confirmed (the archive's own "moderate" setting) -- defaults to true (safer: stay
     * pending) for anything that isn't news or whose archive can't be resolved.
     */
    public function requiresModeration(string $source, int $parentId): bool
    {
        $news = $this->findNews($source, $parentId);
        $archive = $news?->getRelated('pid');

        if ($archive === null) {
            return true;
        }

        return (bool) $archive->moderate;
    }

    private function findNews(string $source, int $parentId): ?NewsModel
    {
        if ('tl_news' !== $source) {
            return null;
        }

        return NewsModel::findById($parentId);
    }
}
