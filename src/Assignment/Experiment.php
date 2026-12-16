<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\Assignment;

/**
 * One running A/B test: the record that owns it (an A/B test page or an
 * A/B test content element) and the variants a visitor can be assigned to.
 */
final class Experiment
{
    /**
     * @var non-empty-list<int>
     */
    public readonly array $variantIds;

    /**
     * @param string     $table             Table of the record that owns the test
     * @param int        $id                ID of that record
     * @param string     $lastVariantField  Column that stores the variant delivered last (round robin)
     * @param array<int> $variantIds        IDs of the variants in configured order
     * @param string     $cookieName        Empty: do not remember the variant, rotate on every request
     * @param int        $cookieLifetime    In seconds, 0 = until the end of the browser session
     * @param int        $lastVariantId     Variant delivered last
     */
    public function __construct(
        public readonly string $table,
        public readonly int $id,
        public readonly string $lastVariantField,
        array $variantIds,
        public readonly string $cookieName,
        public readonly int $cookieLifetime,
        public readonly int $lastVariantId,
    ) {
        if ([] === $variantIds) {
            throw new \InvalidArgumentException('An A/B test needs at least one variant.');
        }

        $this->variantIds = array_values(array_map(\intval(...), $variantIds));
    }

    public function getKey(): string
    {
        return $this->table.'.'.$this->id;
    }
}
