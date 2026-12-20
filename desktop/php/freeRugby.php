<?php
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$plugin = plugin::byId('freeRugby');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>

<div class="row row-overflow">
  <!-- Equipment list -->
  <div class="col-xs-12 eqLogicThumbnailDisplay">
    <legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
    <div class="eqLogicThumbnailContainer">
      <div class="cursor eqLogicAction logoPrimary" data-action="add">
        <i class="fas fa-plus-circle"></i>
        <br>
        <span>{{Ajouter}}</span>
      </div>
      <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
        <i class="fas fa-wrench"></i>
        <br>
        <span>{{Configuration}}</span>
      </div>
    </div>
    <legend><i class="fas fa-football-ball"></i> {{Mes alertes rugby}}</legend>
    <?php
    if (count($eqLogics) == 0) {
        echo '<br><div class="text-center" style="font-size:1.2em;font-weight:bold;">{{Aucun équipement. Cliquez sur « Ajouter » pour commencer.}}</div>';
    } else {
        echo '<div class="input-group" style="margin:5px;">';
        echo '<input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic">';
        echo '<div class="input-group-btn">';
        echo '<a id="bt_resetSearch" class="btn" style="width:30px"><i class="fas fa-times"></i></a>';
        echo '<a class="btn roundedRight hidden" id="bt_pluginDisplayAsTable" data-coreSupport="1" data-state="0"><i class="fas fa-grip-lines"></i></a>';
        echo '</div>';
        echo '</div>';
        echo '<div class="eqLogicThumbnailContainer">';
        foreach ($eqLogics as $eqLogic) {
            $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
            echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '">';
            echo '<img src="' . $plugin->getPathImgIcon() . '">';
            echo '<br>';
            echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
            echo '</div>';
        }
        echo '</div>';
    }
    ?>
  </div>

  <!-- Equipment page -->
  <div class="col-xs-12 eqLogic" style="display: none;">
    <div class="input-group pull-right" style="display:inline-flex;">
      <span class="input-group-btn">
        <a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> {{Configuration avancée}}</span></a>
        <a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a>
        <a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
      </span>
    </div>
    <ul class="nav nav-tabs" role="tablist">
      <li role="presentation"><a href="#" class="eqLogicAction" aria-controls="home" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
      <li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Équipement}}</a></li>
      <li role="presentation"><a href="#channeltab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fas fa-tv"></i> {{Chaînes}}</a></li>
      <li role="presentation"><a href="#commandtab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
    </ul>
    <div class="tab-content">
      <div role="tabpanel" class="tab-pane active" id="eqlogictab">
        <form class="form-horizontal">
          <fieldset>
            <div class="col-lg-6">
              <legend><i class="fas fa-wrench"></i> {{Paramètres généraux}}</legend>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Nom de l'équipement}}</label>
                <div class="col-sm-6">
                  <input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
                  <input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom de l'équipement}}">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Objet parent}}</label>
                <div class="col-sm-6">
                  <select id="sel_object" class="eqLogicAttr form-control" data-l1key="object_id">
                    <option value="">{{Aucun}}</option>
                    <?php
                    $options = '';
                    foreach ((jeeObject::buildTree(null, false)) as $object) {
                        $options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
                    }
                    echo $options;
                    ?>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Catégorie}}</label>
                <div class="col-sm-6">
                  <?php
                  foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) {
                      echo '<label class="checkbox-inline">';
                      echo '<input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="' . $key . '" >' . $value['name'];
                      echo '</label>';
                  }
                  ?>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Options}}</label>
                <div class="col-sm-6">
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
                </div>
              </div>

              <legend><i class="fas fa-filter"></i> {{Filtres}}</legend>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Seulement si contient}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Mots séparés par des virgules, cherchés dans le titre et la description. Exemple : France, Toulouse, Six Nations. Vide = tous les matchs.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="includeKeywords" placeholder="{{tous les matchs}}">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Ignorer si contient}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Mots séparés par des virgules, cherchés dans le titre. Exemple : féminine, XIII, sevens.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="excludeKeywords">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Rediffusions}}</label>
                <div class="col-sm-6">
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="includeReruns">{{Inclure les rediffusions}}</label>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Horizon (jours)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Matchs pris en compte dans les prochains jours. Le guide couvre environ 12 jours.}}"></i></sup>
                </label>
                <div class="col-sm-2">
                  <input type="number" min="1" max="14" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="horizonDays" placeholder="7">
                </div>
              </div>
            </div>

            <div class="col-lg-6">
              <legend><i class="fas fa-bell"></i> {{Notifications}}</legend>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Commande de notification}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Commande action de type message (Telegram, Pushover, mobile Jeedom, SMS...). Plusieurs commandes possibles, séparées par &&. Vide = pas de notification, utilisez alors les commandes info dans vos scénarios.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <div class="input-group">
                    <input type="text" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="notifyCmd" placeholder="#[Objet][Équipement][Commande]#">
                    <span class="input-group-btn">
                      <a class="btn btn-default roundedRight" id="bt_selectNotifyCmd" title="{{Choisir une commande}}"><i class="fas fa-list-alt"></i></a>
                    </span>
                  </div>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Prévenir}}</label>
                <div class="col-sm-6">
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="notifyNew" checked>{{dès qu'un match apparaît au programme}}</label><br>
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="notifyBefore" checked>{{avant le coup d'envoi}}</label>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Délai avant le coup d'envoi (min)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Le rappel est envoyé, et la commande « Match imminent » passe à 1, ce nombre de minutes avant le début du match.}}"></i></sup>
                </label>
                <div class="col-sm-2">
                  <input type="number" min="0" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="alertMinutes" placeholder="30">
                </div>
              </div>
              <div class="alert alert-info">
                {{Les matchs déjà au programme lors de l'enregistrement de l'équipement ne sont pas annoncés : seuls les nouveaux le sont. Le rappel avant le coup d'envoi concerne tous les matchs.}}
              </div>
            </div>
          </fieldset>
        </form>
      </div>

      <div role="tabpanel" class="tab-pane" id="channeltab">
        <form class="form-horizontal">
          <fieldset>
            <div class="alert alert-info">
              {{Cochez les chaînes à surveiller. Par défaut : toutes les chaînes gratuites de la TNT. Les chaînes payantes sont décochées.}}
            </div>
            <div class="row" style="margin:0 10px;">
              <?php
              foreach (freeRugby::getChannelList() as $id => $channel) {
                  echo '<div class="col-sm-3"><label class="checkbox-inline">';
                  echo '<input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="' . freeRugby::channelKey($id) . '">';
                  echo htmlspecialchars($channel[0]) . ($channel[1] ? '' : ' <span class="label label-warning">{{payant}}</span>');
                  echo '</label></div>';
              }
              ?>
            </div>
          </fieldset>
        </form>
      </div>

      <div role="tabpanel" class="tab-pane" id="commandtab">
        <div class="table-responsive">
          <table id="table_cmd" class="table table-bordered table-condensed">
            <thead>
              <tr>
                <th class="hidden-xs" style="min-width:50px;width:70px;">ID</th>
                <th style="min-width:200px;width:350px;">{{Nom}}</th>
                <th>{{Type}}</th>
                <th style="min-width:260px;">{{Options}}</th>
                <th>{{Valeur}}</th>
                <th style="min-width:80px;width:200px;">{{Actions}}</th>
              </tr>
            </thead>
            <tbody>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include_file('desktop', 'freeRugby', 'js', 'freeRugby'); ?>
<?php include_file('core', 'plugin.template', 'js'); ?>
