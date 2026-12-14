<?php

if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}

$plugin = plugin::byId('homeoffice');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
$statuses = array('Bureau', 'Télétravail', 'Congés', 'Déplacement', 'Repos');
$days = array(1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche');
$keywords = array('Congés', 'Déplacement', 'Télétravail', 'Bureau', 'Repos');
?>

<div class="row row-overflow">
    <div class="col-xs-12 eqLogicThumbnailDisplay">
        <legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
        <div class="eqLogicThumbnailContainer">
            <div class="cursor eqLogicAction logoPrimary" data-action="add">
                <i class="fas fa-plus-circle"></i><br>{{Ajouter}}
            </div>
            <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
                <i class="fas fa-wrench"></i><br>{{Configuration}}
            </div>
        </div>
        <legend><i class="fas fa-home"></i> {{Mes équipements}}</legend>
        <?php if (count($eqLogics) === 0) { ?>
            <div class="text-center">{{Aucun équipement. Cliquez sur Ajouter pour commencer.}}</div>
        <?php } else { ?>
            <div class="input-group" style="margin:5px;">
                <input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic" aria-label="{{Rechercher un équipement}}">
                <div class="input-group-btn">
                    <a id="bt_resetSearch" class="btn" style="width:30px" aria-label="{{Effacer la recherche}}"><i class="fas fa-times"></i></a>
                </div>
            </div>
            <div class="eqLogicThumbnailContainer homeofficeEquipmentCards">
                <?php foreach ($eqLogics as $equipment) {
                    $object = $equipment->getObject();
                    $isGlobal = $equipment->getConfiguration('type', 'person') === 'global';
                    if (is_object($object)) {
                        $objectLabel = $object->getHumanName(true, true);
                    } else {
                        $objectLabel = '<span class="label labelObjectHuman">{{Aucun}}</span>';
                    }
                    ?>
                    <div class="eqLogicDisplayCard cursor <?php echo $equipment->getIsEnable() ? '' : 'disableCard'; ?>" data-eqLogic_id="<?php echo (int) $equipment->getId(); ?>">
                        <span class="homeofficeEquipmentImage">
                            <img class="homeofficeEquipmentIcon" src="plugins/homeoffice/plugin_info/homeoffice_icon.png" alt="">
                            <span class="homeofficeEquipmentType" role="img" aria-label="<?php echo $isGlobal ? '{{Synthèse Foyer}}' : '{{Personne}}'; ?>" title="<?php echo $isGlobal ? '{{Synthèse Foyer}}' : '{{Personne}}'; ?>">
                                <i class="fas <?php echo $isGlobal ? 'fa-users' : 'fa-user'; ?>" aria-hidden="true"></i>
                            </span>
                        </span>
                        <span class="name">
                            <?php echo $objectLabel; ?>
                            <br><strong><?php echo htmlspecialchars($equipment->getName(), ENT_QUOTES, 'UTF-8'); ?></strong>
                        </span>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <div class="col-xs-12 eqLogic" style="display:none;">
        <div class="input-group pull-right" style="display:inline-flex;">
            <span class="input-group-btn">
                <a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i> {{Configuration avancée}}</a>
                <a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a>
                <a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
            </span>
        </div>
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation"><a href="#" class="eqLogicAction" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
            <li role="presentation" class="active"><a href="#homeoffice-equipment" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Équipement}}</a></li>
            <li role="presentation"><a href="#homeoffice-commands" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
        </ul>
        <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="homeoffice-equipment">
                <form class="form-horizontal">
                    <fieldset>
                        <div class="col-lg-6">
                        <legend><i class="fas fa-wrench"></i> {{Paramètres généraux}}</legend>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Nom}}</label>
                            <div class="col-sm-6">
                                <input type="hidden" class="eqLogicAttr" data-l1key="id">
                                <input class="eqLogicAttr form-control" data-l1key="name">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Objet parent}}</label>
                            <div class="col-sm-6">
                                <select class="eqLogicAttr form-control" data-l1key="object_id">
                                    <option value="">{{Aucun}}</option>
                                    <?php foreach (jeeObject::buildTree(null, false) as $object) { ?>
                                        <option value="<?php echo (int) $object->getId(); ?>"><?php echo str_repeat('&nbsp;&nbsp;', (int) $object->getConfiguration('parentNumber')); ?><?php echo htmlspecialchars($object->getName(), ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Catégorie}}</label>
                            <div class="col-sm-8">
                                <?php foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) { ?>
                                    <label class="checkbox-inline">
                                        <input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($value['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </label>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Options}}</label>
                            <div class="col-sm-6">
                                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked> {{Activer}}</label>
                                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked> {{Visible}}</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">{{Type}}</label>
                            <div class="col-sm-6">
                                <select class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="type" id="homeoffice-type">
                                    <option value="person">{{Personne}}</option>
                                    <option value="global">{{Synthèse Foyer}}</option>
                                </select>
                            </div>
                        </div>
                        <div class="homeoffice-person">
                            <legend><i class="fas fa-calendar-alt"></i> {{Planning hebdomadaire par défaut}}</legend>
                            <?php foreach ($days as $number => $day) { ?>
                                <div class="form-group">
                                    <label class="col-sm-3 control-label"><?php echo $day; ?></label>
                                    <div class="col-sm-6">
                                        <select class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="day<?php echo $number; ?>">
                                            <?php foreach ($statuses as $status) { ?>
                                                <option value="<?php echo $status; ?>"><?php echo $status; ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                            <?php } ?>
                            <legend><i class="fas fa-calendar"></i> {{Agenda iCal optionnel}}</legend>
                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-6">
                                    <label class="checkbox-inline">
                                        <input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="icalEnabled" id="homeoffice-ical-enabled" aria-controls="homeoffice-ical-settings">
                                        {{Activer l'agenda iCal}}
                                    </label>
                                </div>
                            </div>
                            <div id="homeoffice-ical-settings" style="display:none;">
                            <div class="form-group">
                                <label class="col-sm-3 control-label">{{URL iCal}}</label>
                                <div class="col-sm-6">
                                    <input type="password" class="eqLogicAttr form-control inputPassword" data-l1key="configuration" data-l2key="icalUrl" autocomplete="off">
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-offset-3 col-sm-6">
                                    <p class="help-block">{{Mots-clés par statut : textes recherchés dans le titre, la description et le lieu des événements de l'agenda.}}</p>
                                    <p class="help-block">{{Par exemple, « #TT,Télétravail » associe un événement contenant #TT au statut Télétravail. Séparez les mots-clés par des virgules. Sans URL iCal, ils ne sont pas utilisés. Les événements récurrents ne sont pas pris en charge.}}</p>
                                </div>
                            </div>
                            <?php foreach ($keywords as $index => $status) { ?>
                                <div class="form-group">
                                    <label class="col-sm-3 control-label" for="homeoffice-keywords-<?php echo $index; ?>"><?php echo $status; ?></label>
                                    <div class="col-sm-6">
                                        <input id="homeoffice-keywords-<?php echo $index; ?>" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="keywords<?php echo $index; ?>" placeholder="<?php echo $status === 'Télétravail' ? '#TT, Télétravail' : $status; ?>">
                                    </div>
                                </div>
                            <?php } ?>
                            </div>
                        </div>
                        </div>
                        <div class="col-lg-6">
                            <legend><i class="fas fa-info"></i> {{Informations}}</legend>
                            <div class="text-center">
                                <img src="plugins/homeoffice/plugin_info/homeoffice_icon.png" alt="{{Télétravail}}" style="width:160px;height:160px;object-fit:contain;margin:24px auto;">
                                <p class="help-block">{{Configurez le planning et, si nécessaire, un agenda iCal pour chaque personne. La synthèse regroupe les équipements activés.}}</p>
                            </div>
                        </div>
                    </fieldset>
                </form>
            </div>
            <div role="tabpanel" class="tab-pane" id="homeoffice-commands">
                <div class="table-responsive">
                    <table id="table_cmd" class="table table-bordered table-condensed">
                        <thead><tr><th>{{ID}}</th><th>{{Nom}}</th><th>{{Type}}</th><th>{{Options}}</th><th>{{État}}</th><th>{{Actions}}</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include_file('desktop', 'homeoffice', 'css', 'homeoffice'); ?>
<?php include_file('desktop', 'homeoffice', 'js', 'homeoffice'); ?>
<?php include_file('core', 'plugin.template', 'js'); ?>
