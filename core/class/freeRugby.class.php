<?php
/* This file is part of the Jeedom plugin freeRugby.
 * Licensed under the GNU General Public License v3 or later.
 */

require_once __DIR__ . '/../../../../core/php/core.inc.php';
require_once __DIR__ . '/freeRugbyGuide.class.php';

class freeRugby extends eqLogic {

    const DEFAULT_URL = 'https://xmltvfr.fr/xmltv/xmltv_tnt.xml.gz';
    const CACHE_KEY = 'freeRugby::guide';

    /** Channels of the xmltvfr.fr TNT guide: id => array(name, free-to-air) */
    const CHANNELS = array(
        'TF1.fr' => array('TF1', true),
        'France2.fr' => array('France 2', true),
        'France3.fr' => array('France 3', true),
        'France4.fr' => array('France 4', true),
        'France5.fr' => array('France 5', true),
        'M6.fr' => array('M6', true),
        'Arte.fr' => array('Arte', true),
        'LEquipe21.fr' => array('L\'Équipe', true),
        'TMC.fr' => array('TMC', true),
        'NT1.fr' => array('TFX', true),
        'W9.fr' => array('W9', true),
        '6ter.fr' => array('6ter', true),
        'TF1SeriesFilms.fr' => array('TF1 Séries Films', true),
        'Numero23.fr' => array('RMC Story', true),
        'RMCDecouverte.fr' => array('RMC Découverte', true),
        'CStar.fr' => array('CStar', true),
        'Gulli.fr' => array('Gulli', true),
        'Cherie25.fr' => array('Chérie 25', true),
        'T18.fr' => array('T18', true),
        'NOVO19.fr' => array('Novo19', true),
        'LaChaineParlementaire.fr' => array('LCP', true),
        'BFMTV.fr' => array('BFMTV', true),
        'CNews.fr' => array('CNews', true),
        'LCI.fr' => array('LCI', true),
        'FranceInfo.fr' => array('franceinfo', true),
        'CanalPlus.fr' => array('Canal+', false),
        'CanalPlusSport.fr' => array('Canal+ Sport', false),
        'CanalPlusCinema.fr' => array('Canal+ Cinéma', false),
        'ParisPremiere.fr' => array('Paris Première', false),
        'PlanetePlus.fr' => array('Planète+', false),
    );

    /* ------------------------------------------------------------------ */
    /* Channels                                                           */
    /* ------------------------------------------------------------------ */

    public static function channelKey($channelId) {
        return 'ch_' . preg_replace('/[^A-Za-z0-9]/', '_', $channelId);
    }

    /** Known channels plus any new one seen in the last guide: id => array(name, free) */
    public static function getChannelList() {
        $list = self::CHANNELS;
        $guide = self::getGuide();
        if (isset($guide['channels']) && is_array($guide['channels'])) {
            foreach ($guide['channels'] as $id => $name) {
                if (!isset($list[$id])) {
                    $list[$id] = array($name, false);
                }
            }
        }
        return $list;
    }

    /* ------------------------------------------------------------------ */
    /* Guide download                                                     */
    /* ------------------------------------------------------------------ */

    public static function getGuide() {
        $raw = cache::byKey(self::CACHE_KEY)->getValue('');
        $guide = is_array($raw) ? $raw : json_decode($raw, true);
        return is_array($guide) ? $guide : array();
    }

