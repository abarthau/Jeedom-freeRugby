<?php
/* This file is part of the Jeedom plugin freeRugby.
 * Licensed under the GNU General Public License v3 or later.
 */

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect()) {
    include_file('desktop', '404', 'php');
    die();
}
$lastFetch = intval(config::byKey('lastFetch', 'freeRugby', 0));
?>
<form class="form-horizontal">
  <fieldset>
    <legend><i class="fas fa-tv"></i> {{Guide TV}}</legend>
    <div class="alert alert-info">
      {{Le plugin télécharge le guide TV gratuit au format XMLTV (toutes les chaînes de la TNT, sur une douzaine de jours) et y repère les matchs de rugby. Les chaînes surveillées se choisissent dans chaque équipement.}}
    </div>
    <div class="form-group">
      <label class="col-md-4 control-label">{{Adresse du guide XMLTV}}
        <sup><i class="fas fa-question-circle tooltips" title="{{Laisser la valeur par défaut, sauf pour utiliser une autre source XMLTV (fichier .xml ou .xml.gz).}}"></i></sup>
      </label>
      <div class="col-md-6">
        <input class="configKey form-control" data-l1key="guideUrl" placeholder="https://xmltvfr.fr/xmltv/xmltv_tnt.xml.gz"/>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 control-label">{{Télécharger le guide toutes les (heures)}}
        <sup><i class="fas fa-question-circle tooltips" title="{{Le guide est mis à jour une fois par jour par sa source : inutile de le télécharger plus souvent.}}"></i></sup>
      </label>
      <div class="col-md-2">
        <input class="configKey form-control" data-l1key="refreshHours" placeholder="6"/>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 control-label">{{Dernier téléchargement}}</label>
      <div class="col-md-6">
        <span class="label label-default"><?php echo $lastFetch > 0 ? date('d/m/Y H:i', $lastFetch) : '{{jamais}}'; ?></span>
        <span class="label label-info"><?php echo htmlspecialchars(config::byKey('lastStatus', 'freeRugby', '')); ?></span>
      </div>
    </div>
  </fieldset>
</form>
