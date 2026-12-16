<?php

/**
 * @package     A/B-Testing
 * @author      Basti Buck (http://www.bastibuck.de)
 * @license     LGPL-3.0-or-later
 */

// Page type
$GLOBALS['TL_LANG']['PTY']['ab_testing'] = array('A/B test', 'This page splits traffic evenly between the selected variants. Returning visitors will be shown the same variant they have visited before.');

// Content element
$GLOBALS['TL_LANG']['CTE']['ab_test'] = array('A/B test', 'Delivers exactly one of its child elements. Each child element is a variant. Returning visitors will be shown the variant they have seen before.');
$GLOBALS['TL_LANG']['MSC']['ab_test_variant'] = 'Variant %s';

// Errors
$GLOBALS['TL_LANG']['ERR']['ab_cookie_name'] = 'The cookie name may only contain letters, digits, hyphens and underscores.';
$GLOBALS['TL_LANG']['ERR']['ab_cookie_name_taken'] = 'This cookie name is already used by another A/B test.';
