<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\Controller\Page;

use Bastibuck\ABTesting\SelectedVariant;
use Contao\CoreBundle\Controller\AbstractController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsPage;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Routing\Page\PageRegistry;
use Contao\PageModel;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Cookie;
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
        private readonly Connection $connection,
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

        $cookieName = (string) $pageModel->ab_cookie_name;
        $knownVariantId = $this->getVariantIdFromCookie($request, $cookieName);
        $variant = null !== $knownVariantId ? ($variants[$knownVariantId] ?? null) : null;
        $returningVisitor = null !== $variant;

        if (!$returningVisitor) {
            $variant = $this->getNextVariant($pageModel, $variants);
        }

        $response = $this->renderVariant($request, new SelectedVariant($pageModel, $variant, $returningVisitor));

        if ('' !== $cookieName) {
            $response->headers->setCookie($this->createCookie($request, $pageModel, $variant));
        }

        // The response differs per visitor, it must never end up in a shared cache
        $response->headers->set('Cache-Control', 'no-cache, no-store');

        return $response->setPrivate();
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

    private function getVariantIdFromCookie(Request $request, string $cookieName): int|null
    {
        if ('' === $cookieName) {
            return null;
        }

        // Read the raw value: anything but a page ID (e.g. an array) counts as "no cookie"
        $value = $request->cookies->all()[$cookieName] ?? null;

        return \is_string($value) && ctype_digit($value) ? (int) $value : null;
    }

    /**
     * Round robin: take the variant after the one that was delivered last.
     *
     * @param non-empty-array<int, PageModel> $variants
     */
    private function getNextVariant(PageModel $pageModel, array $variants): PageModel
    {
        $ids = array_keys($variants);
        $lastPosition = array_search((int) $pageModel->ab_lastPage, $ids, true);
        $nextId = $ids[false === $lastPosition ? 0 : ($lastPosition + 1) % \count($ids)];

        // Plain query on purpose: saving the model would invalidate the HTTP cache of the page
        $this->connection->update('tl_page', ['ab_lastPage' => $nextId], ['id' => (int) $pageModel->id]);

        return $variants[$nextId];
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

    private function createCookie(Request $request, PageModel $pageModel, PageModel $variant): Cookie
    {
        $lifetime = (int) $pageModel->ab_cookie_expires;

        return Cookie::create(
            (string) $pageModel->ab_cookie_name,
            (string) $variant->id,
            $lifetime > 0 ? time() + $lifetime : 0,
            $request->getBasePath().'/',
            null,
            $request->isSecure(),
            true,
            false,
            Cookie::SAMESITE_LAX,
        );
    }
}
