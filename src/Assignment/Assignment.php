<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\Assignment;

/**
 * The variant of an A/B test the current visitor gets.
 */
final class Assignment
{
    public function __construct(
        public readonly Experiment $experiment,
        public readonly int $variantId,
        public readonly bool $returningVisitor,
    ) {
    }
}
