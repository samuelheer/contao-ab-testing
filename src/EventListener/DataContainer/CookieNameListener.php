<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Validates the cookie name of A/B test pages and A/B test elements.
 */
class CookieNameListener
{
    /**
     * Where A/B tests store their cookie name: table => record type.
     */
    private const TESTS = ['tl_page' => 'ab_testing', 'tl_content' => 'ab_test'];

    public function __construct(
        private readonly Connection $connection,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[AsCallback(table: 'tl_page', target: 'fields.ab_cookie_name.save')]
    #[AsCallback(table: 'tl_content', target: 'fields.ab_cookie_name.save')]
    public function __invoke(mixed $value, DataContainer $dc): mixed
    {
        // Only allow characters that are safe in a cookie name
        if (!preg_match('/^[A-Za-z0-9_-]+$/', (string) $value)) {
            throw new \RuntimeException($this->translator->trans('ERR.ab_cookie_name', [], 'contao_default'));
        }

        // Two tests sharing a cookie would overwrite each other's variant
        foreach (self::TESTS as $table => $type) {
            $taken = $this->connection->fetchOne(
                "SELECT id FROM $table WHERE ab_cookie_name = ? AND type = ? AND NOT (? = ? AND id = ?) LIMIT 1",
                [(string) $value, $type, $table, $dc->table, (int) $dc->id],
            );

            if (false !== $taken) {
                throw new \RuntimeException($this->translator->trans('ERR.ab_cookie_name_taken', [], 'contao_default'));
            }
        }

        return $value;
    }
}
