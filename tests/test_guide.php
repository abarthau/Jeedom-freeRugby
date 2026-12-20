<?php
/* Tests of the XMLTV parser, without Jeedom: php tests/test_guide.php [guide.xml] */

require_once __DIR__ . '/../core/class/freeRugbyGuide.class.php';
date_default_timezone_set('Europe/Paris');

$failures = 0;
function check($label, $actual, $expected) {
    global $failures;
    if ($actual === $expected) {
        echo "  ok   $label\n";
    } else {
        $failures++;
        echo "  FAIL $label\n       attendu : " . var_export($expected, true) . "\n       obtenu  : " . var_export($actual, true) . "\n";
    }
}

// Optional: run on a real guide and list what is found
if (isset($argv[1])) {
    $data = file_get_contents($argv[1]);
    if (substr($data, 0, 2) === "\x1f\x8b") {
        $data = gzdecode($data);
    }
    $guide = freeRugbyGuide::parse($data);
    echo count($guide['channels']) . " chaînes, " . count($guide['matches']) . " matchs\n";
    foreach ($guide['matches'] as $m) {
        echo date('d/m H:i', $m['start']) . "  " . str_pad($m['channelName'], 16) . $m['competition'] . ($m['fixture'] != '' ? ' : ' . $m['fixture'] : '') . ($m['rerun'] ? ' [rediff]' : '') . ($m['live'] ? ' [direct]' : '') . "\n";
    }
    exit(0);
}

echo "Fixture\n";
$guide = freeRugbyGuide::parse(file_get_contents(__DIR__ . '/fixtures/guide.xml'));
check('5 chaînes', count($guide['channels']), 5);
$titles = array_map(function ($m) { return $m['channel'] . ' ' . $m['title']; }, $guide['matches']);
check('matchs retenus (triés)', $titles, array(
    'CanalPlus.fr Rugby : Top 14 | Bordeaux-Bègles / Pau',
    'France4.fr Rugby : Coupe du monde féminine | France - Angleterre',
    'LEquipe21.fr Champions Cup',
    'France3.fr Toulouse / Toulon',
    'France4.fr Toulouse / Toulon',
    'France2.fr Tournoi des Six Nations',
));
$byChannel = array();
foreach ($guide['matches'] as $m) {
    if (!isset($byChannel[$m['channel']])) {
        $byChannel[$m['channel']] = $m;
    }
}
check('Six Nations : affiche depuis le sous-titre', $byChannel['France2.fr']['fixture'], 'France / Irlande');
check('Six Nations : compétition', $byChannel['France2.fr']['competition'], 'Tournoi des Six Nations');
check('Six Nations : en direct', $byChannel['France2.fr']['live'], true);
check('Six Nations : nom de chaîne', $byChannel['France2.fr']['channelName'], 'France 2');
check('Six Nations : début', $byChannel['France2.fr']['start'], mktime(21, 10, 0, 2, 6, 2027));
check('Top 14 : compétition', $byChannel['CanalPlus.fr']['competition'], 'Top 14');
check('Top 14 : affiche', $byChannel['CanalPlus.fr']['fixture'], 'Bordeaux-Bègles / Pau');
check('France 4 : rediffusion', $byChannel['France4.fr']['rerun'], true);
check('France 4 : pas une rediffusion en direct', $byChannel['France4.fr']['live'], false);
check('Format sous-titre : compétition', $byChannel['France3.fr']['competition'], 'Top 14');
check('Format sous-titre : affiche', $byChannel['France3.fr']['fixture'], 'Toulouse / Toulon');
$last = $guide['matches'][count($guide['matches']) - 2];
check('nouvelle diffusion de la même affiche = rediffusion', array($last['channel'], $last['rerun']), array('France4.fr', true));
check('première diffusion pas rediffusion', $byChannel['France3.fr']['rerun'], false);
check('Champions Cup : affiche', $byChannel['LEquipe21.fr']['fixture'], 'Toulouse - Leinster');

echo "Règles\n";
check('magazine exclu', freeRugbyGuide::isRugbyMatch('Rencontres à XV', '', array('Magazine sportif')), false);
check('résumé exclu', freeRugbyGuide::isRugbyMatch('Résumé du Tournoi des Six Nations', '', array('Sport')), false);
check('débrief exclu', freeRugbyGuide::isRugbyMatch('Débrief Top 14', '', array('Sport')), false);
check('football exclu', freeRugbyGuide::isRugbyMatch('Football : Ligue 1 | PSG / OM', '', array('Football')), false);
check('Coupe du monde de rugby (Sport)', freeRugbyGuide::isRugbyMatch('Coupe du monde de rugby', 'Nouvelle-Zélande / France', array('Sport')), true);
check('Test-match sans catégorie', freeRugbyGuide::isRugbyMatch('Test-match : France / Afrique du Sud', '', array()), true);
check('Rugby à XIII', freeRugbyGuide::isRugbyMatch('Rugby à XIII : Super League', 'Catalans Dragons / Wigan', array('Sport')), true);
check('affiche sans numéro de journée', freeRugbyGuide::splitTitle('Rugby : Pro D2 | 14e journée : Nice / Oyonnax', ''), array('Pro D2', 'Nice / Oyonnax'));
check('date XMLTV', freeRugbyGuide::parseDate('20261220210500 +0100'), 1797797100);

echo $failures == 0 ? "\nTous les tests passent.\n" : "\n$failures test(s) en échec.\n";
exit($failures == 0 ? 0 : 1);
