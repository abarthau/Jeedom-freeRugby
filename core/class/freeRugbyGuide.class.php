<?php
/* This file is part of the Jeedom plugin freeRugby.
 * Licensed under the GNU General Public License v3 or later.
 *
 * Reads an XMLTV guide and extracts the rugby matches it contains.
 * No dependency on Jeedom, so it can be tested on its own (see tests/).
 */

class freeRugbyGuide {

    /** Words that mark a programme about rugby that is not a match (magazines, debriefs...). */
    const EXCLUDE_PATTERN = '/(?<!\p{L})(magazine|mag|club|d[ée]brief|avant-match|apr[èe]s-match|r[ée]sum[ée]s?|plateau|tirage|journal|hebdo|story|portrait|documentaire|l[ée]gendes?|best of|meilleurs moments|greatest|point par point|fractionn[ée]|manager|soir de rugby|tout le sport|stade 2)(?!\p{L})/u';

    /** Competitions whose name alone identifies a rugby broadcast. */
    const COMPETITION_PATTERN = '/(six nations|6 nations|top 14|pro d2|champions cup|challenge cup|coupe du monde de rugby|rugby world cup|autumn nations|nations championship|rugby championship|super rugby|test[- ]match|tourn[ée]e d\'automne|[ée]lite 1|wxv|sevens|rugby [àa] (7|xiii|xv)|rugby league|super league)/u';

    /** "Team A / Team B", "Team A - Team B", "Team A vs Team B", "Team A contre Team B" */
    const FIXTURE_PATTERN = '/\S\s+(\/|-|–|vs\.?|contre)\s+\S/u';

