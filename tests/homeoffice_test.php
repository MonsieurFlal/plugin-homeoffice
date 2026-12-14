<?php

date_default_timezone_set('Europe/Paris');

function __($message, $file) {
    return $message;
}

class eqLogic {
    public static $equipments = array();
    private static $nextId = 1;
    protected $id;
    protected $configuration = array();
    protected $enabled = 1;
    protected $visible = 1;
    protected $name = '';
    protected $eqType = '';

    public static function byType($type, $onlyEnabled = false) {
        return array_values(array_filter(self::$equipments, function ($equipment) use ($onlyEnabled) {
            return !$onlyEnabled || $equipment->getIsEnable();
        }));
    }

    public function getId() { return $this->id; }
    public function setName($value) { $this->name = $value; }
    public function getName() { return $this->name; }
    public function setEqType_name($value) { $this->eqType = $value; }
    public function getEqType_name() { return $this->eqType; }
    public function setIsVisible($value) { $this->visible = $value; }
    public function getIsVisible() { return $this->visible; }
    public function getIsEnable() { return $this->enabled; }
    public function setIsEnable($value) { $this->enabled = $value; }
    public function getConfiguration($key = '', $default = '') {
        if ($key === '') {
            return $this->configuration;
        }
        return isset($this->configuration[$key]) && $this->configuration[$key] !== '' ? $this->configuration[$key] : $default;
    }
    public function setConfiguration($key, $value) { $this->configuration[$key] = $value; }
    public function setStatus($key, $value = null) {}
    public function save() {
        $this->preSave();
        if (!$this->id) {
            $this->id = self::$nextId++;
        }
        self::$equipments[$this->id] = $this;
        $this->postSave();
    }
    public function getCmd($type = null, $logicalId = null) {
        $result = array();
        foreach (cmd::$commands as $command) {
            if ($command->eqId === $this->id && ($type === null || $command->type === $type) &&
                ($logicalId === null || $command->logicalId === $logicalId)) {
                if ($logicalId !== null) {
                    return $command;
                }
                $result[] = $command;
            }
        }
        return $logicalId === null ? $result : null;
    }
    public function checkAndUpdateCmd($logicalId, $value) {
        if ($this->enabled && ($command = $this->getCmd('info', $logicalId))) {
            $command->value = $value;
        }
    }
}

class cmd {
    public static $commands = array();
    private static $nextId = 1;
    public $id;
    public $eqId;
    public $logicalId;
    public $type;
    public $value = '';
    public function setEqLogic_id($value) { $this->eqId = $value; }
    public function setLogicalId($value) { $this->logicalId = $value; }
    public function getLogicalId() { return $this->logicalId; }
    public function setName($value) {}
    public function setType($value) { $this->type = $value; }
    public function setSubType($value) {}
    public function setConfiguration($key, $value) {}
    public function getEqLogic() { return eqLogic::$equipments[$this->eqId]; }
    public function save() { $this->id = self::$nextId++; self::$commands[$this->id] = $this; }
    public function remove() { unset(self::$commands[$this->id]); }
    public function execCmd() { return $this->value; }
}

class log {
    public static $messages = array();
    public static function add($plugin, $level, $message) { self::$messages[] = $message; }
}

require_once __DIR__ . '/../core/class/homeoffice.class.php';

function expect($actual, $expected, $message) {
    if ($actual !== $expected) {
        throw new RuntimeException($message . ': ' . var_export($actual, true) . ' !== ' . var_export($expected, true));
    }
}

function value($equipment, $id) {
    return $equipment->getCmd('info', $id)->execCmd();
}

$person = new homeoffice();
$person->save();
$globals = array_values(array_filter(eqLogic::byType('homeoffice'), function ($equipment) {
    return $equipment->getConfiguration('type', 'person') === 'global';
}));
expect(count($globals), 1, 'Synthèse créée automatiquement');
$global = $globals[0];
expect($global->getName(), 'Synthèse Foyer', 'Nom de la synthèse');
expect($global->getEqType_name(), 'homeoffice', 'Type Jeedom de la synthèse');
expect($global->getIsEnable(), 1, 'Synthèse activée');
expect($global->getIsVisible(), 1, 'Synthèse visible');
expect(value($person, 'today'), 'Bureau', 'Planning initial');
expect(value($global, 'count_today'), 0, 'Synthèse initiale');
$global->setIsEnable(0);
$global->save();
$person->save();
expect(count(eqLogic::byType('homeoffice')), 2, 'Synthèse désactivée conservée sans doublon');
expect($global->getIsEnable(), 0, 'Synthèse désactivée non réactivée');
$global->setIsEnable(1);
$global->save();

