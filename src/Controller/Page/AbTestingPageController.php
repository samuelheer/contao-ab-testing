<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\Controller\Page;

use Bastibuck\ABTesting\Assignment\Experiment;
use Bastibuck\ABTesting\Assignment\VariantAssigner;
use Bastibuck\ABTesting\SelectedVariant;
use Contao\CoreBundle\Controller\AbstractController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsPage;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Routing\Page\PageRegistry;
use Contao\PageModel;
use Contao\StringUtil;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Renders one of the selected variant pages under the URL of the A/B test page.
 *
 * New visitors are distributed evenly (round robin), returning visitors are
 * recognized by a cookie and get the variant they have seen before.
 */
#[AsPage(type: 'ab_testing', contentComposition: false)]
class AbTestingPageController extends AbstractController
{
    public function __construct(
        private readonly PageRegistry $pageRegistry,
        private readonly HttpKernelInterface $httpKernel,
        private readonly VariantAssigner $assigner,
        private readonly LoggerInterface|null $logger = null,
    ) {
    }

    public function __invoke(PageModel $pageModel, Request $request): Response
    {
        $variants = $this->getPublishedVariants($pageModel);

        if ([] === $variants) {
            $this->logger?->error(\sprintf('A/B test page ID %s has no published variant', $pageModel->id));

            throw new PageNotFoundException('No published variant found');
        }

        // Cookie and cache headers are added by the AssignmentResponseListener
        $assignment = $this->assigner->assign(new Experiment(
            PageModel::getTable(),
            (int) $pageModel->id,
            'ab_lastPage',
            array_keys($variants),
            (string) $pageModel->ab_cookie_name,
            (int) $pageModel->ab_cookie_expires,
            (int) $pageModel->ab_lastPage,
        ));

        $selection = new SelectedVariant($pageModel, $variants[$assignment->variantId], $assignment->returningVisitor);

        return $this->renderVariant($request, $selection);
    }

    /**
     * @return array<int, PageModel> The published variants in configured order, keyed by page ID
     */
    private function getPublishedVariants(PageModel $pageModel): array
    {
        $pageAdapter = $this->getContaoAdapter(PageModel::class);
        $variants = [];

        foreach (StringUtil::deserialize($pageModel->ab_pages, true) as $id) {
            $variant = $pageAdapter->findPublishedById((int) $id);

            // An A/B test page cannot be a variant (of itself or another test), this could loop endlessly
            if ($variant instanceof PageModel && 'ab_testing' !== $variant->type) {
                $variants[(int) $variant->id] = $variant;
            }
        }

        return $variants;
    }

    /**
     * Lets the variant render itself with its own page controller, the same way
     * the Contao core renders its error pages.
     */
    private function renderVariant(Request $request, SelectedVariant $selection): Response
    {
        // Work on a detached copy, the settings below only apply to this response
        $variant = $selection->variantPage->loadDetails()->cloneDetached();

        // The URL belongs to the A/B test page, so its robots setting applies
        $variant->robots = $selection->testPage->robots ?: 'index,follow';

        // The content changes with every visitor, keep it out of the search index
        $variant->noSearch = true;
        $variant->searchIndexer = 'never_index';

        $route = $this->pageRegistry->getRoute($variant);

        $subRequest = $request->duplicate(null, null, [
            ...$route->getDefaults(),
            SelectedVariant::REQUEST_ATTRIBUTE => $selection,
        ]);

        return $this->httpKernel->handle($subRequest, HttpKernelInterface::SUB_REQUEST, false);
    }
}
