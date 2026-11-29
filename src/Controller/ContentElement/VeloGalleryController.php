<?php

declare(strict_types=1);

namespace App\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\FilesModel;
use Contao\Image\PictureConfiguration;
use Contao\Image\PictureConfigurationItem;
use Contao\Image\ResizeConfiguration;
use Contao\StringUtil;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement('velo_gallery', category: 'velo', template: 'content_element/velo_gallery')]
class VeloGalleryController extends AbstractContentElementController
{
    /**
     * Shared by the main display and the lightbox (both show the same image, just at different
     * CSS sizes -- see .vw-gallery__main max-height:480px and .vw-lightbox__img max-width:92vw/
     * max-height:88vh in site.css). 2400x2400 box comfortably covers the lightbox on a large
     * desktop monitor at retina density without serving the uploaded original outright; box mode
     * never upscales, so this only matters for uploads above 1920px -- today's actual gallery
     * photos (1280x720) render identically either way (see 2026-11-29 size/quality comparison).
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
     * Matches .vw-gallery__thumb img's 72x72 display box (object-fit: cover) at roughly retina
     * density.
     */
    private function thumbPictureConfig(): PictureConfiguration
    {
        return (new PictureConfiguration())
            ->setSize(
                (new PictureConfigurationItem())->setResizeConfig(
                    (new ResizeConfiguration())
                        ->setWidth(160)
                        ->setHeight(160)
                        ->setMode(ResizeConfiguration::MODE_CROP)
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

        $rows = StringUtil::deserialize($model->velo_gallery_images, true);
        $studio = $this->container->get(Studio::class);
        $images = [];

        foreach ($rows as $row) {
            if (empty($row['src'])) {
                continue;
            }

            $file = FilesModel::findByUuid($row['src']);

            if (null === $file) {
                continue;
            }

            $full = $studio->createFigureBuilder()->fromFilesModel($file)->setSize($this->fullPictureConfig())->buildIfResourceExists();
            $thumb = $studio->createFigureBuilder()->fromFilesModel($file)->setSize($this->thumbPictureConfig())->buildIfResourceExists();

            if (null === $full || null === $thumb) {
                continue;
            }

            $images[] = [
                'alt' => $row['alt'] ?: '',
                'full' => [
                    'img' => $full->getImage()->getImg(),
                    'sources' => $full->getImage()->getSources(),
                ],
                'thumb' => [
                    'img' => $thumb->getImage()->getImg(),
                    'sources' => $thumb->getImage()->getSources(),
                ],
            ];
        }

        $template->set('images', $images);

        return $template->getResponse();
    }
}