$today = new DateTimeImmutable('today');
$person->setConfiguration('day' . $today->format('N'), 'Télétravail');
$person->save();
expect(value($person, 'today'), 'Télétravail', 'Planning recalculé immédiatement');
expect(value($global, 'count_today'), 1, 'Synthèse mise à jour après changement du planning');
$person->setConfiguration('day' . $today->format('N'), 'Bureau');
$person->save();

$person->getCmd('action', 'set_today')->execute(array('select' => 'Télétravail'));
$person->getCmd('action', 'set_tomorrow')->execute(array('select' => 'Télétravail'));
$person->setConfiguration('day' . $today->format('N'), 'Repos');
$person->save();
expect(value($person, 'today'), 'Télétravail', 'Forçage conservé après changement du planning');
expect(value($person, 'working_today'), 1, 'Indicateur personnel');
expect(value($global, 'count_today'), 1, 'Nombre de personnes');
expect(value($global, 'any_tomorrow'), 1, 'Télétravail demain');

$other = new homeoffice();
$other->save();
expect(count(eqLogic::byType('homeoffice')), 3, 'Pas de synthèse supplémentaire');
$other->forceStatus('today', 'Télétravail');
expect(value($global, 'count_today'), 2, 'Deux personnes');
$other->setIsEnable(0);
$other->save();
expect(value($global, 'count_today'), 1, 'Personne désactivée exclue');

$duplicate = new homeoffice();
$duplicate->setConfiguration('type', 'global');
try {
    $duplicate->save();
    throw new RuntimeException('La seconde synthèse aurait dû être refusée');
} catch (Exception $exception) {
    if (strpos($exception->getMessage(), 'existe déjà') === false) {
        throw $exception;
    }
}

$person->setConfiguration('manualTodayDate', '2000-01-01');
$person->setConfiguration('manualTomorrowDate', $today->format('Y-m-d'));
$person->setConfiguration('manualTomorrowStatus', 'Télétravail');
$person->checkAndUpdateCmd('tomorrow', 'Télétravail');
homeoffice::cronDaily();
expect(value($person, 'today'), 'Télétravail', 'Bascule et forçage de demain');
$person->forceStatus('today', 'Repos');
homeoffice::cronDaily();
expect(value($person, 'today'), 'Repos', 'Nouveau forçage prioritaire sur celui de la veille');
expect(value($global, 'any_today'), 0, 'Synthèse après bascule');

$keywords = array('Congés' => array('congés'), 'Déplacement' => array('déplacement'), 'Télétravail' => array('#tt', 'télétravail'), 'Bureau' => array('bureau'), 'Repos' => array('repos'));
$date = $today->format('Ymd');
$tomorrow = $today->modify('+1 day')->format('Ymd');
$afterTomorrow = $today->modify('+2 days')->format('Ymd');
$calendar = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nDTSTART;VALUE=DATE:$date\r\nDTEND;VALUE=DATE:$afterTomorrow\r\nSUMMARY:#TT\r\nEND:VEVENT\r\n" .
    "BEGIN:VEVENT\r\nDTSTART;VALUE=DATE:$tomorrow\r\nSUMMARY:CONGÉS\r\nEND:VEVENT\r\n" .
    "BEGIN:VEVENT\r\nDTSTART;VALUE=DATE:$date\r\nSUMMARY:Congés\r\nRRULE:FREQ=DAILY\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
expect(homeoffice::calendarStatuses($calendar, $today, $keywords), array('today' => 'Télétravail', 'tomorrow' => 'Congés'), 'Priorité, dates exclusives et récurrence');

$calendar = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nDTSTART;VALUE=DATE:$date\nDURATION:P1D\nSUMMARY:Télétra\n vail\nEND:VEVENT\nEND:VCALENDAR\n";
expect(homeoffice::calendarStatuses($calendar, $today, $keywords), array('today' => 'Télétravail'), 'Durée et ligne repliée');

$calendarUtc = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nDTSTART:20240601T223000Z\nDTEND:20240601T233000Z\nSUMMARY:#TT\nEND:VEVENT\nEND:VCALENDAR\n";
expect(homeoffice::calendarStatuses($calendarUtc, new DateTimeImmutable('2024-06-01', new DateTimeZone('Europe/Paris')), $keywords), array('tomorrow' => 'Télétravail'), 'Conversion du fuseau horaire');

$calendar = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nDTSTART;TZID=Unknown/Windows:$date" . "T120000\nDTEND;TZID=Unknown/Windows:$date" . "T120000\nSUMMARY:#TT\nEND:VEVENT\nEND:VCALENDAR\n";
expect(homeoffice::calendarStatuses($calendar, $today, $keywords), array('today' => 'Télétravail'), 'Fuseau inconnu et durée nulle');
expect(count(log::$messages), 2, 'Fuseau inconnu journalisé');
log::$messages = array();

