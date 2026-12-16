<?php

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

// Legends
$GLOBALS['TL_LANG']['tl_content']['ab_test_legend'] = 'A/B test';
$GLOBALS['TL_LANG']['tl_content']['ab_tracking_legend'] = 'Tracking';

// Fields
$GLOBALS['TL_LANG']['tl_content']['ab_cookie_name'] = array('Cookie name', 'Name of the cookie that identifies returning visitors. Every A/B test needs a name of its own.');
$GLOBALS['TL_LANG']['tl_content']['ab_cookie_expires'] = array('Cookie lifetime', 'Lifetime of the cookie in seconds. Within this time returning visitors will be shown the same variant as before. (\'0\' = end of session)');
$GLOBALS['TL_LANG']['tl_content']['ab_matomo_dimension'] = array('Matomo: custom dimension (ID)', 'ID of the custom dimension in Matomo that stores the delivered variant. The value is "title of the element: variant". (\'0\' = do not report to Matomo)');
