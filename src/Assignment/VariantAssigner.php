<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\Assignment;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Decides which variant of an A/B test a visitor gets. Used by the A/B test
 * page and by the A/B test content element, so both follow the same rules:
 *
 *  - a visitor who already has a variant (cookie) keeps it,
 *  - new visitors are distributed evenly (round robin),
 *  - within one request a test always resolves to the same variant, no matter
 *    how often it is rendered.
 *
 * The assignments are kept on the main request. The AssignmentResponseListener
 * turns them into cookies and makes the response uncacheable.
 */
class VariantAssigner
{
    private const REQUEST_ATTRIBUTE = '_ab_testing_assignments';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Connection $connection,
    ) {
    }

    public function assign(Experiment $experiment): Assignment
    {
        $request = $this->requestStack->getMainRequest();

        // Without a request (command line) there is no visitor to remember
        if (null === $request) {
            return new Assignment($experiment, $experiment->variantIds[0], false);
        }

        $assignments = $this->getAssignments($request);
        $known = $assignments[$experiment->getKey()] ?? null;

        if ($known instanceof Assignment && \in_array($known->variantId, $experiment->variantIds, true)) {
            return $known;
        }

        $cookieId = $this->getVariantIdFromCookie($request, $experiment->cookieName);
        $returningVisitor = null !== $cookieId && \in_array($cookieId, $experiment->variantIds, true);

        $assignment = new Assignment(
            $experiment,
            $returningVisitor ? $cookieId : $this->getNextVariantId($experiment),
            $returningVisitor,
        );

        $assignments[$experiment->getKey()] = $assignment;
        $request->attributes->set(self::REQUEST_ATTRIBUTE, $assignments);

        return $assignment;
    }

    /**
     * @return array<string, Assignment> The assignments made during this request, keyed by experiment
     */
    public function getAssignments(Request $request): array
    {
        $assignments = $request->attributes->get(self::REQUEST_ATTRIBUTE);

        return \is_array($assignments) ? $assignments : [];
    }

    private function getVariantIdFromCookie(Request $request, string $cookieName): int|null
    {
        if ('' === $cookieName) {
            return null;
        }

        // Read the raw value: anything but an ID (e.g. an array) counts as "no cookie"
        $value = $request->cookies->all()[$cookieName] ?? null;

        return \is_string($value) && ctype_digit($value) ? (int) $value : null;
    }

    /**
     * Round robin: take the variant after the one that was delivered last.
     */
    private function getNextVariantId(Experiment $experiment): int
    {
        $ids = $experiment->variantIds;
        $lastPosition = array_search($experiment->lastVariantId, $ids, true);
        $nextId = $ids[false === $lastPosition ? 0 : ($lastPosition + 1) % \count($ids)];

        // Plain query on purpose: saving the model would invalidate the HTTP cache
        $this->connection->update($experiment->table, [$experiment->lastVariantField => $nextId], ['id' => $experiment->id]);

        return $nextId;
    }
}
