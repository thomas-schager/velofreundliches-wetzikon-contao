<?php

declare(strict_types=1);

namespace App\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Werde Unterstützer:in" signup section -- fully static copy (see velo_signup.html.twig),
 * no backend fields at all (same pattern as Velo404Controller). Frontend-only for now: the
 * template's inline <script> validates the e-mail field and the Sicherheitsfrage and shows a
 * success state on the client, but there is no backend/API call yet -- nothing is actually
 * submitted or persisted.
 */
#[AsContentElement('velo_signup', category: 'velo', template: 'content_element/velo_signup')]
class VeloSignupController extends AbstractContentElementController
{
    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        return $template->getResponse();
    }
}
