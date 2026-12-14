<?php

class homeoffice extends eqLogic {
    private const STATUSES = array('Congés', 'Déplacement', 'Télétravail', 'Bureau', 'Repos');

    public function preSave() {
        $type = $this->getConfiguration('type', 'person');
        if (!in_array($type, array('person', 'global'), true)) {
            throw new Exception(__('Type d\'équipement invalide', __FILE__));
        }
        if ($type === 'global') {
            foreach (eqLogic::byType('homeoffice') as $equipment) {
                if ($equipment->getConfiguration('type', 'person') === 'global' && $equipment->getId() != $this->getId()) {
                    throw new Exception(__('Une synthèse du foyer existe déjà', __FILE__));
                }
            }
        }
        for ($day = 1; $day <= 7; $day++) {
            $value = $this->getConfiguration('day' . $day, 'Bureau');
            if ($type === 'person' && !in_array($value, self::STATUSES, true)) {
                throw new Exception(__('Statut du planning invalide', __FILE__));
            }
        }
        $url = trim($this->getConfiguration('icalUrl', ''));
        if ($this->calendarEnabled() && $url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), array('http', 'https'), true))) {
            throw new Exception(__('L\'URL iCal doit être une URL HTTP ou HTTPS valide', __FILE__));
        }
    }

    public function postSave() {
        $person = $this->getConfiguration('type', 'person') === 'person';
        $definitions = $person ? array(
            'today' => array('Statut Aujourd\'hui', 'info', 'string'),
            'tomorrow' => array('Statut Demain', 'info', 'string'),
            'working_today' => array('En Télétravail', 'info', 'binary'),
            'set_today' => array('Définir Aujourd\'hui', 'action', 'select'),
            'set_tomorrow' => array('Définir Demain', 'action', 'select'),
        ) : array(
            'any_today' => array('Télétravail en cours', 'info', 'binary'),
            'count_today' => array('Nombre en télétravail', 'info', 'numeric'),
            'any_tomorrow' => array('Télétravail demain', 'info', 'binary'),
        );
        $managedIds = array('today', 'tomorrow', 'working_today', 'set_today', 'set_tomorrow', 'any_today', 'count_today', 'any_tomorrow');
        foreach ($this->getCmd() as $command) {
            if (in_array($command->getLogicalId(), $managedIds, true) && !isset($definitions[$command->getLogicalId()])) {
                $command->remove();
            }
        }
        foreach ($definitions as $id => $definition) {
            $command = $this->getCmd(null, $id);
            if (!is_object($command)) {
                $command = new homeofficeCmd();
                $command->setEqLogic_id($this->getId());
                $command->setLogicalId($id);
                $command->setName($definition[0]);
                $command->setType($definition[1]);
                $command->setSubType($definition[2]);
                if ($definition[2] === 'select') {
                    $options = array();
                    foreach (self::STATUSES as $status) {
                        $options[] = $status . '|' . $status;
                    }
                    $command->setConfiguration('listValue', implode(';', $options));
                }
                $command->save();
            }
        }
        if ($person) {
            $hasGlobal = false;
            foreach (eqLogic::byType('homeoffice') as $equipment) {
                if ($equipment->getConfiguration('type', 'person') === 'global') {
                    $hasGlobal = true;
                    break;
                }
            }
            if (!$hasGlobal) {
                $global = new homeoffice();
                $global->setName('Synthèse Foyer');
                $global->setEqType_name('homeoffice');
                $global->setConfiguration('type', 'global');
                $global->setIsEnable(1);
                $global->setIsVisible(1);
                $global->save();
            }
        }
        if ($person && $this->getIsEnable() && !$this->syncCalendar()) {
            $today = new DateTimeImmutable('today');
            foreach (array('today' => $today, 'tomorrow' => $today->modify('+1 day')) as $id => $date) {
                $status = $this->manualStatus($date);
                $this->checkAndUpdateCmd($id, $status === null ? $this->plannedStatus($date) : $status);
            }
            $this->updateWorkingToday();
        }
        self::refreshGlobal();
    }

    public function postRemove() {
        self::refreshGlobal();
    }

    private function plannedStatus(DateTimeImmutable $date) {
        return $this->getConfiguration('day' . $date->format('N'), 'Bureau');
    }

    private function manualStatus(DateTimeImmutable $date) {
        foreach (array('manualToday', 'manualTomorrow') as $key) {
            if ($this->getConfiguration($key . 'Date', '') === $date->format('Y-m-d')) {
                return $this->getConfiguration($key . 'Status', '');
            }
        }
        return null;
    }

    public function forceStatus($period, $status) {
        if (!$this->getIsEnable() || $this->getConfiguration('type', 'person') !== 'person' ||
            !in_array($period, array('today', 'tomorrow'), true) || !in_array($status, self::STATUSES, true)) {
            throw new Exception(__('Forçage de statut invalide', __FILE__));
        }
        $date = new DateTimeImmutable($period);
        $key = $period === 'today' ? 'manualToday' : 'manualTomorrow';
        $this->setConfiguration($key . 'Date', $date->format('Y-m-d'));
        $this->setConfiguration($key . 'Status', $status);
        $this->save();
        $this->applyStatus($period, $status);
    }

    private function applyStatus($period, $status) {
        $this->checkAndUpdateCmd($period, $status);
        if ($period === 'today') {
            $this->updateWorkingToday();
        }
        self::refreshGlobal();
    }

    private function updateWorkingToday() {
        $this->checkAndUpdateCmd('working_today', $this->getCmd('info', 'today')->execCmd() === 'Télétravail' ? 1 : 0);
    }

    public static function refreshGlobal() {
        $count = 0;
        $tomorrow = false;
        $global = null;
        foreach (eqLogic::byType('homeoffice', true) as $equipment) {
            if ($equipment->getConfiguration('type', 'person') === 'global') {
                $global = $equipment;
                continue;
            }
            $todayCmd = $equipment->getCmd('info', 'today');
            $tomorrowCmd = $equipment->getCmd('info', 'tomorrow');
            if (is_object($todayCmd) && $todayCmd->execCmd() === 'Télétravail') {
                $count++;
            }
            if (is_object($tomorrowCmd) && $tomorrowCmd->execCmd() === 'Télétravail') {
                $tomorrow = true;
            }
        }
        if (is_object($global)) {
            $global->checkAndUpdateCmd('any_today', $count > 0 ? 1 : 0);
            $global->checkAndUpdateCmd('count_today', $count);
            $global->checkAndUpdateCmd('any_tomorrow', $tomorrow ? 1 : 0);
        }
    }

    public static function cronDaily() {
        foreach (eqLogic::byType('homeoffice', true) as $equipment) {
            if ($equipment->getConfiguration('type', 'person') !== 'person') {
                continue;
            }
            $today = new DateTimeImmutable('today');
            $tomorrow = $today->modify('+1 day');
            $next = $equipment->getCmd('info', 'tomorrow')->execCmd();
            $equipment->applyStatus('today', $equipment->manualStatus($today) ?: ($next !== '' ? $next : $equipment->plannedStatus($today)));
            $equipment->applyStatus('tomorrow', $equipment->manualStatus($tomorrow) ?: $equipment->plannedStatus($tomorrow));
            $equipment->syncCalendar(true);
        }
    }

    public static function cronHourly() {
        foreach (eqLogic::byType('homeoffice', true) as $equipment) {
            if ($equipment->getConfiguration('type', 'person') === 'person') {
                $equipment->syncCalendar();
            }
        }
    }

    private function calendarEnabled() {
        $default = trim($this->getConfiguration('icalUrl', '')) !== '' ? 1 : 0;
        return (string) $this->getConfiguration('icalEnabled', $default) === '1';
    }

    private function syncCalendar($preserveToday = false) {
        $url = trim($this->getConfiguration('icalUrl', ''));
        if (!$this->calendarEnabled() || $url === '') {
            return false;
        }
        try {
            $calendar = self::downloadCalendar($url);
            $today = new DateTimeImmutable('today');
            $matches = self::calendarStatuses($calendar, $today, $this->keywords());
            foreach (array('today' => $today, 'tomorrow' => $today->modify('+1 day')) as $period => $date) {
                $status = $this->manualStatus($date);
                if ($status === null) {
                    if ($period === 'today' && $preserveToday && !isset($matches[$period])) {
                        continue;
                    }
                    $status = isset($matches[$period]) ? $matches[$period] : $this->plannedStatus($date);
                }
                $this->applyStatus($period, $status);
            }
            return true;
        } catch (Exception $exception) {
            log::add('homeoffice', 'error', 'Synchronisation iCal de l\'équipement #' . $this->getId() . ' : ' . $exception->getMessage());
            return false;
        }
    }

    private static function downloadCalendar($url) {
        if (!function_exists('curl_init')) {
            throw new Exception('Extension PHP cURL indisponible');
        }
        $handle = curl_init($url);
        if ($handle === false) {
            throw new Exception('Initialisation cURL impossible');
        }
        $calendar = '';
        $tooLarge = false;
        try {
            $options = array(
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_FAILONERROR => true,
                CURLOPT_WRITEFUNCTION => function ($handle, $data) use (&$calendar, &$tooLarge) {
                    $length = strlen($data);
                    if (strlen($calendar) + $length > 2097152) {
                        $tooLarge = true;
                        return 0;
                    }
                    $calendar .= $data;
                    return $length;
                },
            );
            if (defined('CURLOPT_PROTOCOLS_STR') && defined('CURLOPT_REDIR_PROTOCOLS_STR')) {
                $options[CURLOPT_PROTOCOLS_STR] = 'http,https';
                $options[CURLOPT_REDIR_PROTOCOLS_STR] = 'http,https';
            } else {
                $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
                $options[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            }
            if (!curl_setopt_array($handle, $options)) {
                throw new Exception('Configuration cURL impossible');
            }
            if (curl_exec($handle) === false) {
                if ($tooLarge) {
                    throw new Exception('Fichier iCal supérieur à 2 Mo');
                }
                throw new Exception('Téléchargement iCal impossible (erreur cURL ' . curl_errno($handle) . ')');
            }
        } finally {
            curl_close($handle);
        }
        return $calendar;
    }

    private function keywords() {
        $defaults = array(
            'Congés' => 'Congés',
            'Déplacement' => 'Déplacement',
            'Télétravail' => '#TT,Télétravail',
            'Bureau' => 'Bureau',
            'Repos' => 'Repos',
        );
        $configuration = $this->getConfiguration();
        $result = array();
        foreach (self::STATUSES as $index => $status) {
            $key = 'keywords' . $index;
            $value = array_key_exists($key, $configuration) ? $configuration[$key] : $defaults[$status];
            $result[$status] = array_filter(array_map('trim', explode(',', $value)), 'strlen');
        }
        return $result;
    }

    public static function calendarStatuses($calendar, DateTimeImmutable $today, array $keywords) {
        if (preg_match('//u', $calendar) !== 1) {
            throw new Exception('Encodage iCal invalide');
        }
        $calendar = preg_replace("/\\r?\\n[ \\t]/", '', $calendar);
        $lines = preg_split('/\\r\\n|\\n|\\r/', $calendar);
        if (!in_array('BEGIN:VCALENDAR', $lines, true) || !in_array('END:VCALENDAR', $lines, true)) {
            throw new Exception('Flux iCal invalide');
        }
        $events = array();
        $event = null;
        foreach ($lines as $line) {
            if ($line === 'BEGIN:VEVENT') {
                if ($event !== null) {
                    throw new Exception('Événement iCal invalide');
                }
                $event = array();
            } elseif ($line === 'END:VEVENT') {
                if ($event === null) {
                    throw new Exception('Événement iCal invalide');
                }
                $events[] = $event;
                $event = null;
            } elseif ($event !== null && strpos($line, ':') !== false) {
                list($property, $value) = explode(':', $line, 2);
                $parts = explode(';', $property);
                $name = strtoupper(array_shift($parts));
                $event[$name][] = array($value, $parts);
            }
        }
        if ($event !== null) {
            throw new Exception('Événement iCal incomplet');
        }
        $matches = array();
        $days = array('today' => $today->setTime(0, 0), 'tomorrow' => $today->modify('+1 day')->setTime(0, 0));
        foreach ($events as $item) {
            if (isset($item['RRULE']) || isset($item['RDATE']) || isset($item['EXRULE']) || isset($item['RECURRENCE-ID']) ||
                (isset($item['STATUS'][0][0]) && strtoupper($item['STATUS'][0][0]) === 'CANCELLED')) {
                continue;
            }
            if (!isset($item['DTSTART'][0])) {
                throw new Exception('Événement iCal sans date de début');
            }
            $start = self::calendarDate($item['DTSTART'][0], $today->getTimezone());
            if (isset($item['DTEND'][0])) {
                $end = self::calendarDate($item['DTEND'][0], $today->getTimezone());
            } elseif (isset($item['DURATION'][0][0])) {
                try {
                    $end = $start->add(new DateInterval($item['DURATION'][0][0]));
                } catch (Exception $exception) {
                    throw new Exception('Durée iCal invalide');
                }
            } elseif (strlen($item['DTSTART'][0][0]) === 8) {
                $end = $start->modify('+1 day');
            } else {
                $end = $start->modify('+1 second');
            }
            if ($end <= $start) {
                $end = $start->modify('+1 second');
            }
            $text = '';
            foreach (array('SUMMARY', 'DESCRIPTION', 'LOCATION') as $field) {
                foreach (isset($item[$field]) ? $item[$field] : array() as $entry) {
                    $text .= ' ' . str_replace(array('\\n', '\\N', '\\,', '\\;', '\\\\'), array(' ', ' ', ',', ';', '\\'), $entry[0]);
                }
            }
            foreach (self::STATUSES as $status) {
                $found = false;
                foreach (isset($keywords[$status]) ? $keywords[$status] : array() as $keyword) {
                    if ($keyword !== '' && preg_match('/' . preg_quote($keyword, '/') . '/iu', $text) === 1) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    continue;
                }
                foreach ($days as $period => $day) {
                    if ($start < $day->modify('+1 day') && $end > $day &&
                        (!isset($matches[$period]) || array_search($status, self::STATUSES, true) < array_search($matches[$period], self::STATUSES, true))) {
                        $matches[$period] = $status;
                    }
                }
                break;
            }
        }
        return $matches;
    }

    private static function calendarDate(array $property, DateTimeZone $localZone) {
        $value = $property[0];
        $zone = $localZone;
        foreach ($property[1] as $parameter) {
            if (stripos($parameter, 'TZID=') === 0) {
                try {
                    $zone = new DateTimeZone(trim(substr($parameter, 5), '"'));
                } catch (Exception $exception) {
                    $zone = $localZone;
                    log::add('homeoffice', 'warning', 'Fuseau horaire iCal inconnu : utilisation du fuseau local Jeedom.');
                }
            }
        }
        if (substr($value, -1) === 'Z') {
            $zone = new DateTimeZone('UTC');
            $value = substr($value, 0, -1);
        }
        $format = strlen($value) === 8 ? 'Ymd' : 'Ymd\\THis';
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value, $zone);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) || $date->format($format) !== $value) {
            throw new Exception('Date iCal invalide');
        }
        return $date;
    }
}

class homeofficeCmd extends cmd {
    public function dontRemoveCmd() {
        return true;
    }

    public function execute($_options = array()) {
        $periods = array('set_today' => 'today', 'set_tomorrow' => 'tomorrow');
        $id = $this->getLogicalId();
        if (!isset($periods[$id]) || !isset($_options['select'])) {
            throw new Exception(__('Commande ou statut invalide', __FILE__));
        }
        $this->getEqLogic()->forceStatus($periods[$id], $_options['select']);
    }
}
