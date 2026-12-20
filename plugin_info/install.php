<?php
/* This file is part of the Jeedom plugin freeRugby.
 * Licensed under the GNU General Public License v3 or later.
 */

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

function freeRugby_install() {
    if (config::byKey('guideUrl', 'freeRugby', '') == '') {
        config::save('guideUrl', 'https://xmltvfr.fr/xmltv/xmltv_tnt.xml.gz', 'freeRugby');
    }
    if (config::byKey('refreshHours', 'freeRugby', '') == '') {
        config::save('refreshHours', 6, 'freeRugby');
    }
}

function freeRugby_update() {
    freeRugby_install();
    foreach (eqLogic::byType('freeRugby') as $eqLogic) {
        $eqLogic->createCommands();
    }
}

function freeRugby_remove() {
    cache::delete('freeRugby::guide');
}
