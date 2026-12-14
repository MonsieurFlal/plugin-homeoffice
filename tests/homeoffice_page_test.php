<?php

function isConnect($profile) { return $profile === 'admin'; }
function sendVarToJS($name, $value) {}
function include_file($folder, $name, $type, $plugin = null) {}

class plugin {
    public static function byId($id) { return new self(); }
    public function getId() { return 'homeoffice'; }
}

class eqLogic {
    public static $equipments = array();
    public static function byType($type) { return self::$equipments; }
}

class jeeObject {
    public static function buildTree($root, $visible) { return array(); }
}

class jeedom {
    public static function getConfiguration($key) {
        return array('security' => array('name' => 'Sécurité'));
    }
}

class TestObject {
    private $name = 'Bureau & salon';
    public function getName() { return $this->name; }
    public function getHumanName($tag, $prettify) { return '<span class="label labelObjectHuman">' . $this->name . '</span>'; }
}

class TestEquipment {
    private $type;
    public function __construct($type = 'person') { $this->type = $type; }
    public function getId() { return $this->type === 'person' ? 7 : 8; }
    public function getIsEnable() { return false; }
    public function getName() { return '<Personne>'; }
    public function getObject() { return new TestObject(); }
    public function getConfiguration($key, $default = '') { return $key === 'type' ? $this->type : $default; }
}

function renderPage() {
    ob_start();
    include __DIR__ . '/../desktop/php/homeoffice.php';
    $html = ob_get_clean();
    $document = new DOMDocument();
    $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
    return new DOMXPath($document);
}

function check($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

eqLogic::$equipments = array(new TestEquipment(), new TestEquipment('global'));
$page = renderPage();
check($page->query('//*[@id="in_searchEqlogic"]')->length === 1, 'Champ de recherche manquant');
check($page->query('//*[@id="bt_resetSearch"]')->length === 1, 'Réinitialisation de la recherche manquante');
$card = $page->query('//div[contains(concat(" ", normalize-space(@class), " "), " eqLogicDisplayCard ")]')->item(0);
check($card !== null && strpos($card->getAttribute('class'), 'disableCard') !== false, 'Équipement désactivé non indiqué');
check($page->query('.//img[@src="plugins/homeoffice/plugin_info/homeoffice_icon.png"]', $card)->length === 1, 'Icône du plugin absente');
check($page->query('.//*[@role="img" and @aria-label="{{Personne}}"]//i[contains(concat(" ", normalize-space(@class), " "), " fa-user ")]', $card)->length === 1, 'Badge personne absent');
$globalCard = $page->query('//div[contains(concat(" ", normalize-space(@class), " "), " eqLogicDisplayCard ")]')->item(1);
check($globalCard !== null && $page->query('.//*[@role="img" and @aria-label="{{Synthèse Foyer}}"]//i[contains(concat(" ", normalize-space(@class), " "), " fa-users ")]', $globalCard)->length === 1, 'Badge synthèse absent');
check($page->query('.//span[contains(concat(" ", normalize-space(@class), " "), " name ")]//strong', $card)->item(0)->textContent === '<Personne>', 'Nom non affiché ou non échappé');
check($page->query('.//span[contains(concat(" ", normalize-space(@class), " "), " labelObjectHuman ")]', $card)->item(0)->textContent === 'Bureau & salon', 'Objet parent absent');
check($page->query('//input[@data-l1key="category" and @data-l2key="security"]')->length === 1, 'Catégorie Jeedom absente');
check($page->query('//div[contains(concat(" ", normalize-space(@class), " "), " homeoffice-person ")]//input[@data-l2key="icalUrl"]')->length === 1, 'Agenda absent des paramètres personne');
check($page->query('//input[@id="homeoffice-ical-enabled" and @type="checkbox" and @data-l2key="icalEnabled" and @aria-controls="homeoffice-ical-settings"]')->length === 1, 'Activation de l’agenda absente');
check($page->query('//*[@id="homeoffice-ical-settings"]//input[@data-l2key="icalUrl"]')->length === 1, 'URL hors des paramètres iCal');
check($page->query('//*[@id="homeoffice-ical-settings"]//input[starts-with(@data-l2key, "keywords")]')->length === 5, 'Mots-clés hors des paramètres iCal');
check($page->query('//div[contains(concat(" ", normalize-space(@class), " "), " homeoffice-person ")]//input[starts-with(@data-l2key, "keywords")]')->length === 5, 'Mots-clés absents des paramètres personne');
check($page->query('//label[@for="homeoffice-keywords-0"]/following-sibling::div/input[@id="homeoffice-keywords-0"]')->length === 1, 'Libellé Congés non associé à son champ');
check($page->query('//div[contains(concat(" ", normalize-space(@class), " "), " form-group ")]/div/p[contains(text(), "Mots-clés par statut")]')->length === 1, 'Aide iCal hors de la grille du formulaire');
check($page->query('//fieldset/div[contains(concat(" ", normalize-space(@class), " "), " col-lg-6 ")]')->length === 2, 'Colonnes de configuration incorrectes');

eqLogic::$equipments = array();
$page = renderPage();
check($page->query('//*[contains(text(), "Aucun équipement.")]')->length > 0, 'État vide absent');
check($page->query('//*[@id="in_searchEqlogic"]')->length === 0, 'Recherche affichée sans équipement');
echo "Tests page homeoffice réussis\n";
