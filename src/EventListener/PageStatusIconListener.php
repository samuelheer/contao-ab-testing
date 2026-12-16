<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;

/**
 * Shows the A/B test icon in the page tree. Contao falls back to the icon of
 * a regular page ("regular_2.svg" etc.) for page types it does not know.
 */
#[AsHook('getPageStatusIcon')]
class PageStatusIconListener
{
    public function __invoke(object $page, string $image): string
    {
        if ('ab_testing' !== $page->type) {
            return $image;
        }

        return 'bundles/bastibuckabtesting/'.str_replace('regular', 'ab_testing', $image);
    }
}
