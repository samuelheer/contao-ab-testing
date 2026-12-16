<?php

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

// Legends
$GLOBALS['TL_LANG']['tl_content']['ab_test_legend'] = 'A/B-Test';
$GLOBALS['TL_LANG']['tl_content']['ab_tracking_legend'] = 'Auswertung';

// Fields
$GLOBALS['TL_LANG']['tl_content']['ab_cookie_name'] = array('Cookie-Name', 'Name des Cookies, über das wiederkehrende Besucher erkannt werden. Jeder A/B-Test braucht einen eigenen Namen.');
$GLOBALS['TL_LANG']['tl_content']['ab_cookie_expires'] = array('Cookie-Ablaufzeit', 'Ablaufzeit des Cookies in Sekunden. In dieser Zeit sieht ein wiederkehrender Besucher dieselbe Variante wie zuvor. (\'0\' = bis zum Ende der Sitzung)');
$GLOBALS['TL_LANG']['tl_content']['ab_matomo_dimension'] = array('Matomo: Custom Dimension (ID)', 'ID der Custom Dimension in Matomo, in der die ausgespielte Variante gespeichert wird. Gemeldet wird „Titel des Elements: Variante“. (\'0\' = nicht an Matomo melden)');
