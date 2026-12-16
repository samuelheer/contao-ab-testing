<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting;

use Contao\PageModel;

/**
 * Tells everything that renders inside an A/B test which variant was selected.
 * The page controller stores it as request attribute on the request that
 * renders the variant.
 */
final class SelectedVariant
{
    public const REQUEST_ATTRIBUTE = '_ab_testing';

    public function __construct(
        public readonly PageModel $testPage,
        public readonly PageModel $variantPage,
        public readonly bool $returningVisitor,
    ) {
    }
}
