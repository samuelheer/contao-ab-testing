<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\EventListener;

use Contao\CoreBundle\Event\SitemapEvent;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\PageModel;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Adds the A/B test pages to the XML sitemap. Contao only lists pages with
 * content composition there, which an A/B test page does not have.
 */
#[AsEventListener]
class SitemapListener
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly ContentUrlGenerator $urlGenerator,
    ) {
    }

    public function __invoke(SitemapEvent $event): void
    {
        $rootPageIds = array_map(\intval(...), $event->getRootPageIds());

        if ([] === $rootPageIds) {
            return;
        }

        $this->framework->initialize();

        $pages = $this->framework->getAdapter(PageModel::class)->findBy(['tl_page.type=?'], ['ab_testing']);

        foreach ($pages ?? [] as $page) {
            $page->loadDetails();

            if (!\in_array((int) $page->rootId, $rootPageIds, true) || !$this->isListable($page)) {
                continue;
            }

            try {
                $event->addUrlToDefaultUrlSet($this->urlGenerator->generate($page, [], UrlGeneratorInterface::ABSOLUTE_URL));
            } catch (ExceptionInterface) {
                // Skip pages without a valid URL
            }
        }
    }

    private function isListable(PageModel $page): bool
    {
        $time = time();

        return $page->published
            && (!$page->start || $page->start <= $time)
            && (!$page->stop || $page->stop > $time)
            && !$page->protected
            && !str_contains((string) $page->robots, 'noindex');
    }
}