if (!function_exists('curl_init')) {
    throw new RuntimeException('Extension PHP cURL requise pour les tests de synchronisation');
}
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if ($socket === false) {
    throw new RuntimeException('Impossible de réserver un port de test : ' . $error);
}
$address = stream_socket_get_name($socket, false);
fclose($socket);
$process = proc_open(array(PHP_BINARY, '-S', $address, __DIR__ . '/ical_server.php'), array(
    0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w'),
), $pipes, __DIR__);
if (!is_resource($process)) {
    throw new RuntimeException('Impossible de lancer le serveur de test');
}
register_shutdown_function(function () use ($process, $pipes) {
    proc_terminate($process);
    foreach ($pipes as $pipe) {
        fclose($pipe);
    }
    proc_close($process);
});
$ready = false;
for ($attempt = 0; $attempt < 50; $attempt++) {
    $probe = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
    if ($probe !== false) {
        fclose($probe);
        $ready = true;
        break;
    }
    usleep(100000);
}
if (!$ready) {
    throw new RuntimeException('Serveur de test indisponible');
}
$baseUrl = 'http://' . $address;
$person->setConfiguration('icalUrl', $baseUrl . '/redirect/3');
$person->setConfiguration('manualTomorrowDate', $today->modify('+1 day')->format('Y-m-d'));
$person->setConfiguration('manualTomorrowStatus', 'Congés');
$person->save();
expect(value($person, 'today'), 'Repos', 'Forçage conservé après synchronisation immédiate');
expect(value($person, 'tomorrow'), 'Congés', 'Forçage de demain conservé après synchronisation immédiate');
expect(value($global, 'any_today'), 0, 'Synthèse après synchronisation');
$person->setConfiguration('manualTodayDate', '2000-01-01');
$person->setConfiguration('manualTomorrowDate', '2000-01-01');
$person->save();
expect(value($person, 'today'), 'Télétravail', 'Synchronisation immédiate après trois redirections');
expect(value($global, 'any_today'), 1, 'Synthèse après modification du calendrier');
$person->setConfiguration('keywords2', '');
$person->save();
expect(value($person, 'today'), 'Repos', 'Champ vide sans détection de ce statut');
$person->setConfiguration('keywords2', '#TT,Télétravail');
$person->setConfiguration('icalEnabled', 0);
$person->setConfiguration('icalUrl', $baseUrl . '/invalid');
$person->save();
expect(value($person, 'today'), 'Repos', 'Planning appliqué après désactivation');
expect($person->getConfiguration('icalUrl'), $baseUrl . '/invalid', 'URL conservée après désactivation');
expect($person->getConfiguration('keywords2'), '#TT,Télétravail', 'Mots-clés conservés après désactivation');
homeoffice::cronHourly();
homeoffice::cronDaily();
expect(count(log::$messages), 0, 'Agenda désactivé ignoré par les tâches planifiées');
$person->setConfiguration('icalUrl', $baseUrl . '/redirect/3');
$person->setConfiguration('icalEnabled', 1);
$person->save();
expect(value($person, 'today'), 'Télétravail', 'Synchronisation immédiate après réactivation');
$person->setConfiguration('icalUrl', $baseUrl . '/invalid');
homeoffice::cronHourly();
expect(value($person, 'today'), 'Télétravail', 'Flux invalide sans perte du statut');
expect(count(log::$messages), 1, 'Erreur iCal journalisée');
$person->setConfiguration('icalUrl', $baseUrl . '/redirect/4');
homeoffice::cronHourly();
$person->setConfiguration('icalUrl', $baseUrl . '/other-protocol');
homeoffice::cronHourly();
$person->setConfiguration('icalUrl', $baseUrl . '/large');
homeoffice::cronHourly();
expect(value($person, 'today'), 'Télétravail', 'Échecs de téléchargement sans perte du statut');
expect(count(log::$messages), 4, 'Redirections excessives, protocole et taille refusés');
$person->save();
expect(value($person, 'today'), 'Repos', 'Retour au planning après échec à la sauvegarde');

try {
    $person->forceStatus('today', 'Statut inconnu');
    throw new RuntimeException('Le forçage aurait dû être refusé');
} catch (Exception $exception) {
    if (strpos($exception->getMessage(), 'invalide') === false) {
        throw $exception;
    }
}

$calendar = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nDTSTART:20240230T120000Z\nSUMMARY:#TT\nEND:VEVENT\nEND:VCALENDAR\n";
try {
    homeoffice::calendarStatuses($calendar, $today, $keywords);
    throw new RuntimeException('Une date invalide aurait dû être refusée');
} catch (Exception $exception) {
    if (strpos($exception->getMessage(), 'Date iCal invalide') === false) {
        throw $exception;
    }
}

echo "Tests homeoffice réussis\n";
