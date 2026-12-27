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
     * Same 2400x2400 box as VeloGalleryController's "full" size (and the same reasoning): this
     * single photo is shown both inline (.vw-feature-photo img, 16:9 object-fit:cover) and at
     * full size in the same .vw-lightbox component the gallery itself uses, so one generous box
     * covers both without ever serving the uploaded original outright (box mode never upscales,
     * so a smaller upload just passes through untouched). avif/webp ahead of plain jpeg/png --
     * quality for all three comes from the site-wide config.yaml knob (avif 65 / webp 82 /
     * jpeg 85, config/config.yaml, 2026-11-29), not set per element.
     */
    private function pictureConfig(): PictureConfiguration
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
                $figure = $studio->createFigureBuilder()->fromFilesModel($file)->setSize($this->pictureConfig())->buildIfResourceExists();

                if (null !== $figure) {
                    $image = [
                        'img' => $figure->getImage()->getImg(),
                        'sources' => $figure->getImage()->getSources(),
                    ];
                }
            }
        }

        $template->set('image', $image);
        $template->set('img_alt', $model->velo_fp_alt);

        return $template->getResponse();
    }
}
