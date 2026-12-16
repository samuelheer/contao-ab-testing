<?php

/**
 * @package     A/B-Testing
 * @author      Basti Buck (http://www.bastibuck.de)
 * @license     LGPL-3.0-or-later
 */

// Legends
$GLOBALS['TL_LANG']['tl_page']['ab_testing_legend'] = 'A/B-Test';
$GLOBALS['TL_LANG']['tl_page']['ab_tracking_legend'] = 'Auswertung';

// Fields
$GLOBALS['TL_LANG']['tl_page']['ab_pages'] = array('Varianten im A/B-Test', 'Wählen Sie die Seiten aus, die im A/B-Test ausgespielt werden sollen. Die Varianten werden unter der Adresse dieser Seite angezeigt.');
$GLOBALS['TL_LANG']['tl_page']['ab_cookie_name'] = array('Cookie-Name', 'Name des Cookies, über das wiederkehrende Besucher erkannt werden.');
$GLOBALS['TL_LANG']['tl_page']['ab_cookie_expires'] = array('Cookie-Ablaufzeit', 'Ablaufzeit des Cookies in Sekunden. In dieser Zeit sieht ein wiederkehrender Besucher dieselbe Variante wie zuvor. (\'0\' = bis zum Ende der Sitzung)');
$GLOBALS['TL_LANG']['tl_page']['ab_matomo_dimension'] = array('Matomo: Custom Dimension (ID)', 'ID der Custom Dimension in Matomo, in der die ausgespielte Variante gespeichert wird. (\'0\' = nicht an Matomo melden)');