    private static function lower($text) {
        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    public static function hasFixture($text) {
        return (bool) preg_match(self::FIXTURE_PATTERN, $text);
    }

    /**
     * Is this programme a rugby match (live or recorded), rather than a magazine about rugby?
     */
    public static function isRugbyMatch($title, $subtitle, array $categories) {
        $title = self::lower(trim($title));
        $subtitle = self::lower(trim($subtitle));
        $cats = self::lower(implode(' ', $categories));
        if ($title === '') {
            return false;
        }
        if (preg_match(self::EXCLUDE_PATTERN, $title)) {
            return false;
        }
        if (strpos($cats, 'magazine') !== false || strpos($cats, 'documentaire') !== false) {
            return false;
        }
        // "Rugby : Top 14 | Bordeaux-Bègles / Pau", "Rugby à XV : ..."
        if (preg_match('/^rugby\b/u', $title)) {
            return true;
        }
        // "Pau / Clermont-Auvergne" with sub-title "Rugby. Top 14. 13e journée."
        if (preg_match('/^rugby\b/u', $subtitle) && ($cats === '' || strpos($cats, 'sport') !== false || strpos($cats, 'rugby') !== false)) {
            return true;
        }
        $all = $title . ' ' . $subtitle;
        if (strpos($cats, 'rugby') !== false) {
            return self::hasFixture($all) || (bool) preg_match(self::COMPETITION_PATTERN, $all);
        }
        // "Tournoi des Six Nations" filed under the generic "Sport" category
        if ($cats === '' || strpos($cats, 'sport') !== false) {
            return (bool) preg_match(self::COMPETITION_PATTERN, $title);
        }
        return false;
    }

    /**
     * Splits "Rugby : Top 14 | Bordeaux-Bègles / Pau" into competition and fixture.
     * @return array(competition, fixture)
     */
    public static function splitTitle($title, $subtitle) {
        // Fixture in the title, competition in the sub-title: "Rugby. Top 14. 13e journée."
        if (!preg_match('/^rugby\b/iu', trim($title)) && preg_match('/^rugby\s*[.:]\s*(.+)$/iu', trim($subtitle), $m)) {
            $bits = array_values(array_filter(array_map('trim', preg_split('/\.\s*/u', $m[1])), 'strlen'));
            return array(count($bits) > 0 ? $bits[0] : 'Rugby', trim($title));
        }
        $title = trim(preg_replace('/^rugby\s*[:\-–]\s*/iu', '', trim($title)));
        $parts = preg_split('/\s+\|\s+/u', $title, 2);
        $competition = trim($parts[0]);
        $fixture = isset($parts[1]) ? trim($parts[1]) : '';
        $subtitle = trim($subtitle);
        if ($fixture === '' && $subtitle !== '' && self::hasFixture($subtitle)) {
            $fixture = $subtitle;
        }
        if ($competition === '') {
            $competition = 'Rugby';
        }
        // "14e journée : Nice / Oyonnax" -> "Nice / Oyonnax"
        $fixture = trim(preg_replace('/^\d+(e|ème|re|ère)\s+journ[ée]e\s*:\s*/iu', '', $fixture));
        return array($competition, $fixture);
    }

    /** XMLTV date "20261220210500 +0100" to a Unix timestamp. */
    public static function parseDate($value) {
        $value = trim($value);
        $date = DateTime::createFromFormat('YmdHis O', $value);
        if ($date === false) {
            $date = DateTime::createFromFormat('YmdHis', substr($value, 0, 14));
        }
        return $date === false ? null : $date->getTimestamp();
    }

    /**
     * Parses an XMLTV document.
     * @return array('channels' => array(id => name), 'matches' => array of matches)
     */
    public static function parse($xml) {
        $reader = new XMLReader();
        if (!@$reader->XML($xml, null, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE)) {
            throw new Exception('Guide TV illisible');
        }
        $channels = array();
        $matches = array();
        $ok = @$reader->read();
        while ($ok) {
            if ($reader->nodeType == XMLReader::ELEMENT && ($reader->name == 'channel' || $reader->name == 'programme')) {
                $node = @simplexml_load_string($reader->readOuterXml());
                if ($node !== false) {
                    if ($reader->name == 'channel') {
                        $id = (string) $node['id'];
                        $channels[$id] = trim((string) $node->{'display-name'}) ?: $id;
                    } else {
                        $match = self::programmeToMatch($node);
                        if ($match !== null) {
                            $matches[] = $match;
                        }
                    }
                }
                $ok = @$reader->next();
                continue;
            }
            $ok = @$reader->read();
        }
        $reader->close();
        foreach ($matches as &$match) {
            $match['channelName'] = isset($channels[$match['channel']]) ? $channels[$match['channel']] : $match['channel'];
        }
        unset($match);
        usort($matches, function ($a, $b) {
            return $a['start'] - $b['start'];
        });
        // The guide rarely flags replays: a fixture already aired in the previous week is a replay
        $firstAiring = array();
        foreach ($matches as &$match) {
            if ($match['fixture'] === '') {
                continue;
            }
            $key = self::lower($match['competition'] . '|' . $match['fixture']);
            if (isset($firstAiring[$key]) && $match['start'] - $firstAiring[$key] < 7 * 86400) {
                $match['rerun'] = true;
            } elseif (!$match['rerun']) {
                $firstAiring[$key] = $match['start'];
            }
        }
        unset($match);
        return array('channels' => $channels, 'matches' => $matches);
    }

    private static function programmeToMatch(SimpleXMLElement $node) {
        $title = trim((string) $node->title);
        $subtitle = trim((string) $node->{'sub-title'});
        $categories = array();
        foreach ($node->category as $category) {
            $categories[] = trim(strip_tags(html_entity_decode((string) $category, ENT_QUOTES, 'UTF-8')));
        }
        if (!self::isRugbyMatch($title, $subtitle, $categories)) {
            return null;
        }
        $start = self::parseDate((string) $node['start']);
        $stop = self::parseDate((string) $node['stop']);
        if ($start === null) {
            return null;
        }
        if ($stop === null || $stop <= $start) {
            $stop = $start + 2 * 3600;
        }
        $desc = trim((string) $node->desc);
        $lowerText = self::lower($title . ' ' . $subtitle);
        list($competition, $fixture) = self::splitTitle($title, $subtitle);
        return array(
            'channel' => (string) $node['channel'],
            'start' => $start,
            'stop' => $stop,
            'title' => $title,
            'subtitle' => $subtitle,
            'competition' => $competition,
            'fixture' => $fixture,
            'desc' => function_exists('mb_substr') ? mb_substr($desc, 0, 500, 'UTF-8') : substr($desc, 0, 500),
            'live' => isset($node->live) || strpos($lowerText, 'en direct') !== false,
            'rerun' => isset($node->{'previously-shown'}) || (bool) preg_match('/\b(rediffusion|rediff)\b/u', $lowerText),
        );
    }
}
