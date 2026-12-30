<?php

declare(strict_types=1);

namespace App\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FilesModel;
use Contao\Image\PictureConfiguration;
use Contao\Image\PictureConfigurationItem;
use Contao\Image\ResizeConfiguration;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement('velo_feature_photo', category: 'velo', template: 'content_element/velo_feature_photo')]
class VeloFeaturePhotoController extends AbstractContentElementController
{
    /**
     * Used for the lightbox only -- a visitor can open this at full viewport size on a large
     * retina monitor, so it gets the same generous 2400x2400 box as VeloGalleryController's own
     * "full" size (box mode never upscales, so a smaller upload just passes through untouched).
     * avif/webp ahead of plain jpeg/png -- quality for all three comes from the site-wide
     * config.yaml knob (avif 65 / webp 82 / jpeg 85, config/config.yaml, 2026-11-29), not set
     * per element.
     */
    private function fullPictureConfig(): PictureConfiguration
    {
        return (new PictureConfiguration())
            ->setSize(
                (new PictureConfigurationItem())->setResizeConfig(
                    (new ResizeConfiguration())
                        ->setWidth(2400)
                        ->setHeight(2400)
                        ->setMode(ResizeConfiguration::MODE_BOX)
                )
            )
            ->setFormats([
                PictureConfiguration::FORMAT_DEFAULT => ['avif', 'webp', PictureConfiguration::FORMAT_DEFAULT],
            ])
        ;
    }

    /**
     * Used for the inline .vw-feature-photo figure (the 2-up grid tile, 16:9 object-fit:cover)
     * -- until 2026-12-30 this reused fullPictureConfig()'s 2400x2400 box for both contexts, but
     * the grid tile only ever renders at roughly half of .vw-container's 1336px content width
     * (1400px --max-w minus 2x32px --gutter) minus the column gap, i.e. ~650px -- a UX review
     * flagged serving a 2400px-wide image into a ~650px slot (close to 4x more pixel area than
     * even 2x retina needs) as unnecessary payload, doubled since these are typically placed in
     * pairs. 1400px comfortably covers 2x retina at that rendered width with real headroom, same
     * "box mode never upscales" safety as the full size above.
     */
    private function inlinePictureConfig(): PictureConfiguration
    {
        return (new PictureConfiguration())
            ->setSize(
                (new PictureConfigurationItem())->setResizeConfig(
                    (new ResizeConfiguration())
                        ->setWidth(1400)
                        ->setHeight(1400)
                        ->setMode(ResizeConfiguration::MODE_BOX)
                )
            )
            ->setFormats([
                PictureConfiguration::FORMAT_DEFAULT => ['avif', 'webp', PictureConfiguration::FORMAT_DEFAULT],
            ])
        ;
    }

    public static function getSubscribedServices(): array
    {
        $services = parent::getSubscribedServices();
        $services[Studio::class] = Studio::class;

        return $services;
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $this->addDefaultDataToTemplate($template, $model->row());

        $template->set('eyebrow', $model->velo_eyebrow);
        $template->set('text', $model->velo_fp_text);

        $image = null;

        if ($model->velo_fp_image) {
            $file = FilesModel::findByUuid($model->velo_fp_image);

            if (null !== $file) {
                $studio = $this->container->get(Studio::class);
                $inline = $studio->createFigureBuilder()->fromFilesModel($file)->setSize($this->inlinePictureConfig())->buildIfResourceExists();
                $full = $studio->createFigureBuilder()->fromFilesModel($file)->setSize($this->fullPictureConfig())->buildIfResourceExists();

                if (null !== $inline && null !== $full) {
                    $image = [
                        'inline' => [
                            'img' => $inline->getImage()->getImg(),
                            'sources' => $inline->getImage()->getSources(),
                        ],
                        'full' => [
                            'img' => $full->getImage()->getImg(),
                            'sources' => $full->getImage()->getSources(),
                        ],
                    ];
                }
            }
        }

        $template->set('image', $image);
        $template->set('img_alt', $model->velo_fp_alt);

        return $template->getResponse();
    }
}
