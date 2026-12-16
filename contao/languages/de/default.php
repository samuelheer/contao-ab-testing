<?php

/**
 * @package     A/B-Testing
 * @author      Basti Buck (http://www.bastibuck.de)
 * @license     LGPL-3.0-or-later
 */

// Page type
$GLOBALS['TL_LANG']['PTY']['ab_testing'] = array('A/B-Test', 'Diese Seite teilt Anfragen automatisch gleichverteilt auf die ausgewählten Varianten auf. Wiederkehrenden Besuchern wird die vorher besuchte Variante angezeigt.');

// Content element
$GLOBALS['TL_LANG']['CTE']['ab_test'] = array('A/B-Test', 'Spielt genau eines der untergeordneten Elemente aus. Jedes untergeordnete Element ist eine Variante. Wiederkehrende Besucher sehen die Variante, die sie zuvor gesehen haben.');
$GLOBALS['TL_LANG']['MSC']['ab_test_variant'] = 'Variante %s';

// Errors
$GLOBALS['TL_LANG']['ERR']['ab_cookie_name'] = 'Der Cookie-Name darf nur Buchstaben, Ziffern, Binde- und Unterstriche enthalten.';
$GLOBALS['TL_LANG']['ERR']['ab_cookie_name_taken'] = 'Dieser Cookie-Name wird bereits von einem anderen A/B-Test verwendet.';
