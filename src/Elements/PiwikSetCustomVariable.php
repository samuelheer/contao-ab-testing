<?php

/**
 * @package     A/B-Testing
 * @author      Basti Buck (http://www.bastibuck.de)
 * @license     LGPL-3.0-or-later
 */

namespace Bastibuck\ABTesting\Elements;

use Contao\BackendTemplate;
use Contao\ContentElement;
use Contao\StringUtil;
use Contao\System;

class PiwikSetCustomVariable extends ContentElement
{
  /**
   * Template
   * @var string
   */
  protected $strTemplate = 'ce_html';

  public function generate()
  {
    $container = System::getContainer();
    $request = $container->get('request_stack')->getCurrentRequest();

    if ($request && $container->get('contao.routing.scope_matcher')->isBackendRequest($request))
    {
      $objTemplate = new BackendTemplate('be_wildcard');

      $customVarValues = '<span class="tl_gray" style="font-weight: bold">[';
      $customVarValues .= (int) $this->customVar_index . ', ';
      $customVarValues .= '\'' . StringUtil::specialchars($this->customVar_name) . '\', ';
      $customVarValues .= '\'' . StringUtil::specialchars($this->customVar_value) . '\', ';
      $customVarValues .= '\'' . StringUtil::specialchars($this->customVar_scope) . '\'';
      $customVarValues .= ']</span>';

      $wildCard = mb_strtoupper($GLOBALS['TL_LANG']['CTE']['piwik_setCustomVariable'][0] ?? 'piwik_setCustomVariable');

      $objTemplate->wildcard = "### {$wildCard} {$customVarValues}";

      return $objTemplate->parse();
    }

    return parent::generate();
  }

  protected function compile()
  {
    // json_encode statt roher Strings: kein Ausbruch aus dem JS-Literal
    $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $args = implode(', ', [
      (int) $this->customVar_index,
      json_encode((string) $this->customVar_name, $flags),
      json_encode((string) $this->customVar_value, $flags),
      json_encode((string) $this->customVar_scope, $flags),
    ]);

    $GLOBALS['TL_HEAD'][] = "<script>
      var _paq = window._paq = window._paq || [];
      _paq.push(['setCustomVariable', {$args}]);
    </script>";
  }
}