    private static function download($url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 180,
            CURLOPT_USERAGENT => 'Jeedom-freeRugby',
            CURLOPT_ENCODING => '',
        ));
        $data = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($data === false || $code != 200) {
            throw new Exception(__('Téléchargement du guide TV impossible', __FILE__) . ' (' . ($error != '' ? $error : 'HTTP ' . $code) . ')');
        }
        if (substr($data, 0, 2) === "\x1f\x8b") {
            $data = gzdecode($data);
            if ($data === false) {
                throw new Exception(__('Guide TV compressé illisible', __FILE__));
            }
        }
        return $data;
    }

    /**
     * Downloads and parses the guide when it is older than the configured delay.
     * @param bool $force ignore the delay (still at most once every 10 minutes)
     * @return bool true when a new guide was loaded
     */
    public static function refreshGuide($force = false) {
        $last = intval(config::byKey('lastFetch', __CLASS__, 0));
        $hours = max(1, intval(config::byKey('refreshHours', __CLASS__, 6)));
        $guide = self::getGuide();
        $minAge = $force ? 600 : $hours * 3600;
        if (!empty($guide) && time() - $last < $minAge) {
            return false;
        }
        // After a failure, wait 30 minutes before trying again
        $lastAttempt = intval(config::byKey('lastAttempt', __CLASS__, 0));
        if (!$force && !empty($guide) && time() - $lastAttempt < 1800) {
            return false;
        }
        config::save('lastAttempt', time(), __CLASS__);
        $url = trim(config::byKey('guideUrl', __CLASS__, self::DEFAULT_URL));
        if ($url == '') {
            $url = self::DEFAULT_URL;
        }
        try {
            log::add(__CLASS__, 'debug', 'Téléchargement du guide TV : ' . $url);
            $parsed = freeRugbyGuide::parse(self::download($url));
        } catch (Exception $e) {
            config::save('lastStatus', $e->getMessage(), __CLASS__);
            log::add(__CLASS__, 'warning', $e->getMessage());
            return false;
        }
        $parsed['fetched'] = time();
        cache::set(self::CACHE_KEY, json_encode($parsed), 0);
        config::save('lastFetch', time(), __CLASS__);
        config::save('lastStatus', sprintf(__('%d chaînes, %d matchs de rugby trouvés', __FILE__), count($parsed['channels']), count($parsed['matches'])), __CLASS__);
        log::add(__CLASS__, 'info', 'Guide TV chargé : ' . count($parsed['channels']) . ' chaînes, ' . count($parsed['matches']) . ' matchs de rugby (toutes chaînes)');
        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Cron                                                               */
    /* ------------------------------------------------------------------ */

    public static function cron5() {
        self::refreshGuide(false);
        self::updateAll();
    }

    public static function updateAll() {
        $guide = self::getGuide();
        foreach (eqLogic::byType(__CLASS__, true) as $eqLogic) {
            try {
                $eqLogic->updateFromGuide($guide);
            } catch (Exception $e) {
                log::add(__CLASS__, 'error', $eqLogic->getHumanName() . ' : ' . $e->getMessage());
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Formatting                                                         */
    /* ------------------------------------------------------------------ */

    public static function formatDate($timestamp) {
        $days = array('dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.');
        $day = date('Y-m-d', $timestamp);
        if ($day == date('Y-m-d')) {
            $label = __('aujourd\'hui', __FILE__);
        } elseif ($day == date('Y-m-d', strtotime('+1 day'))) {
            $label = __('demain', __FILE__);
        } else {
            $label = $days[intval(date('w', $timestamp))] . ' ' . date('d/m', $timestamp);
        }
        return $label . ' ' . __('à', __FILE__) . ' ' . date('H\hi', $timestamp);
    }

    public static function matchLabel($match) {
        $label = $match['competition'];
        if ($match['fixture'] != '') {
            $label .= ' : ' . $match['fixture'];
        }
        if ($match['rerun']) {
            $label .= ' (' . __('rediffusion', __FILE__) . ')';
        }
        return $label;
    }

    /* ------------------------------------------------------------------ */
    /* Equipment                                                          */
    /* ------------------------------------------------------------------ */

    public function preInsert() {
        foreach (self::CHANNELS as $id => $channel) {
            $this->setConfiguration(self::channelKey($id), $channel[1] ? 1 : 0);
        }
        $this->setConfiguration('alertMinutes', 30);
        $this->setConfiguration('horizonDays', 7);
        $this->setConfiguration('includeReruns', 0);
        $this->setConfiguration('notifyNew', 1);
        $this->setConfiguration('notifyBefore', 1);
    }

    public function postSave() {
        $this->createCommands();
        if ($this->getIsEnable()) {
            try {
                self::refreshGuide(false);
                $this->updateFromGuide(self::getGuide(), false);
            } catch (Exception $e) {
                log::add(__CLASS__, 'warning', $e->getMessage());
            }
        }
    }

    private function keywords($key) {
        $words = array();
        foreach (preg_split('/[,;]/', $this->getConfiguration($key, '')) as $word) {
            $word = trim(mb_strtolower($word, 'UTF-8'));
            if ($word != '') {
                $words[] = $word;
            }
        }
        return $words;
    }

    /** The matches of the guide this equipment cares about, from now to the horizon. */
    public function selectMatches($guide) {
        if (!isset($guide['matches']) || !is_array($guide['matches'])) {
            return array();
        }
        $now = time();
        $horizon = $now + max(1, intval($this->getConfiguration('horizonDays', 7))) * 86400;
        $includeReruns = $this->getConfiguration('includeReruns', 0) == 1;
        $include = $this->keywords('includeKeywords');
        $exclude = $this->keywords('excludeKeywords');
        $result = array();
        foreach ($guide['matches'] as $match) {
            if ($match['stop'] <= $now || $match['start'] > $horizon) {
                continue;
            }
            if ($this->getConfiguration(self::channelKey($match['channel']), 0) != 1) {
                continue;
            }
            if ($match['rerun'] && !$includeReruns) {
                continue;
            }
            $text = mb_strtolower($match['title'] . ' ' . $match['subtitle'], 'UTF-8');
            $skip = false;
            foreach ($exclude as $word) {
                if (strpos($text, $word) !== false) {
                    $skip = true;
                    break;
                }
            }
            if (!$skip && count($include) > 0) {
                $skip = true;
                $fullText = $text . ' ' . mb_strtolower($match['desc'], 'UTF-8');
                foreach ($include as $word) {
                    if (strpos($fullText, $word) !== false) {
                        $skip = false;
                        break;
                    }
                }
            }
            if (!$skip) {
                $result[] = $match;
            }
        }
        return $result;
    }

    /** Updates the commands and sends the notifications. */
    public function updateFromGuide($guide, $notify = true) {
        $matches = $this->selectMatches($guide);
        $now = time();
        $alertMinutes = max(0, intval($this->getConfiguration('alertMinutes', 30)));

        $current = null;
        $next = null;
        foreach ($matches as $match) {
            if ($match['start'] <= $now && $current === null) {
                $current = $match;
            } elseif ($match['start'] > $now && $next === null) {
                $next = $match;
            }
        }

        $this->checkAndUpdateCmd('en_cours', $current !== null ? 1 : 0);
        $this->checkAndUpdateCmd('en_cours_match', $current !== null ? $current['channelName'] . ' : ' . self::matchLabel($current) : '');
        if ($next !== null) {
            $this->checkAndUpdateCmd('prochain', $next['channelName'] . ', ' . self::formatDate($next['start']) . ' : ' . self::matchLabel($next));
            $this->checkAndUpdateCmd('prochain_match', self::matchLabel($next));
            $this->checkAndUpdateCmd('prochain_chaine', $next['channelName']);
            $this->checkAndUpdateCmd('prochain_debut', self::formatDate($next['start']));
            $this->checkAndUpdateCmd('prochain_timestamp', $next['start']);
            $this->checkAndUpdateCmd('prochain_delai', intval(floor(($next['start'] - $now) / 60)));
        } else {
            $this->checkAndUpdateCmd('prochain', __('Aucun match en clair prévu', __FILE__));
            $this->checkAndUpdateCmd('prochain_match', '');
            $this->checkAndUpdateCmd('prochain_chaine', '');
            $this->checkAndUpdateCmd('prochain_debut', '');
            $this->checkAndUpdateCmd('prochain_timestamp', 0);
            $this->checkAndUpdateCmd('prochain_delai', -1);
        }
        $imminent = $next !== null && $next['start'] - $now <= $alertMinutes * 60;
        $this->checkAndUpdateCmd('imminent', $imminent ? 1 : 0);
        $this->checkAndUpdateCmd('nb_matchs', count($matches));

        $lines = array();
        foreach ($matches as $match) {
            $lines[] = self::formatDate($match['start']) . ' - ' . $match['channelName'] . ' - ' . self::matchLabel($match);
        }
        $this->checkAndUpdateCmd('liste', count($lines) > 0 ? implode('<br>', $lines) : __('Aucun match en clair prévu', __FILE__));

        $this->handleNotifications($matches, $alertMinutes, $notify);
    }

    /** Announces each new match once, then reminds it shortly before kick-off. */
    private function handleNotifications($matches, $alertMinutes, $notify) {
        $now = time();
        $sent = $this->getCache('notified', array());
        if (!is_array($sent)) {
            $sent = array();
        }
        // Forget matches that are over
        foreach ($sent as $key => $stop) {
            if ($stop < $now) {
                unset($sent[$key]);
            }
        }
        foreach ($matches as $match) {
            $id = $match['channel'] . '|' . $match['start'];
            $label = $match['channelName'] . ', ' . self::formatDate($match['start']) . ' : ' . self::matchLabel($match);
            if (!isset($sent['new|' . $id])) {
                $sent['new|' . $id] = $match['stop'];
                if ($notify && $match['start'] > $now) {
                    $this->checkAndUpdateCmd('annonce', $label);
                    if ($this->getConfiguration('notifyNew', 1) == 1) {
                        $this->sendNotification(__('Rugby en clair', __FILE__), $label);
                    }
                }
            }
            if (!isset($sent['soon|' . $id]) && $match['start'] > $now && $match['start'] - $now <= $alertMinutes * 60) {
                $sent['soon|' . $id] = $match['stop'];
                if ($notify && $this->getConfiguration('notifyBefore', 1) == 1) {
                    $minutes = max(1, intval(round(($match['start'] - $now) / 60)));
                    $message = sprintf(__('Dans %d min sur %s : %s', __FILE__), $minutes, $match['channelName'], self::matchLabel($match));
                    $this->sendNotification(__('Rugby en clair', __FILE__), $message);
                }
            }
        }
        $this->setCache('notified', $sent);
    }

    private function sendNotification($title, $message) {
        $cmdIds = trim($this->getConfiguration('notifyCmd', ''));
        if ($cmdIds == '') {
            return;
        }
        foreach (explode('&&', $cmdIds) as $cmdId) {
            // Accepts "#123#" as well as "#[Objet][Équipement][Commande]#"
            try {
                $cmd = cmd::byString(trim($cmdId));
            } catch (Exception $e) {
                $cmd = null;
            }
            if (!is_object($cmd)) {
                log::add(__CLASS__, 'warning', $this->getHumanName() . ' : ' . __('commande de notification introuvable', __FILE__) . ' ' . $cmdId);
                continue;
            }
            try {
                $cmd->execCmd(array('title' => $title, 'message' => $message));
                log::add(__CLASS__, 'info', $this->getHumanName() . ' : notification envoyée : ' . $message);
            } catch (Exception $e) {
                log::add(__CLASS__, 'warning', $this->getHumanName() . ' : ' . $e->getMessage());
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Commands                                                           */
    /* ------------------------------------------------------------------ */

    private function commandDefinitions() {
        return array(
            array('prochain', 'Prochain match', 'info', 'string'),
            array('prochain_match', 'Prochain match - Affiche', 'info', 'string', array('visible' => 0)),
            array('prochain_chaine', 'Prochain match - Chaîne', 'info', 'string', array('visible' => 0)),
            array('prochain_debut', 'Prochain match - Début', 'info', 'string', array('visible' => 0)),
            array('prochain_timestamp', 'Prochain match - Horodatage', 'info', 'numeric', array('visible' => 0)),
            array('prochain_delai', 'Prochain match - Délai', 'info', 'numeric', array('visible' => 0, 'unite' => 'min')),
            array('imminent', 'Match imminent', 'info', 'binary'),
            array('en_cours', 'Match en cours', 'info', 'binary'),
            array('en_cours_match', 'Match en cours - Affiche', 'info', 'string'),
            array('nb_matchs', 'Nombre de matchs prévus', 'info', 'numeric'),
            array('liste', 'Liste des matchs', 'info', 'string'),
            array('annonce', 'Dernier match annoncé', 'info', 'string', array('visible' => 0)),
            array('refresh', 'Rafraîchir', 'action', 'other'),
        );
    }

    public function createCommands() {
        $order = 0;
        foreach ($this->commandDefinitions() as $def) {
            list($logicalId, $name, $type, $subType) = $def;
            $opt = isset($def[4]) ? $def[4] : array();
            $cmd = $this->getCmd($type, $logicalId);
            if (is_object($cmd)) {
                $order++;
                continue;
            }
            $cmd = new freeRugbyCmd();
            $cmd->setEqLogic_id($this->getId());
            $cmd->setLogicalId($logicalId);
            $cmd->setName(__($name, __FILE__));
            $cmd->setType($type);
            $cmd->setSubType($subType);
            $cmd->setOrder($order++);
            $cmd->setIsVisible(isset($opt['visible']) ? $opt['visible'] : 1);
            if ($type == 'info') {
                $cmd->setIsHistorized(0);
            }
            if (isset($opt['unite'])) {
                $cmd->setUnite($opt['unite']);
            }
            $cmd->save();
        }
    }
}

class freeRugbyCmd extends cmd {

    public function dontRemoveCmd() {
        return true;
    }

    public function execute($_options = array()) {
        if ($this->getLogicalId() == 'refresh') {
            freeRugby::refreshGuide(true);
            $this->getEqLogic()->updateFromGuide(freeRugby::getGuide());
        }
    }
}
