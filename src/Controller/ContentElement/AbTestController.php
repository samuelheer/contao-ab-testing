<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\Controller\ContentElement;

use Bastibuck\ABTesting\Assignment\Experiment;
use Bastibuck\ABTesting\Assignment\VariantAssigner;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A/B test for a part of a page: every child element is one variant, exactly
 * one of them is rendered. To test several elements at once, put them into an
 * element group and use the groups as variants.
 *
 * The element works inside an article and as a global element of a theme. The
 * element itself is the test: wherever it is included (layout, element alias,
 * insert tag), a visitor gets the same variant.
 */
#[AsContentElement(type: 'ab_test', category: 'miscellaneous', nestedFragments: true)]
class AbTestController extends AbstractContentElementController
{
    public function __construct(
        private readonly VariantAssigner $assigner,
        private readonly Connection $connection,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        // An element included by alias carries the ID of the alias element
        $testId = (int) ($model->origId ?: $model->id);
        $variants = $this->getVariants($testId, $template->get('nested_fragments'));

        $template->set('variants', array_values($variants));
        $template->set('selected', null);
        $template->set('running', false);
        $template->set('tracking', null);

        if ([] === $variants || $this->isBackendScope($request)) {
            return $template->getResponse();
        }

        // A single published variant is no test: render it like a regular element
        if (1 === \count($variants)) {
            $template->set('selected', reset($variants));

            return $template->getResponse();
        }

        $assignment = $this->assigner->assign(new Experiment(
            ContentModel::getTable(),
            $testId,
            'ab_lastVariant',
            array_keys($variants),
            (string) $model->ab_cookie_name,
            (int) $model->ab_cookie_expires,
            (int) $model->ab_lastVariant,
        ));

        $selected = $variants[$assignment->variantId];
        $dimension = (int) $model->ab_matomo_dimension;

        $template->set('selected', $selected);
        $template->set('running', true);

        if ($dimension > 0) {
            $testName = StringUtil::decodeEntities((string) $model->title) ?: 'A/B test '.$testId;

            $template->set('tracking', [
                'dimension' => $dimension,
                'variant' => $testName.': '.$selected['name'],
                'assignment' => $assignment,
            ]);
        }

        return $template->getResponse();
    }

    /**
     * Returns the published variants. The letter of a variant is its position
     * among all children, published or not, so it stays the same when another
     * variant is switched off during the test.
     *
     * @param array<ContentElementReference> $references
     *
     * @return array<int, array{id: int, letter: string, name: string, reference: ContentElementReference}>
     */
    private function getVariants(int $testId, array $references): array
    {
        $children = $this->connection->fetchAllKeyValue(
            'SELECT id, title FROM tl_content WHERE pid = ? AND ptable = ? ORDER BY sorting, id',
            [$testId, ContentModel::getTable()],
        );

        $positions = array_flip(array_keys($children));
        $variants = [];

        foreach ($references as $reference) {
            $child = $reference->getContentModel();
            $id = (int) ($child instanceof ContentModel ? $child->id : $child);
            $position = $positions[$id] ?? \count($positions);
            $letter = $position < 26 ? \chr(65 + $position) : (string) ($position + 1);
            $title = StringUtil::decodeEntities((string) ($children[$id] ?? ''));

            $variants[$id] = [
                'id' => $id,
                'letter' => $letter,
                'name' => '' !== $title ? $title : $letter,
                'reference' => $reference,
            ];
        }

        return $variants;
    }
}
