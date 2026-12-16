<?php

/**
 * @package     A/B-Testing
 * @author      Basti Buck (http://www.bastibuck.de)
 * @license     LGPL-3.0-or-later
 */

// Legends
$GLOBALS['TL_LANG']['tl_page']['ab_testing_legend'] = 'A/B test';
$GLOBALS['TL_LANG']['tl_page']['ab_tracking_legend'] = 'Tracking';

// Fields
$GLOBALS['TL_LANG']['tl_page']['ab_pages'] = array('A/B test variants', 'Pick the pages that should be delivered within the A/B test. The variants are shown under the URL of this page.');
$GLOBALS['TL_LANG']['tl_page']['ab_cookie_name'] = array('Cookie name', 'Name of the cookie that identifies returning visitors.');
$GLOBALS['TL_LANG']['tl_page']['ab_cookie_expires'] = array('Cookie lifetime', 'Lifetime of the cookie in seconds. Within this time returning visitors will be shown the same variant as before. (\'0\' = end of session)');
$GLOBALS['TL_LANG']['tl_page']['ab_matomo_dimension'] = array('Matomo: custom dimension (ID)', 'ID of the custom dimension in Matomo that stores the delivered variant. (\'0\' = do not report to Matomo)');
