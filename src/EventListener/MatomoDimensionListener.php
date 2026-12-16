<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\EventListener;

use Bastibuck\ABTesting\SelectedVariant;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Event\LayoutEvent;
use Contao\StringUtil;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

/**
 * Reports the delivered variant to Matomo as custom dimension, if a dimension
 * ID is configured in the A/B test page.
 *
 * The snippet is added to the <head>, i.e. before the Matomo tracking code
 * calls "trackPageView" at the end of the page.
 */
class MatomoDimensionListener
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Environment $twig,
    ) {
    }

    /**
     * Pages with a legacy layout (fe_page).
     */
    #[AsHook('generatePage')]
    public function onGeneratePage(): void
    {
        $this->addTrackingCode();
    }

    /**
     * Pages with a modern (Twig) layout.
     */
    #[AsEventListener]
    public function onLayout(LayoutEvent $event): void
    {
        $this->addTrackingCode();
    }

    private function addTrackingCode(): void
    {
        $selection = $this->requestStack->getCurrentRequest()?->attributes->get(SelectedVariant::REQUEST_ATTRIBUTE);

        if (!$selection instanceof SelectedVariant) {
            return;
        }

        $dimension = (int) $selection->testPage->ab_matomo_dimension;

        if ($dimension < 1) {
            return;
        }

        $GLOBALS['TL_HEAD']['ab_testing_matomo'] = $this->twig->render('@Contao/ab_testing/matomo_dimension.html.twig', [
            'dimension' => $dimension,
            'variant' => StringUtil::decodeEntities($selection->variantPage->title),
            'selection' => $selection,
        ]);
    }
}
