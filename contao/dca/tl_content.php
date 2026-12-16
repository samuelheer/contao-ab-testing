<?php

/**
 * @package     A/B-Testing
 * @license     LGPL-3.0-or-later
 */

// Palette, modelled on the "element_group" of the Contao core. The child elements are the variants.
$GLOBALS['TL_DCA']['tl_content']['palettes']['ab_test'] = '{type_legend},type,title'
    . ';{ab_test_legend},ab_cookie_name,ab_cookie_expires'
    . ';{ab_tracking_legend},ab_matomo_dimension'
    . ';{template_legend:hide},customTpl'
    . ';{protected_legend:hide},protected'
    . ';{invisible_legend:hide},invisible,start,stop';

// Fields
$GLOBALS['TL_DCA']['tl_content']['fields']['ab_cookie_name'] = array
(
    'exclude'   => true,
    'inputType' => 'text',
    'eval'      => array('mandatory' => true, 'maxlength' => 64, 'tl_class' => 'w50'),
    'sql'       => "varchar(64) NOT NULL default ''",
);

$GLOBALS['TL_DCA']['tl_content']['fields']['ab_cookie_expires'] = array
(
    'exclude'   => true,
    'inputType' => 'text',
    'default'   => 0,
    'eval'      => array('mandatory' => true, 'rgxp' => 'natural', 'tl_class' => 'w50'),
    'sql'       => "int(10) unsigned NOT NULL default '0'",
);

$GLOBALS['TL_DCA']['tl_content']['fields']['ab_matomo_dimension'] = array
(
    'exclude'   => true,
    'inputType' => 'text',
    'default'   => 0,
    'eval'      => array('rgxp' => 'natural', 'maxlength' => 5, 'tl_class' => 'w50'),
    'sql'       => "smallint(5) unsigned NOT NULL default '0'",
);

// Variant delivered last (round robin), written by the VariantAssigner
$GLOBALS['TL_DCA']['tl_content']['fields']['ab_lastVariant'] = array
(
    'sql' => "int(10) unsigned NOT NULL default '0'",
);
