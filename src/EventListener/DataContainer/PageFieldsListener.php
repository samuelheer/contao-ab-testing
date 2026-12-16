<?php

declare(strict_types=1);

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\StringUtil;
use Symfony\Contracts\Translation\TranslatorInterface;

class PageFieldsListener
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    /**
     * An A/B test page cannot be its own variant.
     */
    #[AsCallback(table: 'tl_page', target: 'fields.ab_pages.save')]
    public function validateVariants(mixed $value, DataContainer $dc): mixed
    {
        if (\in_array((int) $dc->id, array_map(\intval(...), StringUtil::deserialize($value, true)), true)) {
            throw new \RuntimeException($this->translator->trans('ERR.circularReference', [], 'contao_default'));
        }

        return $value;
    }

    /**
     * Only allow characters that are safe in a cookie name.
     */
    #[AsCallback(table: 'tl_page', target: 'fields.ab_cookie_name.save')]
    public function validateCookieName(mixed $value): mixed
    {
        if (!preg_match('/^[A-Za-z0-9_-]+$/', (string) $value)) {
            throw new \RuntimeException($this->translator->trans('ERR.ab_cookie_name', [], 'contao_default'));
        }

        return $value;
    }
}
