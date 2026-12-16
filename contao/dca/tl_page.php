<?php

/**
 * @package     A/B-Testing
 * @author      Basti Buck (http://www.bastibuck.de)
 * @license     LGPL-3.0-or-later
 */

// Palette, modelled on the "forward" page of the Contao core
$GLOBALS['TL_DCA']['tl_page']['palettes']['ab_testing'] = '{title_legend},title,type'
    . ';{routing_legend},alias,routePath,routePriority,routeConflicts'
    . ';{meta_legend},robots'
    . ';{ab_testing_legend},ab_pages,ab_cookie_name,ab_cookie_expires'
    . ';{ab_tracking_legend},ab_matomo_dimension'
    . ';{protected_legend:hide},protected'
    . ';{chmod_legend:hide},includeChmod'
    . ';{expert_legend:hide},cssClass,sitemap,hide,guests'
    . ';{tabnav_legend:hide},accesskey'
    . ';{publish_legend},published,start,stop';

// Fields
$GLOBALS['TL_DCA']['tl_page']['fields']['ab_pages'] = array
(
    'exclude'    => true,
    'inputType'  => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval'       => array('multiple' => true, 'fieldType' => 'checkbox', 'mandatory' => true),
    'sql'        => 'blob NULL',
    'relation'   => array('type' => 'hasMany', 'load' => 'lazy'),
);

$GLOBALS['TL_DCA']['tl_page']['fields']['ab_cookie_name'] = array
(
    'exclude'   => true,
    'inputType' => 'text',
    'eval'      => array('mandatory' => true, 'maxlength' => 64, 'tl_class' => 'w50'),
    'sql'       => "varchar(255) NOT NULL default ''",
);

$GLOBALS['TL_DCA']['tl_page']['fields']['ab_cookie_expires'] = array
(
    'exclude'   => true,
    'inputType' => 'text',
    'default'   => 0,
    'eval'      => array('mandatory' => true, 'rgxp' => 'natural', 'tl_class' => 'w50'),
    'sql'       => "int(10) unsigned NOT NULL default '0'",
);

$GLOBALS['TL_DCA']['tl_page']['fields']['ab_matomo_dimension'] = array
(
    'exclude'   => true,
    'inputType' => 'text',
    'default'   => 0,
    'eval'      => array('rgxp' => 'natural', 'maxlength' => 5, 'tl_class' => 'w50'),
    'sql'       => "smallint(5) unsigned NOT NULL default '0'",
);

// Variant delivered last (round robin), written by the page controller
$GLOBALS['TL_DCA']['tl_page']['fields']['ab_lastPage'] = array
(
    'sql' => "int(10) unsigned NOT NULL default '0'",
);
