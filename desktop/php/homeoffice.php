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
            <div class="cursor logoSecondary tooltips" role="link" tabindex="0"
                 onclick="window.open('https://www.paypal.com/paypalme/runningflal/2', '_blank', 'noopener,noreferrer');"
                 onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.open('https://www.paypal.com/paypalme/runningflal/2', '_blank', 'noopener,noreferrer');}"
                 title="{{Plugin 100% gratuit et fait avec passion. Un petit café sur PayPal fait toujours super plaisir ! Pensez à préciser le nom du plugin dans la note du paiement.}}">
                <i style="display: inline-block; line-height: 1;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" style="height: 1em; width: auto; vertical-align: -0.125em;">
                        <path fill="#0070ba" d="M111.4 295.9c-3.5 19.2-17.4 108.7-21.5 134-.3 1.8-1 2.5-3 2.5H12.3c-7.6 0-13.1-6.6-12.1-13.9L58.8 46.6c1.5-9.6 10.1-16.9 20-16.9 152.3 0 165.1-3.7 204 11.4 60.1 23.3 65.6 79.5 44 140.3-21.5 62.6-72.5 89.5-140.1 90.3-43.4.7-69.5-7-75.3 24.2z"/>
                        <path fill="#003087" d="M357.1 152c-1.8-1.3-2.5-1.8-3 1.3-2 11.4-5.1 22.5-8.8 33.6-39.9 113.8-150.5 103.9-204.5 103.9-6.1 0-10.1 3.3-10.9 9.4-22.6 140.4-27.1 169.7-27.1 169.7-1 7.1 3.5 12.9 10.6 12.9h63.5c8.6 0 15.7-6.3 17.4-14.9.7-5.4-1.1 6.1 14.4-91.3 4.6-22 14.3-19.7 29.3-19.7 71 0 126.4-28.8 142.9-112.3 6.5-34.8 4.6-71.4-23.8-92.6z"/>
                    </svg>
                </i><br>{{Offrir un café}}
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
