<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\EventListener;

use Bastibuck\ABTesting\Assignment\VariantAssigner;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Finishes a response that contains an A/B test: remembers the variant of each
 * test in its cookie and keeps the response out of shared caches, because it
 * differs per visitor.
 *
 * Runs after Contao has merged the cache headers of all fragments
 * (SubrequestCacheSubscriber, priority -255).
 */
#[AsEventListener(priority: -512)]
class AssignmentResponseListener
{
    public function __construct(private readonly VariantAssigner $assigner)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $assignments = $this->assigner->getAssignments($request);

        if ([] === $assignments) {
            return;
        }

        $response = $event->getResponse();

        foreach ($assignments as $assignment) {
            $experiment = $assignment->experiment;

            if ('' === $experiment->cookieName) {
                continue;
            }

            $response->headers->setCookie(Cookie::create(
                $experiment->cookieName,
                (string) $assignment->variantId,
                $experiment->cookieLifetime > 0 ? time() + $experiment->cookieLifetime : 0,
                $request->getBasePath().'/',
                null,
                $request->isSecure(),
                true,
                false,
                Cookie::SAMESITE_LAX,
            ));
        }

        $response->headers->set('Cache-Control', 'no-cache, no-store');
        $response->setPrivate();
    }
}
