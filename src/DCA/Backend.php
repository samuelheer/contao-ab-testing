<?php

/**
 * @package     A/B-Testing
 * @author      Basti Buck (http://www.bastibuck.de)
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\DCA;

use Contao\Backend as ContaoBackend;
use Contao\DataContainer;
use Contao\StringUtil;

/**
 * Helpful methods for DCA
 */
class Backend extends ContaoBackend
{
  /**
   * Prevent circular references
   */
  public function checkABPages($serializedPages, DataContainer $dc)
  {
    if (in_array($dc->id, StringUtil::deserialize($serializedPages, true)))
    {
      throw new \Exception($GLOBALS['TL_LANG']['ERR']['circularReference']);
    }

    return $serializedPages;
  }
}
