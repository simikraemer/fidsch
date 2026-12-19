<?php
// sci/Vokabel.php
// Erweiterbare Lernseite. Kartenquiz: Natural Earth v5.1.2, lokale gzip-komprimierte GeoJSON-Datei.

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
$sciconn->set_charset('utf8mb4');
date_default_timezone_set('Europe/Berlin');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['vokabel_csrf'])) {
    $_SESSION['vokabel_csrf'] = bin2hex(random_bytes(32));
}
$vokabelCsrf = $_SESSION['vokabel_csrf'];

const VOKABEL_QUIZZES = [
    'countries_v1' => 'Länder',
    'capitals_v1' => 'Hauptstädte',
    'chancellors_v1' => 'Bundeskanzler',
    'presidents_v1' => 'US-Präsidenten',
];
const VOKABEL_SCOPES = [
    'world'         => 'Welt',
    'europe'        => 'Europa',
    'africa'        => 'Afrika',
    'asia'          => 'Asien',
    'north_america' => 'Nordamerika',
    'south_america' => 'Südamerika',
    'oceania'       => 'Ozeanien',
];

// Unabhängig von der Kartendarstellung: verbindlicher Fragenkatalog für Auswertung.
// Jeweils Land, Region, Hauptstadt/gegebenenfalls Regierungssitz. Stand Dezember 2026.
// GNQ: Ciudad de la Paz seit Januar 2026; IDN: Jakarta bis zum offiziellen Wechsel.
$vokabelCountries = [
    'AFG' => ['Afghanistan', 'asia', 'Kabul'],
    'AGO' => ['Angola', 'africa', 'Luanda'],
    'ALB' => ['Albanien', 'europe', 'Tirana'],
    'AND' => ['Andorra', 'europe', 'Andorra la Vella'],
    'ARE' => ['Vereinigte Arabische Emirate', 'asia', 'Abu Dhabi'],
    'ARG' => ['Argentinien', 'south_america', 'Buenos Aires'],
    'ARM' => ['Armenien', 'asia', 'Jerewan'],
    'ATG' => ['Antigua und Barbuda', 'north_america', 'Saint John’s'],
    'AUS' => ['Australien', 'oceania', 'Canberra'],
    'AUT' => ['Österreich', 'europe', 'Wien'],
    'AZE' => ['Aserbaidschan', 'asia', 'Baku'],
    'BDI' => ['Burundi', 'africa', 'Gitega'],
    'BEL' => ['Belgien', 'europe', 'Brüssel'],
    'BEN' => ['Benin', 'africa', 'Porto-Novo'],
    'BFA' => ['Burkina Faso', 'africa', 'Ouagadougou'],
    'BGD' => ['Bangladesch', 'asia', 'Dhaka'],
    'BGR' => ['Bulgarien', 'europe', 'Sofia'],
    'BHR' => ['Bahrain', 'asia', 'Manama'],
    'BHS' => ['Bahamas', 'north_america', 'Nassau'],
    'BIH' => ['Bosnien und Herzegowina', 'europe', 'Sarajevo'],
    'BLR' => ['Belarus', 'europe', 'Minsk'],
    'BLZ' => ['Belize', 'north_america', 'Belmopan'],
    'BOL' => ['Bolivien', 'south_america', 'Sucre / La Paz (Regierungssitz)'],
    'BRA' => ['Brasilien', 'south_america', 'Brasília'],
    'BRB' => ['Barbados', 'north_america', 'Bridgetown'],
    'BRN' => ['Brunei', 'asia', 'Bandar Seri Begawan'],
    'BTN' => ['Bhutan', 'asia', 'Thimphu'],
    'BWA' => ['Botswana', 'africa', 'Gaborone'],
    'CAF' => ['Zentralafrikanische Republik', 'africa', 'Bangui'],
    'CAN' => ['Kanada', 'north_america', 'Ottawa'],
    'CHE' => ['Schweiz', 'europe', 'Bern'],
    'CHL' => ['Chile', 'south_america', 'Santiago de Chile'],
    'CHN' => ['China', 'asia', 'Peking'],
    'CIV' => ['Elfenbeinküste', 'africa', 'Yamoussoukro'],
    'CMR' => ['Kamerun', 'africa', 'Yaoundé'],
    'COD' => ['Demokratische Republik Kongo', 'africa', 'Kinshasa'],
    'COG' => ['Republik Kongo', 'africa', 'Brazzaville'],
    'COL' => ['Kolumbien', 'south_america', 'Bogotá'],
    'COM' => ['Komoren', 'africa', 'Moroni'],
    'CPV' => ['Kap Verde', 'africa', 'Praia'],
    'CRI' => ['Costa Rica', 'north_america', 'San José'],
    'CUB' => ['Kuba', 'north_america', 'Havanna'],
    'CYP' => ['Zypern', 'asia', 'Nikosia'],
    'CZE' => ['Tschechien', 'europe', 'Prag'],
    'DEU' => ['Deutschland', 'europe', 'Berlin'],
    'DJI' => ['Dschibuti', 'africa', 'Dschibuti'],
    'DMA' => ['Dominica', 'north_america', 'Roseau'],
    'DNK' => ['Dänemark', 'europe', 'Kopenhagen'],
    'DOM' => ['Dominikanische Republik', 'north_america', 'Santo Domingo'],
    'DZA' => ['Algerien', 'africa', 'Algier'],
    'ECU' => ['Ecuador', 'south_america', 'Quito'],
    'EGY' => ['Ägypten', 'africa', 'Kairo'],
    'ERI' => ['Eritrea', 'africa', 'Asmara'],
    'ESP' => ['Spanien', 'europe', 'Madrid'],
    'EST' => ['Estland', 'europe', 'Tallinn'],
    'ETH' => ['Äthiopien', 'africa', 'Addis Abeba'],
    'FIN' => ['Finnland', 'europe', 'Helsinki'],
    'FJI' => ['Fidschi', 'oceania', 'Suva'],
    'FRA' => ['Frankreich', 'europe', 'Paris'],
    'FSM' => ['Mikronesien', 'oceania', 'Palikir'],
    'GAB' => ['Gabun', 'africa', 'Libreville'],
    'GBR' => ['Vereinigtes Königreich', 'europe', 'London'],
    'GEO' => ['Georgien', 'asia', 'Tiflis'],
    'GHA' => ['Ghana', 'africa', 'Accra'],
    'GIN' => ['Guinea', 'africa', 'Conakry'],
    'GMB' => ['Gambia', 'africa', 'Banjul'],
    'GNB' => ['Guinea-Bissau', 'africa', 'Bissau'],
    'GNQ' => ['Äquatorialguinea', 'africa', 'Ciudad de la Paz'],
    'GRC' => ['Griechenland', 'europe', 'Athen'],
    'GRD' => ['Grenada', 'north_america', 'Saint George’s'],
    'GTM' => ['Guatemala', 'north_america', 'Guatemala-Stadt'],
    'GUY' => ['Guyana', 'south_america', 'Georgetown'],
    'HND' => ['Honduras', 'north_america', 'Tegucigalpa'],
    'HRV' => ['Kroatien', 'europe', 'Zagreb'],
    'HTI' => ['Haiti', 'north_america', 'Port-au-Prince'],
    'HUN' => ['Ungarn', 'europe', 'Budapest'],
    'IDN' => ['Indonesien', 'asia', 'Jakarta'],
    'IND' => ['Indien', 'asia', 'Neu-Delhi'],
    'IRL' => ['Irland', 'europe', 'Dublin'],
    'IRN' => ['Iran', 'asia', 'Teheran'],
    'IRQ' => ['Irak', 'asia', 'Bagdad'],
    'ISL' => ['Island', 'europe', 'Reykjavík'],
    'ISR' => ['Israel', 'asia', 'Jerusalem'],
    'ITA' => ['Italien', 'europe', 'Rom'],
    'JAM' => ['Jamaika', 'north_america', 'Kingston'],
    'JOR' => ['Jordanien', 'asia', 'Amman'],
    'JPN' => ['Japan', 'asia', 'Tokio'],
    'KAZ' => ['Kasachstan', 'asia', 'Astana'],
    'KEN' => ['Kenia', 'africa', 'Nairobi'],
    'KGZ' => ['Kirgisistan', 'asia', 'Bischkek'],
    'KHM' => ['Kambodscha', 'asia', 'Phnom Penh'],
    'KIR' => ['Kiribati', 'oceania', 'Süd-Tarawa'],
    'KNA' => ['St. Kitts und Nevis', 'north_america', 'Basseterre'],
    'KOR' => ['Südkorea', 'asia', 'Seoul'],
    'KOS' => ['Kosovo', 'europe', 'Pristina'],
    'KWT' => ['Kuwait', 'asia', 'Kuwait-Stadt'],
    'LAO' => ['Laos', 'asia', 'Vientiane'],
    'LBN' => ['Libanon', 'asia', 'Beirut'],
    'LBR' => ['Liberia', 'africa', 'Monrovia'],
    'LBY' => ['Libyen', 'africa', 'Tripolis'],
    'LCA' => ['St. Lucia', 'north_america', 'Castries'],
    'LIE' => ['Liechtenstein', 'europe', 'Vaduz'],
    'LKA' => ['Sri Lanka', 'asia', 'Sri Jayawardenepura Kotte / Colombo'],
    'LSO' => ['Lesotho', 'africa', 'Maseru'],
    'LTU' => ['Litauen', 'europe', 'Vilnius'],
    'LUX' => ['Luxemburg', 'europe', 'Luxemburg'],
    'LVA' => ['Lettland', 'europe', 'Riga'],
    'MAR' => ['Marokko', 'africa', 'Rabat'],
    'MCO' => ['Monaco', 'europe', 'Monaco'],
    'MDA' => ['Republik Moldau', 'europe', 'Chișinău'],
    'MDG' => ['Madagaskar', 'africa', 'Antananarivo'],
    'MDV' => ['Malediven', 'asia', 'Malé'],
    'MEX' => ['Mexiko', 'north_america', 'Mexiko-Stadt'],
    'MHL' => ['Marshallinseln', 'oceania', 'Majuro'],
    'MKD' => ['Nordmazedonien', 'europe', 'Skopje'],
    'MLI' => ['Mali', 'africa', 'Bamako'],
    'MLT' => ['Malta', 'europe', 'Valletta'],
    'MMR' => ['Myanmar', 'asia', 'Naypyidaw'],
    'MNE' => ['Montenegro', 'europe', 'Podgorica'],
    'MNG' => ['Mongolei', 'asia', 'Ulaanbaatar'],
    'MOZ' => ['Mosambik', 'africa', 'Maputo'],
    'MRT' => ['Mauretanien', 'africa', 'Nouakchott'],
    'MUS' => ['Mauritius', 'africa', 'Port Louis'],
    'MWI' => ['Malawi', 'africa', 'Lilongwe'],
    'MYS' => ['Malaysia', 'asia', 'Kuala Lumpur'],
    'NAM' => ['Namibia', 'africa', 'Windhoek'],
    'NER' => ['Niger', 'africa', 'Niamey'],
    'NGA' => ['Nigeria', 'africa', 'Abuja'],
    'NIC' => ['Nicaragua', 'north_america', 'Managua'],
    'NLD' => ['Niederlande', 'europe', 'Amsterdam'],
    'NOR' => ['Norwegen', 'europe', 'Oslo'],
    'NPL' => ['Nepal', 'asia', 'Kathmandu'],
    'NRU' => ['Nauru', 'oceania', 'Yaren (Regierungssitz)'],
    'NZL' => ['Neuseeland', 'oceania', 'Wellington'],
    'OMN' => ['Oman', 'asia', 'Maskat'],
    'PAK' => ['Pakistan', 'asia', 'Islamabad'],
    'PAN' => ['Panama', 'north_america', 'Panama-Stadt'],
    'PER' => ['Peru', 'south_america', 'Lima'],
    'PHL' => ['Philippinen', 'asia', 'Manila'],
    'PLW' => ['Palau', 'oceania', 'Ngerulmud'],
    'PNG' => ['Papua-Neuguinea', 'oceania', 'Port Moresby'],
    'POL' => ['Polen', 'europe', 'Warschau'],
    'PRK' => ['Nordkorea', 'asia', 'Pjöngjang'],
    'PRT' => ['Portugal', 'europe', 'Lissabon'],
    'PRY' => ['Paraguay', 'south_america', 'Asunción'],
    'PSE' => ['Palästina', 'asia', 'Ost-Jerusalem (beansprucht) / Ramallah (Verwaltung)'],
    'QAT' => ['Katar', 'asia', 'Doha'],
    'ROU' => ['Rumänien', 'europe', 'Bukarest'],
    'RUS' => ['Russland', 'europe', 'Moskau'],
    'RWA' => ['Ruanda', 'africa', 'Kigali'],
    'SAU' => ['Saudi-Arabien', 'asia', 'Riad'],
    'SDN' => ['Sudan', 'africa', 'Khartum'],
    'SEN' => ['Senegal', 'africa', 'Dakar'],
    'SGP' => ['Singapur', 'asia', 'Singapur'],
    'SLB' => ['Salomonen', 'oceania', 'Honiara'],
    'SLE' => ['Sierra Leone', 'africa', 'Freetown'],
    'SLV' => ['El Salvador', 'north_america', 'San Salvador'],
    'SMR' => ['San Marino', 'europe', 'San Marino'],
    'SOM' => ['Somalia', 'africa', 'Mogadischu'],
    'SRB' => ['Serbien', 'europe', 'Belgrad'],
    'SSD' => ['Südsudan', 'africa', 'Juba'],
    'STP' => ['São Tomé und Príncipe', 'africa', 'São Tomé'],
    'SUR' => ['Suriname', 'south_america', 'Paramaribo'],
    'SVK' => ['Slowakei', 'europe', 'Bratislava'],
    'SVN' => ['Slowenien', 'europe', 'Ljubljana'],
    'SWE' => ['Schweden', 'europe', 'Stockholm'],
    'SWZ' => ['Eswatini', 'africa', 'Mbabane / Lobamba'],
    'SYC' => ['Seychellen', 'africa', 'Victoria'],
    'SYR' => ['Syrien', 'asia', 'Damaskus'],
    'TCD' => ['Tschad', 'africa', 'N’Djamena'],
    'TGO' => ['Togo', 'africa', 'Lomé'],
    'THA' => ['Thailand', 'asia', 'Bangkok'],
    'TJK' => ['Tadschikistan', 'asia', 'Duschanbe'],
    'TKM' => ['Turkmenistan', 'asia', 'Aschgabat'],
    'TLS' => ['Osttimor (Timor-Leste)', 'asia', 'Dili'],
    'TON' => ['Tonga', 'oceania', 'Nukuʻalofa'],
    'TTO' => ['Trinidad und Tobago', 'north_america', 'Port of Spain'],
    'TUN' => ['Tunesien', 'africa', 'Tunis'],
    'TUR' => ['Türkei', 'asia', 'Ankara'],
    'TUV' => ['Tuvalu', 'oceania', 'Funafuti'],
    'TWN' => ['Taiwan', 'asia', 'Taipeh'],
    'TZA' => ['Tansania', 'africa', 'Dodoma'],
    'UGA' => ['Uganda', 'africa', 'Kampala'],
    'UKR' => ['Ukraine', 'europe', 'Kyjiw'],
    'URY' => ['Uruguay', 'south_america', 'Montevideo'],
    'USA' => ['USA', 'north_america', 'Washington, D.C.'],
    'UZB' => ['Usbekistan', 'asia', 'Taschkent'],
    'VAT' => ['Vatikanstadt', 'europe', 'Vatikanstadt'],
    'VCT' => ['St. Vincent und die Grenadinen', 'north_america', 'Kingstown'],
    'VEN' => ['Venezuela', 'south_america', 'Caracas'],
    'VNM' => ['Vietnam', 'asia', 'Hanoi'],
    'VUT' => ['Vanuatu', 'oceania', 'Port Vila'],
    'WSM' => ['Samoa', 'oceania', 'Apia'],
    'YEM' => ['Jemen', 'asia', 'Sanaa'],
    'ZAF' => ['Südafrika', 'africa', 'Pretoria / Kapstadt / Bloemfontein'],
    'ZMB' => ['Sambia', 'africa', 'Lusaka'],
    'ZWE' => ['Simbabwe', 'africa', 'Harare'],
];

const VOKABEL_PARTIES = [
    'cdu' => 'CDU',
    'spd' => 'SPD',
    'rep' => 'Republikaner',
    'dem' => 'Demokraten',
    'whig' => 'Whig',
    'dr' => 'Democratic-Republican',
    'national_rep' => 'National Republican',
    'national_union' => 'National Union',
    'fed' => 'Federalist',
    'ind' => 'Parteilos',
];

// Amtszeiten je zusammenhängender Amtsperiode, rückwärts.
// Parteizugehörigkeit während der Amtszeit; bei Parteiwechsel oder Wahlbündnis mehrere akzeptierte Antworten.
// USA: Zuordnung nach Minnesota Blue Book und Miller Center; National Union, Whig/parteilos usw. berücksichtigt.
// USA: offizielles Antrittsjahr + optional abweichendes Wahljahr; keine Übergangsvertretungen.
// Amtszeiten: bundesregierung.de; history.house.gov/Institution/Presidents-Coinciding/Presidents-Coinciding/
// Stand Dezember 2026.
$vokabelTerms = [
    'chancellors_v1' => [
        ['Friedrich Merz', 2025, 2025, ['Merz'], ['cdu']],
        ['Olaf Scholz', 2021, 2021, ['Scholz'], ['spd']],
        ['Angela Merkel', 2005, 2005, ['Merkel'], ['cdu']],
        ['Gerhard Schröder', 1998, 1998, ['Schröder'], ['spd']],
        ['Helmut Kohl', 1982, 1982, ['Kohl'], ['cdu']],
        ['Helmut Schmidt', 1974, 1974, ['Schmidt'], ['spd']],
        ['Willy Brandt', 1969, 1969, ['Brandt'], ['spd']],
        ['Kurt Georg Kiesinger', 1966, 1966, ['Kiesinger', 'Kurt Kiesinger'], ['cdu']],
        ['Ludwig Erhard', 1963, 1963, ['Erhard'], ['cdu']],
        ['Konrad Adenauer', 1949, 1949, ['Adenauer'], ['cdu']],
    ],
    'presidents_v1' => [
        ['Donald Trump', 2025, 2024, ['Trump', 'Donald J Trump'], ['rep']],
        ['Joe Biden', 2021, 2020, ['Biden', 'Joseph Biden', 'Joseph R Biden', 'Joseph Robinette Biden'], ['dem']],
        ['Donald Trump', 2017, 2016, ['Trump', 'Donald J Trump'], ['rep']],
        ['Barack Obama', 2009, 2008, ['Obama', 'Barack Hussein Obama'], ['dem']],
        ['George W. Bush', 2001, 2000, ['Bush', 'George Bush', 'G W Bush', 'George Walker Bush', 'Bush Junior', 'Bush Jr'], ['rep']],
        ['Bill Clinton', 1993, 1992, ['Clinton', 'William Clinton', 'William Jefferson Clinton'], ['dem']],
        ['George H. W. Bush', 1989, 1988, ['Bush', 'George Bush', 'G H W Bush', 'George Herbert Walker Bush', 'Bush Senior', 'Bush Sr'], ['rep']],
        ['Ronald Reagan', 1981, 1980, ['Reagan', 'Ronald Wilson Reagan'], ['rep']],
        ['Jimmy Carter', 1977, 1976, ['Carter', 'James Carter'], ['dem']],
        ['Gerald Ford', 1974, 1974, ['Ford', 'Gerald R Ford'], ['rep']],
        ['Richard Nixon', 1969, 1968, ['Nixon', 'Richard M Nixon'], ['rep']],
        ['Lyndon B. Johnson', 1963, 1963, ['Johnson', 'Lyndon Johnson', 'LBJ', 'Lyndon Baines Johnson'], ['dem']],
        ['John F. Kennedy', 1961, 1960, ['Kennedy', 'John Kennedy', 'JFK', 'John Fitzgerald Kennedy'], ['dem']],
        ['Dwight D. Eisenhower', 1953, 1952, ['Eisenhower', 'Dwight Eisenhower', 'Dwight David Eisenhower'], ['rep']],
        ['Harry S. Truman', 1945, 1945, ['Truman', 'Harry Truman'], ['dem']],
        ['Franklin D. Roosevelt', 1933, 1932, ['Roosevelt', 'Franklin Roosevelt', 'FDR', 'Franklin Delano Roosevelt'], ['dem']],
        ['Herbert Hoover', 1929, 1928, ['Hoover', 'Herbert C Hoover'], ['rep']],
        ['Calvin Coolidge', 1923, 1923, ['Coolidge'], ['rep']],
        ['Warren G. Harding', 1921, 1920, ['Harding', 'Warren Harding'], ['rep']],
        ['Woodrow Wilson', 1913, 1912, ['Wilson'], ['dem']],
        ['William Howard Taft', 1909, 1908, ['Taft', 'William Taft'], ['rep']],
        ['Theodore Roosevelt', 1901, 1901, ['Roosevelt', 'Teddy Roosevelt', 'T Roosevelt'], ['rep']],
        ['William McKinley', 1897, 1896, ['McKinley'], ['rep']],
        ['Grover Cleveland', 1893, 1892, ['Cleveland'], ['dem']],
        ['Benjamin Harrison', 1889, 1888, ['Harrison'], ['rep']],
        ['Grover Cleveland', 1885, 1884, ['Cleveland'], ['dem']],
        ['Chester A. Arthur', 1881, 1881, ['Arthur', 'Chester Arthur'], ['rep']],
        ['James A. Garfield', 1881, 1880, ['Garfield', 'James Garfield'], ['rep']],
        ['Rutherford B. Hayes', 1877, 1876, ['Hayes', 'Rutherford Hayes'], ['rep']],
        ['Ulysses S. Grant', 1869, 1868, ['Grant', 'Ulysses Grant'], ['rep']],
        ['Andrew Johnson', 1865, 1865, ['Johnson'], ['national_union', 'dem']],
        ['Abraham Lincoln', 1861, 1860, ['Lincoln', 'Abe Lincoln'], ['rep', 'national_union']],
        ['James Buchanan', 1857, 1856, ['Buchanan'], ['dem']],
        ['Franklin Pierce', 1853, 1852, ['Pierce'], ['dem']],
        ['Millard Fillmore', 1850, 1850, ['Fillmore'], ['whig']],
        ['Zachary Taylor', 1849, 1848, ['Taylor'], ['whig']],
        ['James K. Polk', 1845, 1844, ['Polk', 'James Polk'], ['dem']],
        ['John Tyler', 1841, 1841, ['Tyler'], ['whig', 'ind']],
        ['William Henry Harrison', 1841, 1840, ['Harrison', 'William Harrison'], ['whig']],
        ['Martin Van Buren', 1837, 1836, ['Van Buren', 'Buren'], ['dem']],
        ['Andrew Jackson', 1829, 1828, ['Jackson'], ['dem']],
        ['John Quincy Adams', 1825, 1824, ['Adams', 'John Q Adams', 'J Quincy Adams'], ['dr', 'national_rep']],
        ['James Monroe', 1817, 1816, ['Monroe'], ['dr']],
        ['James Madison', 1809, 1808, ['Madison'], ['dr']],
        ['Thomas Jefferson', 1801, 1800, ['Jefferson'], ['dr']],
        ['John Adams', 1797, 1796, ['Adams'], ['fed']],
        ['George Washington', 1789, 1788, ['Washington'], ['ind']],
    ],
];

function vokabelJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

// Bei Namen nur Schreibweise, keine genaue Zeichensetzung, Titel oder Initialen erzwingen.
function vokabelNormalizeName(string $value): string
{
    $value = strtr($value, ['Ä'=>'ae', 'Ö'=>'oe', 'Ü'=>'ue', 'ä'=>'ae', 'ö'=>'oe', 'ü'=>'ue', 'ß'=>'ss', 'ẞ'=>'ss']);
    return preg_replace('/[^a-z0-9]/', '', strtolower($value));
}

function vokabelNameMatches(string $input, array $term): bool
{
    $input = vokabelNormalizeName($input);
    if ($input === '') return false;
    foreach (array_merge([$term[0]], $term[3]) as $alias) {
        $expected = vokabelNormalizeName($alias);
        if ($input === $expected) return true;
        $length = strlen($expected);
        if ($length < 4 || strlen($input) < 3) continue;
        $tolerance = $length >= 8 ? 2 : 1;
        if (levenshtein($input, $expected) <= $tolerance) return true;
        // Auch benachbarte vertauschte Buchstaben akzeptieren.
        if (strlen($input) === $length) {
            for ($i = 0; $i < $length - 1; $i++) {
                if (substr_replace($input, $input[$i+1] . $input[$i], $i, 2) === $expected) return true;
            }
        }
    }
    return false;
}

function vokabelHistory(mysqli $db, string $quiz): array
{
    $stmt = $db->prepare("
        SELECT scope_key, finished_at, duration_seconds, question_count,
               answered_count, first_try_count, wrong_clicks, skipped_count, completed, answers_json
        FROM vokabel_results
        WHERE quiz_key = ?
        ORDER BY finished_at DESC, id DESC
        LIMIT 25
    ");
    $stmt->bind_param('s', $quiz);
    if (!$stmt->execute()) {
        throw new RuntimeException('History query failed.');
    }
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    foreach ($rows as &$row) {
        $row['year_correct'] = 0;
        $row['party_correct'] = 0;
        $row['party_questions'] = 0;
        if ($quiz === 'chancellors_v1' || $quiz === 'presidents_v1') {
            foreach (json_decode($row['answers_json'], true, 16, JSON_THROW_ON_ERROR) as $answer) {
                if (!empty($answer['year_correct'])) $row['year_correct']++;
                // Historische Runden mit nur zwei abgefragten Punkten unverändert auswerten.
                if (array_key_exists('party_correct', $answer)) {
                    $row['party_questions']++;
                    if ($answer['party_correct']) $row['party_correct']++;
                }
            }
        }
        unset($row['answers_json']);
    }
    unset($row);
    return $rows;
}

// Authentifizierter lokaler Kartenabruf, auch bei Pretty-URL-Rewrites.
if (($_GET['vokabel_map'] ?? '') === '1' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $file = __DIR__ . '/VokabelMap.json.gz';
    if (!is_readable($file)) {
        vokabelJson(['ok' => false, 'error' => 'VokabelMap.json.gz fehlt im sci-Verzeichnis.'], 404);
    }
    $etag = 'W/"' . filemtime($file) . '-' . filesize($file) . '"';
    header('ETag: ' . $etag);
    header('Cache-Control: private, max-age=86400');
    header('Vary: Accept-Encoding');
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    session_write_close();
    $gzipAccepted = false;
    foreach (explode(',', $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '') as $encoding) {
        $parts = array_map('trim', explode(';', strtolower($encoding)));
        if ($parts[0] === 'gzip' && (!isset($parts[1]) || (float)str_replace('q=', '', $parts[1]) > 0)) {
            $gzipAccepted = true;
        }
    }
    if ($gzipAccepted) {
        header('Content-Encoding: gzip');
        readfile($file);
    } else {
        readgzfile($file);
    }
    exit;
}

// Ein Ergebnis pro Runde. Alle Kennzahlen aus den Einzelantworten ableiten.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $raw = file_get_contents('php://input', false, null, 0, 100001);
        if ($raw === false || strlen($raw) > 100000) {
            vokabelJson(['ok' => false, 'error' => 'Ungültige Anfrage.'], 400);
        }
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_string($data['csrf'] ?? null)
            || !hash_equals($vokabelCsrf, $data['csrf'])) {
            vokabelJson(['ok' => false, 'error' => 'Sitzung abgelaufen. Bitte Seite neu laden.'], 403);
        }
        if (($data['action'] ?? '') !== 'save') {
            vokabelJson(['ok' => false, 'error' => 'Unbekannte Aktion.'], 400);
        }

        $quiz = $data['quiz'] ?? 'countries_v1';
        if (!is_string($quiz) || !isset(VOKABEL_QUIZZES[$quiz])) {
            vokabelJson(['ok' => false, 'error' => 'Unbekannter Quizmodus.'], 400);
        }
        $timeline = isset($vokabelTerms[$quiz]);
        $run = $data['run_id'] ?? null;
        $scope = $data['scope'] ?? null;
        $duration = $data['duration_seconds'] ?? null;
        $answers = $data['answers'] ?? null;

        if (!is_string($run) || !preg_match('/^[a-f0-9]{32}$/D', $run)
            || !is_string($scope) || ($timeline ? $scope !== 'all' : !isset(VOKABEL_SCOPES[$scope]))
            || !is_int($duration) || $duration < 0 || $duration > 604800
            || !is_array($answers) || !array_is_list($answers) || !$answers) {
            vokabelJson(['ok' => false, 'error' => 'Ungültiges Rundenergebnis.'], 400);
        }

        $eligible = array_filter(
            $vokabelCountries,
            static fn(array $country): bool => $scope === 'world' || $country[1] === $scope
        );
        $questionCount = $timeline ? count($vokabelTerms[$quiz]) : count($eligible);
        $answeredCount = count($answers);
        if ($answeredCount > $questionCount) {
            vokabelJson(['ok' => false, 'error' => 'Zu viele Antworten.'], 400);
        }

        $seen = [];
        $firstTry = 0;
        $wrongClicks = 0;
        $skippedCount = 0;
        $normalized = [];
        foreach ($answers as $index => $answer) {
            if (!is_array($answer)) {
                vokabelJson(['ok' => false, 'error' => 'Ungültige Einzelantwort.'], 400);
            }
            if ($timeline) {
                $term = $vokabelTerms[$quiz][$index];
                $name = $answer['name'] ?? null;
                $year = $answer['year'] ?? null;
                // Auch Ergebnisse eines vor der Erweiterung bereits geöffneten Tabs akzeptieren.
                $hasParty = array_key_exists('party', $answer);
                $party = $hasParty ? $answer['party'] : '';
                $skipped = $answer['skipped'] ?? null;
                if (($answer['index'] ?? null) !== $index
                    || !is_string($name) || strlen($name) > 400
                    || !is_int($year) || $year < 0 || $year > 9999
                    || !is_string($party) || ($party !== '' && !isset(VOKABEL_PARTIES[$party]))
                    || !is_bool($skipped)) {
                    vokabelJson(['ok' => false, 'error' => 'Ungültige Einzelantwort.'], 400);
                }
                $nameCorrect = !$skipped && vokabelNameMatches($name, $term);
                $yearCorrect = !$skipped && ($year === $term[1] || $year === $term[2]);
                $partyCorrect = $hasParty && !$skipped && in_array($party, $term[4], true);
                $firstTry += (int)$nameCorrect;
                $wrongClicks += (int)!$nameCorrect + (int)!$yearCorrect + ($hasParty ? (int)!$partyCorrect : 0);
                $skippedCount += (int)$skipped;
                $entry = [
                    'index' => $index, 'name' => $name, 'year' => $year,
                    'name_correct' => $nameCorrect, 'year_correct' => $yearCorrect, 'skipped' => $skipped
                ];
                if ($hasParty) {
                    $entry['party'] = $party;
                    $entry['party_correct'] = $partyCorrect;
                }
                $normalized[] = $entry;
                continue;
            }
            $code = $answer['code'] ?? null;
            $wrong = $answer['wrong'] ?? null;
            $skipped = $answer['skipped'] ?? null;
            if (!is_string($code) || !isset($eligible[$code]) || isset($seen[$code])
                || !is_int($wrong) || $wrong < 0 || $wrong > 10000
                || !is_bool($skipped)) {
                vokabelJson(['ok' => false, 'error' => 'Ungültige Einzelantwort.'], 400);
            }
            $seen[$code] = true;
            $wrongClicks += $wrong;
            $skippedCount += $skipped ? 1 : 0;
            $firstTry += (!$skipped && $wrong === 0) ? 1 : 0;
            $normalized[] = ['code' => $code, 'wrong' => $wrong, 'skipped' => $skipped];
        }

        $completed = (int)($answeredCount === $questionCount);
        $finishedAt = date('Y-m-d H:i:s');
        $answersJson = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        // Idempotenz für Wiederholungen nach Netzwerkfehlern.
        $stmt = $sciconn->prepare("
            INSERT INTO vokabel_results
                (run_id, quiz_key, scope_key, finished_at, duration_seconds,
                 question_count, answered_count, first_try_count, wrong_clicks,
                 skipped_count, completed, answers_json)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE id = id
        ");
        $stmt->bind_param(
            'ssssiiiiiiis',
            $run, $quiz, $scope, $finishedAt, $duration,
            $questionCount, $answeredCount, $firstTry, $wrongClicks,
            $skippedCount, $completed, $answersJson
        );
        if (!$stmt->execute()) {
            throw new RuntimeException('Insert failed.');
        }
        $stmt->close();

        vokabelJson(['ok' => true, 'history' => vokabelHistory($sciconn, $quiz)]);
    } catch (JsonException $e) {
        vokabelJson(['ok' => false, 'error' => 'Ungültige JSON-Daten.'], 400);
    } catch (Throwable $e) {
        error_log('Vokabel save: ' . $e->getMessage());
        vokabelJson(['ok' => false, 'error' => 'Speichern fehlgeschlagen. Datenbank bzw. SQL-Migration prüfen.'], 500);
    }
}

$vokabelInitialHistory = [];
$vokabelHistoryError = false;
try {
    foreach (VOKABEL_QUIZZES as $quiz => $label) {
        $vokabelInitialHistory[$quiz] = vokabelHistory($sciconn, $quiz);
    }
} catch (Throwable $e) {
    error_log('Vokabel history: ' . $e->getMessage());
    $vokabelHistoryError = true;
}

$page_title = 'Vokabel';
require_once __DIR__ . '/../head.php';
require_once __DIR__ . '/../navbar.php';

function vokabelEmbed($value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
}
?>


<style>
/* Nur die zusätzlichen Eingabefelder und die Chronik dieses Lernmoduls. */
#vokabelApp .vq-setup { flex-wrap: wrap; }
#vokabelApp[data-timeline="true"] .vq-play { flex: 0 1 auto; }
#vokabelApp #vqTimeline { min-height: 0; display: flex; flex-direction: column; padding: 12px 16px; gap: 12px; }
#vokabelApp #vqTermForm { display: grid; grid-template-columns: minmax(0, 1fr) minmax(100px, 130px) minmax(170px, 230px) auto; align-items: end; gap: 8px; max-width: 950px; margin: 0; }
#vokabelApp #vqTermForm label { display: grid; gap: 4px; min-width: 0; }
#vokabelApp #vqTermForm input, #vokabelApp #vqTermForm select { width: 100%; margin: 0; min-height: 38px; }
#vokabelApp #vqTermTable { overflow: auto; min-height: 0; }
#vokabelApp #vqTermTable table { min-width: 440px; }
#vokabelApp .vq-correct { color: #287039; }
#vokabelApp .vq-incorrect { color: #a42626; }
#vokabelApp[data-timeline="true"] .vq-actions { margin-left: auto; }
@media (max-width: 700px) {
    #vokabelApp .vq-setup #vqMode { flex: 1 1 100%; }
    #vokabelApp[data-timeline="true"] .vq-setup #vqMode { flex: 1 1 0; }
    #vokabelApp #vqTimeline { padding: 9px; }
    #vokabelApp #vqTermForm { grid-template-columns: minmax(0,1fr) minmax(84px, .42fr); }
    #vokabelApp #vqTermForm label:last-of-type { grid-column: 1; }
    #vokabelApp #vqTermForm button { grid-column: 2; width: 100%; min-height: 38px; }
    #vokabelApp[data-timeline="true"] .vq-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:6px 12px; }
    #vokabelApp #vqTermTable { max-height: 45vh; }
    #vokabelApp #vqTermTable table { min-width: 0; white-space: normal; font-size: .75rem; table-layout: fixed; }
    #vokabelApp #vqTermTable th, #vokabelApp #vqTermTable td { padding: 6px 3px; overflow-wrap: anywhere; }
    #vokabelApp #vqTermTable th { white-space: nowrap; overflow-wrap: normal; }
    #vokabelApp #vqTermTable th:nth-child(1) { width: 19%; }
    #vokabelApp #vqTermTable th:nth-child(2) { width: 23%; }
    #vokabelApp #vqTermTable th:nth-child(3) { width: 13%; }
    #vokabelApp #vqTermTable th:nth-child(4) { width: 17%; }
    #vokabelApp #vqTermTable th:nth-child(5) { width: 28%; }
}
/* Kartenfeedback – nur diese Seite. */
#vokabelApp .vq-questionline { display:flex; align-items:center; gap:9px; min-width:0; }
#vokabelApp .vq-questionline #vqCountry { min-width:0; }
#vokabelApp #vqQuestionSymbol { display:inline-flex; flex:0 0 auto; align-items:center; text-decoration:none; line-height:1; }
#vokabelApp #vqQuestionSymbol img { display:block; max-width:54px; max-height:34px; width:auto; height:auto; object-fit:contain; border-radius:2px; }
#vokabelApp #vqQuestionSymbolText { font-size:1.55rem; }
/* Stabile Geometrie im Kartenquiz: weder Symbolwechsel noch Status verändern den Canvas. */
#vokabelApp:not([data-timeline="true"]) .vq-questionline {
    --vq-symbol-width:54px; --vq-symbol-height:34px;
    height:var(--vq-question-height, 34px);
}
#vokabelApp:not([data-timeline="true"]) .vq-questionline #vqCountry { flex:0 1 auto; min-width:0; }
#vokabelApp:not([data-timeline="true"]) #vqQuestionSymbol {
    flex:0 0 var(--vq-symbol-width); width:var(--vq-symbol-width); height:var(--vq-symbol-height);
    justify-content:center;
}
#vokabelApp:not([data-timeline="true"]) #vqQuestionSymbol[hidden] {
    display:inline-flex !important; visibility:hidden; pointer-events:none;
}
#vokabelApp:not([data-timeline="true"]) .vq-prompt-meta {
    height:16px; line-height:16px; align-items:center; white-space:nowrap; overflow:hidden;
}
#vokabelApp:not([data-timeline="true"]) .vq-prompt-meta #vqFeedback,
#vokabelApp:not([data-timeline="true"]) .vq-prompt-meta #vqPromptLabel { line-height:16px; }
#vokabelApp:not([data-timeline="true"]) .vq-stats { flex:0 0 auto; flex-wrap:nowrap; gap:16px; }
#vokabelApp:not([data-timeline="true"]) .vq-stats .vq-stat { width:68px; min-width:0; }
#vokabelApp:not([data-timeline="true"]) .vq-stats .vq-stat:first-child { width:98px; }
#vokabelApp:not([data-timeline="true"]) .vq-stats .vq-stat:last-child { width:82px; }
@media (max-width:700px) {
    #vokabelApp:not([data-timeline="true"]) .vq-questionline { --vq-symbol-width:42px; --vq-symbol-height:26px; }
    #vokabelApp:not([data-timeline="true"]) .vq-stats {
        display:grid; grid-template-columns:1.2fr 1fr 1fr 1fr; gap:6px;
    }
    #vokabelApp:not([data-timeline="true"]) .vq-stats .vq-stat,
    #vokabelApp:not([data-timeline="true"]) .vq-stats .vq-stat:first-child,
    #vokabelApp:not([data-timeline="true"]) .vq-stats .vq-stat:last-child { width:auto; min-width:0; }
    #vokabelApp:not([data-timeline="true"]) .vq-stats .vq-stat strong { font-size:clamp(.85rem,3.8vw,1.03rem); }
}

#vokabelApp #vqSound { width:36px; min-width:36px; height:36px; padding:7px; display:inline-grid; place-items:center; }
#vokabelApp #vqSound svg { display:block; width:19px; height:19px; }
#vokabelApp #vqSound[data-level="1"] .vq-wave-outer,
#vokabelApp #vqSound[data-level="2"] .vq-wave,
#vokabelApp #vqSound:not([data-level="2"]) .vq-mute { display:none; }
#vokabelApp #vqCursorQuestion { position:absolute; z-index:4; pointer-events:none; display:flex; gap:6px; align-items:center;
    max-width:min(300px, calc(100% - 20px)); padding:5px 8px; border:1px solid #d5ccc4; border-radius:6px;
    background:#fffef9f5; color:#252422; box-shadow:0 2px 6px #0002; font-size:.8rem; font-weight:650; line-height:1.2; }
#vokabelApp #vqCursorQuestion img { max-width:30px; max-height:22px; width:auto; height:auto; object-fit:contain; flex:none; }
#vokabelApp #vqCursorSymbolText { font-size:1.15rem; flex:none; }
#vokabelApp .vq-map-pulse { position:absolute; z-index:3; pointer-events:none; transform:translate(-50%,-50%); width:22px; height:22px; border:2px solid currentColor; border-radius:50%;
    color:#2c9b57; box-shadow:0 0 0 5px #46b77635; animation:vq-map-ring .65s ease-out forwards; }
#vokabelApp .vq-map-pulse[data-tone="bad"] { color:#d33937; box-shadow:0 0 0 5px #dc514735; }
#vokabelApp .vq-map-pulse[data-tone="info"] { color:#51809b; box-shadow:0 0 0 5px #51809b28; }
#vokabelApp .vq-map-note { position:absolute; z-index:5; pointer-events:none; color:#2a2a27; background:#fff; font-size:.8rem; font-weight:650;
    line-height:1.2; padding:5px 8px; max-width:min(300px, calc(100% - 16px)); border:1px solid #d5ccc4; border-radius:6px; box-shadow:0 2px 8px #0002; }
#vokabelApp .vq-map-note[data-tone="good"] { color:#237143; border-color:#70a87e; }
#vokabelApp .vq-map-note[data-tone="bad"] { color:#a42626; border-color:#d78078; }
@keyframes vq-map-ring { from { transform:translate(-50%,-50%) scale(.6); opacity:1; } to { transform:translate(-50%,-50%) scale(3.2); opacity:0; } }
@media (prefers-reduced-motion:reduce) { #vokabelApp .vq-map-pulse { animation:none; } }
@media (max-width:700px) {
    #vokabelApp #vqQuestionSymbol img { max-width:42px; max-height:26px; }
    #vokabelApp #vqSound { width:34px; min-width:34px; height:34px; }
    #vokabelApp .vq-mapbar #vqSound { margin-left:auto; }
}
</style>

<main id="vokabelApp">
    <header class="vq-header">
        <h1>Vokabel</h1>
        <div class="vq-header-actions">
            <button type="button" class="vq-quiet" id="vqHistoryOpen" aria-haspopup="dialog" aria-controls="vqHistoryDialog">
                <span id="vqAverageLabel">Ø richtig</span>
                <strong id="vqAverage">–</strong>
                <span class="vq-history-link">Verlauf ›</span>
            </button>
            <div class="vq-setup">
                <select id="vqMode" aria-label="Lernmodus">
                    <?php foreach (VOKABEL_QUIZZES as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="vqScope" aria-label="Quizumfang">
                    <?php foreach (VOKABEL_SCOPES as $key => $label): ?>
                        <?php $size = count(array_filter($vokabelCountries, static fn($c) => $key === 'world' || $c[1] === $key)); ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?> (<?= $size ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="vqStart" disabled>Runde starten</button>
            </div>
        </div>
    </header>

    <section class="vq-card vq-play" aria-label="Länderquiz">
        <div class="vq-promptline">
            <div class="vq-prompt">
                <div class="vq-prompt-meta">
                    <span class="vq-label" id="vqPromptLabel">Gesuchtes Land · Frage 1</span>
                    <span id="vqFeedback" role="status" hidden></span>
                </div>
                <div class="vq-questionline">
                    <div id="vqCountry" aria-live="polite">–</div>
                    <a id="vqQuestionSymbol" target="_blank" rel="noopener noreferrer" hidden>
                        <img id="vqQuestionSymbolImg" alt="" referrerpolicy="no-referrer" hidden>
                        <span id="vqQuestionSymbolText" hidden></span>
                    </a>
                </div>
            </div>
            <div class="vq-stats">
                <div class="vq-stat"><span class="vq-label">Fortschritt</span><strong id="vqCount">0 / 197</strong></div>
                <div class="vq-stat"><span class="vq-label" id="vqFirstLabel">Richtig</span><strong id="vqFirst">0</strong></div>
                <div class="vq-stat"><span class="vq-label" id="vqWrongLabel">Fehler</span><strong id="vqWrong">0</strong></div>
                <div class="vq-stat" id="vqPartyStat" hidden><span class="vq-label">Partei</span><strong id="vqParty">0</strong></div>
                <div class="vq-stat" id="vqPointStat" hidden><span class="vq-label">Punkte</span><strong id="vqPoints">0</strong></div>
                <div class="vq-stat"><span class="vq-label">Zeit</span><strong id="vqTime">0:00</strong></div>
            </div>
        </div>
        <div class="vq-progress"><div id="vqProgress"></div></div>
        <div class="vq-mapbar" id="vqViews" aria-label="Kartenausschnitt">
            <span class="vq-label">Karte:</span>
            <?php foreach (VOKABEL_SCOPES as $key => $label): ?>
                <button type="button" data-view="<?= htmlspecialchars($key) ?>" class="vq-quiet" aria-pressed="<?= $key === 'world' ? 'true' : 'false' ?>"><?= htmlspecialchars($label) ?></button>
            <?php endforeach; ?>
            <button type="button" data-view="caribbean" class="vq-quiet" aria-pressed="false">Karibik</button>
            <button type="button" class="vq-quiet" id="vqSound" data-level="0" aria-label="Ton: normal" title="Ton: normal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 9h4l5-4v14l-5-4H3z"/>
                    <path class="vq-wave" d="M15 9a4 4 0 0 1 0 6"/>
                    <path class="vq-wave vq-wave-outer" d="M18 5a9 9 0 0 1 0 14"/>
                    <path class="vq-mute" d="m16 9 5 6m0-6-5 6"/>
                </svg>
            </button>
        </div>
        <div class="vq-mapbox" id="vqMapBox">
            <canvas id="vqCanvas" tabindex="0" aria-label="Interaktive Weltkarte. Zum Zoomen plus oder minus, zum Verschieben Pfeiltasten verwenden."></canvas>
            <div class="vq-zoom">
                <button type="button" id="vqZoomIn" class="vq-quiet" aria-label="Vergrößern">+</button>
                <button type="button" id="vqZoomOut" class="vq-quiet" aria-label="Verkleinern">−</button>
            </div>
            <div id="vqCursorQuestion" aria-hidden="true" hidden>
                <img id="vqCursorSymbolImg" alt="" referrerpolicy="no-referrer" hidden><span id="vqCursorSymbolText" hidden></span>
                <span id="vqCursorName"></span>
            </div>
            <div id="vqMapNote" class="vq-map-note" aria-hidden="true" hidden></div>
            <div class="vq-attribution">Natural Earth · 1:10m · v5.1.2</div>
            <div class="vq-map-overlay" id="vqMapStatus" role="status">Karte wird geladen …</div>
        </div>
        <div id="vqTimeline" hidden>
            <form id="vqTermForm" hidden>
                <label><span class="vq-label">Name</span><input id="vqTermName" type="text" maxlength="100" autocomplete="off" placeholder="Nachname" spellcheck="false"></label>
                <label><span class="vq-label">Startjahr</span><input id="vqTermYear" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" placeholder="JJJJ"></label>
                <label><span class="vq-label">Partei</span><select id="vqTermParty" aria-label="Partei"><option value="">–</option></select></label>
                <button type="submit">Prüfen</button>
            </form>
            <div id="vqTermTable" hidden>
                <table>
                    <thead><tr><th>Amtszeit</th><th>Person</th><th>Name</th><th>Jahr</th><th>Partei</th></tr></thead>
                    <tbody id="vqTermBody"></tbody>
                </table>
            </div>
        </div>
        <div class="vq-footer">
            <div class="vq-legend" id="vqLegend">
                <span><i class="vq-dot" style="background:#85c88a"></i>Richtig</span>
                <span><i class="vq-dot" style="background:#f4e38b"></i>1 Fehler</span>
                <span><i class="vq-dot" style="background:#f2c271"></i>2 Fehler</span>
                <span><i class="vq-dot" style="background:#ee9559"></i>3 Fehler</span>
                <span><i class="vq-dot" style="background:#d35c4f"></i>4+ Fehler</span>
                <span><i class="vq-dot" style="background:#000000"></i>Lösung gezeigt</span>
            </div>
            <div class="vq-actions">
                <button type="button" id="vqReveal" class="vq-secondary" disabled>Lösung zeigen</button>
                <button type="button" id="vqNext" hidden>Weiter</button>
                <button type="button" id="vqEnd" class="vq-quiet" disabled>Beenden &amp; speichern</button>
            </div>
        </div>
        <div class="vq-result" id="vqResult" hidden>
            <div>
                <strong id="vqResultTitle">Ergebnis</strong>
                <span id="vqResultText"></span>
                <span id="vqSaveStatus" class="vq-muted" role="status"></span>
            </div>
            <button id="vqRetry" class="vq-secondary" type="button" hidden>Erneut speichern</button>
        </div>
    </section>

    <dialog id="vqHistoryDialog" aria-labelledby="vqHistoryTitle">
        <header class="vq-dialog-header">
            <div>
                <h2 id="vqHistoryTitle">Letzte Ergebnisse</h2>
                <p id="vqHistorySummary" class="vq-muted" hidden></p>
            </div>
            <button type="button" id="vqHistoryClose" class="vq-quiet" aria-label="Verlauf schließen" autofocus>×</button>
        </header>
        <div id="vqHistoryNotice" class="vq-muted"></div>
        <div class="vq-tablewrap" id="vqHistoryTable" hidden>
            <table>
                <thead><tr id="vqHistoryHead"></tr></thead>
                <tbody id="vqHistoryBody"></tbody>
            </table>
        </div>
    </dialog>
</main>

<script>
(() => {
    'use strict';
    const countries = <?= vokabelEmbed($vokabelCountries) ?>;
    // ISO-2 für Flagcdn; Wikidata-IDs aus Natural Earth v5.1.2.
    const symbols = {"AFG":["af","Q889"],"AGO":["ao","Q916"],"ALB":["al","Q222"],"AND":["ad","Q228"],"ARE":["ae","Q878"],"ARG":["ar","Q414"],"ARM":["am","Q399"],"ATG":["ag","Q781"],"AUS":["au","Q408"],"AUT":["at","Q40"],"AZE":["az","Q227"],"BDI":["bi","Q967"],"BEL":["be","Q31"],"BEN":["bj","Q962"],"BFA":["bf","Q965"],"BGD":["bd","Q902"],"BGR":["bg","Q219"],"BHR":["bh","Q398"],"BHS":["bs","Q778"],"BIH":["ba","Q225"],"BLR":["by","Q184"],"BLZ":["bz","Q242"],"BOL":["bo","Q750"],"BRA":["br","Q155"],"BRB":["bb","Q244"],"BRN":["bn","Q921"],"BTN":["bt","Q917"],"BWA":["bw","Q963"],"CAF":["cf","Q929"],"CAN":["ca","Q16"],"CHE":["ch","Q39"],"CHL":["cl","Q298"],"CHN":["cn","Q148"],"CIV":["ci","Q1008"],"CMR":["cm","Q1009"],"COD":["cd","Q974"],"COG":["cg","Q971"],"COL":["co","Q739"],"COM":["km","Q970"],"CPV":["cv","Q1011"],"CRI":["cr","Q800"],"CUB":["cu","Q241"],"CYP":["cy","Q229"],"CZE":["cz","Q213"],"DEU":["de","Q183"],"DJI":["dj","Q977"],"DMA":["dm","Q784"],"DNK":["dk","Q35"],"DOM":["do","Q786"],"DZA":["dz","Q262"],"ECU":["ec","Q736"],"EGY":["eg","Q79"],"ERI":["er","Q986"],"ESP":["es","Q29"],"EST":["ee","Q191"],"ETH":["et","Q115"],"FIN":["fi","Q33"],"FJI":["fj","Q712"],"FRA":["fr","Q142"],"FSM":["fm","Q702"],"GAB":["ga","Q1000"],"GBR":["gb","Q145"],"GEO":["ge","Q230"],"GHA":["gh","Q117"],"GIN":["gn","Q1006"],"GMB":["gm","Q1005"],"GNB":["gw","Q1007"],"GNQ":["gq","Q983"],"GRC":["gr","Q41"],"GRD":["gd","Q769"],"GTM":["gt","Q774"],"GUY":["gy","Q734"],"HND":["hn","Q783"],"HRV":["hr","Q224"],"HTI":["ht","Q790"],"HUN":["hu","Q28"],"IDN":["id","Q252"],"IND":["in","Q668"],"IRL":["ie","Q27"],"IRN":["ir","Q794"],"IRQ":["iq","Q796"],"ISL":["is","Q189"],"ISR":["il","Q801"],"ITA":["it","Q38"],"JAM":["jm","Q766"],"JOR":["jo","Q810"],"JPN":["jp","Q17"],"KAZ":["kz","Q232"],"KEN":["ke","Q114"],"KGZ":["kg","Q813"],"KHM":["kh","Q424"],"KIR":["ki","Q710"],"KNA":["kn","Q763"],"KOR":["kr","Q884"],"KOS":["xk","Q1246"],"KWT":["kw","Q817"],"LAO":["la","Q819"],"LBN":["lb","Q822"],"LBR":["lr","Q1014"],"LBY":["ly","Q1016"],"LCA":["lc","Q760"],"LIE":["li","Q347"],"LKA":["lk","Q854"],"LSO":["ls","Q1013"],"LTU":["lt","Q37"],"LUX":["lu","Q32"],"LVA":["lv","Q211"],"MAR":["ma","Q1028"],"MCO":["mc","Q235"],"MDA":["md","Q217"],"MDG":["mg","Q1019"],"MDV":["mv","Q826"],"MEX":["mx","Q96"],"MHL":["mh","Q709"],"MKD":["mk","Q221"],"MLI":["ml","Q912"],"MLT":["mt","Q233"],"MMR":["mm","Q836"],"MNE":["me","Q236"],"MNG":["mn","Q711"],"MOZ":["mz","Q1029"],"MRT":["mr","Q1025"],"MUS":["mu","Q1027"],"MWI":["mw","Q1020"],"MYS":["my","Q833"],"NAM":["na","Q1030"],"NER":["ne","Q1032"],"NGA":["ng","Q1033"],"NIC":["ni","Q811"],"NLD":["nl","Q55"],"NOR":["no","Q20"],"NPL":["np","Q837"],"NRU":["nr","Q697"],"NZL":["nz","Q664"],"OMN":["om","Q842"],"PAK":["pk","Q843"],"PAN":["pa","Q804"],"PER":["pe","Q419"],"PHL":["ph","Q928"],"PLW":["pw","Q695"],"PNG":["pg","Q691"],"POL":["pl","Q36"],"PRK":["kp","Q423"],"PRT":["pt","Q45"],"PRY":["py","Q733"],"PSE":["ps","Q23792"],"QAT":["qa","Q846"],"ROU":["ro","Q218"],"RUS":["ru","Q159"],"RWA":["rw","Q1037"],"SAU":["sa","Q851"],"SDN":["sd","Q1049"],"SEN":["sn","Q1041"],"SGP":["sg","Q334"],"SLB":["sb","Q685"],"SLE":["sl","Q1044"],"SLV":["sv","Q792"],"SMR":["sm","Q238"],"SOM":["so","Q1045"],"SRB":["rs","Q403"],"SSD":["ss","Q958"],"STP":["st","Q1039"],"SUR":["sr","Q730"],"SVK":["sk","Q214"],"SVN":["si","Q215"],"SWE":["se","Q34"],"SWZ":["sz","Q1050"],"SYC":["sc","Q1042"],"SYR":["sy","Q858"],"TCD":["td","Q657"],"TGO":["tg","Q945"],"THA":["th","Q869"],"TJK":["tj","Q863"],"TKM":["tm","Q874"],"TLS":["tl","Q574"],"TON":["to","Q678"],"TTO":["tt","Q754"],"TUN":["tn","Q948"],"TUR":["tr","Q43"],"TUV":["tv","Q672"],"TWN":["tw","Q865"],"TZA":["tz","Q924"],"UGA":["ug","Q1036"],"UKR":["ua","Q212"],"URY":["uy","Q77"],"USA":["us","Q30"],"UZB":["uz","Q265"],"VAT":["va","Q237"],"VCT":["vc","Q757"],"VEN":["ve","Q717"],"VNM":["vn","Q881"],"VUT":["vu","Q686"],"WSM":["ws","Q683"],"YEM":["ye","Q805"],"ZAF":["za","Q258"],"ZMB":["zm","Q953"],"ZWE":["zw","Q954"]};
    const scopes = <?= vokabelEmbed(VOKABEL_SCOPES) ?>;
    const terms = <?= vokabelEmbed($vokabelTerms) ?>;
    const partyLabels = <?= vokabelEmbed(VOKABEL_PARTIES) ?>;
    const csrf = <?= vokabelEmbed($vokabelCsrf) ?>;
    const initialHistory = <?= vokabelEmbed($vokabelInitialHistory) ?>;
    const initialHistoryError = <?= vokabelEmbed($vokabelHistoryError) ?>;
    const $ = id => document.getElementById(id);
    const canvas = $('vqCanvas');
    const ctx = canvas.getContext('2d');
    const views = {
        world: [-180, -60, 180, 85],
        europe: [-27, 34, 45, 74],
        africa: [-28, -37, 60, 39],
        asia: [25, -13, 184, 82],
        north_america: [-172, 5, -50, 84],
        south_america: [-83, -58, -31, 15],
        oceania: [111, -50, 215, 30],
        caribbean: [-93, 8, -56, 28],
    };
    const colors = {
        sea: '#dceaf0', land: '#fffaf0', inactive: '#d7d9d3',
        first: '#85c88a', retry1: '#f4e38b', retry2: '#f2c271',
        retry3: '#ee9559', retry4: '#d35c4f', skip: '#000000',
        wrong: '#df675b', stroke: '#8b8b80'
    };
    const MAX_SCALE = 3500;
    const geo = [];
    const byCode = new Map();
    const results = new Map();
    let markers = [];
    let width = 0, height = 0, pixelRatio = 1;
    let mapReady = false, drawQueued = false, selectedView = 'world';
    let camera = {x: 0, y: -12, scale: 1};
    let order = [], answers = [], active = false, revealing = false;
    let mode = 'countries_v1';
    const isTimeline = () => Object.hasOwn(terms, mode);
    const historyByMode = initialHistory;
    let historyError = initialHistoryError;
    let selectionScope = 'world', currentWrong = 0, wrongCode = null;
    let startedAt = 0, elapsed = 0, runId = '', pendingSave = null;
    let flashId = 0, saving = false;
    let hintCode = null, hintOn = false, hintTimer = null;
    let cursorPos = null, cursorAllowed = false, noteTimer = null;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let soundLevel = 0, soundContext = null;
    try {
        const saved = localStorage.getItem('vqSoundLevel');
        if (/^[012]$/.test(saved || '')) soundLevel = Number(saved);
    } catch (_) {}

    function updateSoundIcon() {
        const button = $('vqSound');
        const label = ['normal', 'leise', 'aus'][soundLevel];
        button.dataset.level = soundLevel;
        button.title = 'Ton: ' + label;
        button.setAttribute('aria-label', 'Ton: ' + label + ' (klicken zum Umschalten)');
    }
    function playChoiceSound(correct) {
        if (soundLevel === 2) return;
        try {
            const Audio = window.AudioContext || window.webkitAudioContext;
            if (!Audio) return;
            soundContext ||= new Audio();
            const audio = soundContext;
            const volume = soundLevel === 0 ? .047 : .015;
            const play = () => {
                if (soundLevel === 2) return;
                const start = audio.currentTime + .012;
                const notes = correct ? [523.25, 659.25, 783.99] : [329.63, 261.63];
                notes.forEach((hz, i) => {
                    const oscillator = audio.createOscillator(), gain = audio.createGain();
                    oscillator.type = 'sine';
                    oscillator.frequency.value = hz;
                    const t = start + i * (correct ? .062 : .085);
                    gain.gain.setValueAtTime(.0001, t);
                    gain.gain.exponentialRampToValueAtTime(volume * (1 - .12 * i), t + .017);
                    gain.gain.exponentialRampToValueAtTime(.0001, t + (correct ? .14 : .18));
                    oscillator.connect(gain); gain.connect(audio.destination);
                    oscillator.onended = () => { oscillator.disconnect(); gain.disconnect(); };
                    oscillator.start(t); oscillator.stop(t + .2);
                });
            };
            if (audio.state === 'running') play();
            else audio.resume().then(play).catch(() => {});
        } catch (_) {}
    }
    $('vqSound').addEventListener('click', () => {
        soundLevel = (soundLevel + 1) % 3;
        try { localStorage.setItem('vqSoundLevel', String(soundLevel)); } catch (_) {}
        updateSoundIcon();
        if (soundLevel !== 2) playChoiceSound(true);
    });
    updateSoundIcon();


    // Stadtwappen/-flaggen: über die Hauptstadt-Beziehung des Staates, nie Landesflagge als Ersatz.
    // Es werden nur öffentliche Metadaten geladen, keine Quizantworten übertragen.
    const cityCacheKey = 'vqCitySymbols202612-v1';
    let citySymbols = {}, cityFetch = null, cityFetchComplete = false, cityFetchFailed = false;
    const cityFallback = new Map();
    let symbolSequence = 0, currentSymbolCode = null;
    try {
        const saved = JSON.parse(localStorage.getItem(cityCacheKey) || 'null');
        if (saved && Date.now() - saved.time < 7 * 86400000 && saved.items && typeof saved.items === 'object') {
            citySymbols = saved.items;
            cityFetchComplete = true;
        }
    } catch (_) {}

    function commonsImage(file, kind) {
        if (typeof file !== 'string' || !file || file.length > 250 || !/\.(svg|png|jpe?g|webp|gif)$/i.test(file)) return null;
        const encoded = encodeURIComponent(file.replace(/ /g, '_'));
        return {url:'https://commons.wikimedia.org/wiki/Special:FilePath/' + encoded + '?width=120',
            source:'https://commons.wikimedia.org/wiki/File:' + encoded,
            title:kind === 0 ? 'Stadtflagge · Wikimedia Commons' : 'Stadtwappen · Wikimedia Commons'};
    }
    async function fetchCitySymbols() {
        if (cityFetchComplete || cityFetchFailed) return;
        if (cityFetch) return cityFetch;
        cityFetch = (async () => {
            const values = Object.entries(symbols).filter(([code]) => code !== 'GNQ' && code !== 'IDN').map(([code, value]) => '("' + code + '" wd:' + value[1] + ')').join(' ');
            const standard = 'PREFIX wd: <http://www.wikidata.org/entity/> PREFIX wdt: <http://www.wikidata.org/prop/direct/> ';
            const query = standard + 'SELECT DISTINCT ?code ?city ?image ?kind WHERE { { VALUES (?code ?country) {' + values + '} ?country wdt:P36 ?city. } ' +
                'UNION { VALUES (?code ?country ?city) { ("GNQ" wd:Q983 wd:Q1140136) ("IDN" wd:Q252 wd:Q3630) } } ' +
                'FILTER(?city != ?country) { ?city wdt:P41 ?image. BIND(0 AS ?kind) } UNION { ?city wdt:P94 ?image. BIND(1 AS ?kind) } ' +
                'FILTER NOT EXISTS { ?country (wdt:P41|wdt:P94) ?image } FILTER NOT EXISTS { ?national wdt:P298 ?iso; wdt:P41 ?image } }';
            for (const endpoint of ['https://query-next.wikidata.org/sparql', 'https://query.wikidata.org/sparql']) {
                try {
                    const controller = new AbortController();
                    const timer = setTimeout(() => controller.abort(), 9500);
                    let data;
                    try {
                        const response = await fetch(endpoint, {method:'POST', body:new URLSearchParams({query,format:'json'}),
                            headers:{Accept:'application/sparql-results+json'}, credentials:'omit', referrerPolicy:'no-referrer', signal:controller.signal});
                        if (!response.ok) throw new Error('Wikidata ' + response.status);
                        data = await response.json();
                    } finally { clearTimeout(timer); }
                    const rows = data.results?.bindings;
                    if (!Array.isArray(rows)) throw new Error('Keine Wikidata-Ergebnisse');
                    const found = {};
                    rows.sort((a,b) => Number(a.kind?.value) - Number(b.kind?.value) || String(a.image?.value).localeCompare(String(b.image?.value)));
                    for (const row of rows) {
                        const code = row.code?.value;
                        if (!Object.hasOwn(symbols, code) || found[code]) continue;
                        try {
                            const url = new URL(row.image.value);
                            if (url.hostname !== 'commons.wikimedia.org' || !url.pathname.includes('/Special:FilePath/')) continue;
                            const file = decodeURIComponent(url.pathname.split('/Special:FilePath/')[1]);
                            const kind = Number(row.kind?.value);
                            if (commonsImage(file, kind)) found[code] = {file,kind};
                        } catch (_) {}
                    }
                    citySymbols = found;
                    cityFetchComplete = true;
                    try { localStorage.setItem(cityCacheKey, JSON.stringify({time:Date.now(),items:found})); } catch (_) {}
                    break;
                } catch (_) { /* Kartenquiz funktioniert auch ohne externe Bilder. */ }
            }
            if (!cityFetchComplete) cityFetchFailed = true;
        })().finally(() => { cityFetch = null; });
        return cityFetch;
    }
    // Wenn die Sammelabfrage ausfällt, per Wikidata-Entität nur die aktuelle Hauptstadt nachladen.
    async function lookupCitySymbol(code) {
        if (cityFallback.has(code)) return cityFallback.get(code);
        const load = (async () => {
            const country = symbols[code][1];
            const timeout = new AbortController();
            const timer = setTimeout(() => timeout.abort(), 9000);
            const getClaims = async ids => {
                const url = 'https://www.wikidata.org/w/api.php?action=wbgetentities&props=claims&format=json&origin=*&ids=' + encodeURIComponent(ids.join('|'));
                const r = await fetch(url,{credentials:'omit',referrerPolicy:'no-referrer',signal:timeout.signal});
                if (!r.ok) throw new Error('Wikidata ' + r.status);
                return (await r.json()).entities || {};
            };
            const currentValues = (claims, key) => {
                let values = (claims[key] || []).filter(c => c.rank !== 'deprecated' && !c.qualifiers?.P582);
                if (values.some(c => c.rank === 'preferred')) values = values.filter(c => c.rank === 'preferred');
                return values.map(c => c.mainsnak?.datavalue?.value).filter(Boolean);
            };
            const normalizeFile = f => String(f).replace(/_/g,' ').toLowerCase();
            try {
                const states = await getClaims([country]);
                const claims = states[country]?.claims || {};
                const national = new Set([...currentValues(claims,'P41'),...currentValues(claims,'P94')].map(normalizeFile));
                const override = {GNQ:'Q1140136',IDN:'Q3630'}[code];
                const cities = (override ? [override] : currentValues(claims,'P36').map(v=>v.id))
                    .filter(id => /^Q[0-9]+$/.test(id || '') && id !== country).slice(0,6);
                if (!cities.length) return null;
                const entities = await getClaims(cities);
                for (const [kind, property] of [[0,'P41'],[1,'P94']]) {
                    for (const city of cities) {
                        for (const file of currentValues(entities[city]?.claims || {}, property)) {
                            if (!national.has(normalizeFile(file)) && commonsImage(file,kind)) {
                                citySymbols[code] = {file,kind};
                                return citySymbols[code];
                            }
                        }
                    }
                }
            } catch (_) {} finally { clearTimeout(timer); }
            return null;
        })();
        cityFallback.set(code,load);
        return load;
    }
    const symbolImageCache = new Map();
    function symbolData(code, quizMode = mode) {
        if (quizMode === 'countries_v1') {
            const alpha = symbols[code]?.[0];
            return alpha ? {url:'https://flagcdn.com/w80/' + alpha + '.png',source:'https://flagpedia.net/download/api',title:'Landesflagge · Flagpedia'} : null;
        }
        const entry = quizMode === 'capitals_v1' ? citySymbols[code] : null;
        return entry ? commonsImage(entry.file,entry.kind) : null;
    }
    function cacheSymbolImage(url) {
        if (symbolImageCache.has(url)) return symbolImageCache.get(url);
        const image = new Image();
        image.referrerPolicy = 'no-referrer';
        const entry = {image, state:'loading', promise:null};
        entry.promise = new Promise(resolve => {
            image.onload = () => { entry.state = 'ready'; resolve(true); };
            image.onerror = () => { entry.state = 'failed'; resolve(false); };
        });
        symbolImageCache.set(url, entry);
        image.src = url;
        return entry;
    }
    function preloadNextSymbols() {
        if (!active || isTimeline()) return;
        // Nur den unmittelbar folgenden kleinen Ausschnitt vorladen, nicht alle 197 Bilder.
        for (const code of order.slice(answers.length + 1, answers.length + 4)) {
            const data = symbolData(code);
            if (data) cacheSymbolImage(data.url);
        }
    }

    function hideQuestionSymbol() {
        currentSymbolCode = null;
        symbolSequence++;
        $('vqQuestionSymbol').hidden = true;
        $('vqQuestionSymbolImg').hidden = true;
        $('vqQuestionSymbolText').hidden = true;
        $('vqCursorSymbolImg').hidden = true;
        $('vqCursorSymbolText').hidden = true;
    }
    function setQuestionSymbol(code) {
        hideQuestionSymbol();
        currentSymbolCode = code;
        const seq = symbolSequence;
        const countryMode = mode === 'countries_v1';
        let imageSelected = false;
        const show = data => {
            if (seq !== symbolSequence || currentSymbolCode !== code || !data || imageSelected) return;
            imageSelected = true;
            const link = $('vqQuestionSymbol');
            link.href = data.source;
            link.title = data.title;
            link.setAttribute('aria-label', data.title);
            const fallback = () => {
                if (seq !== symbolSequence || !countryMode) return;
                const alpha = symbols[code][0].toUpperCase();
                const flag = [...alpha].map(c=>String.fromCodePoint(0x1F1E6+c.charCodeAt(0)-65)).join('');
                $('vqQuestionSymbolText').textContent = flag;
                $('vqCursorSymbolText').textContent = flag;
                $('vqQuestionSymbolText').hidden = false;
                $('vqCursorSymbolText').hidden = false;
                link.hidden = false;
                positionCursor();
            };
            const applyImage = () => {
                if (seq !== symbolSequence || currentSymbolCode !== code) return;
                $('vqQuestionSymbolImg').src = data.url;
                $('vqCursorSymbolImg').src = data.url;
                $('vqQuestionSymbolText').hidden = true;
                $('vqCursorSymbolText').hidden = true;
                $('vqQuestionSymbolImg').hidden = false;
                $('vqCursorSymbolImg').hidden = false;
                link.hidden = false;
                positionCursor();
            };
            const cached = cacheSymbolImage(data.url);
            if (cached.state === 'ready') applyImage();
            else {
                if (countryMode) fallback();
                cached.promise.then(ok => { if (ok) applyImage(); });
            }
        };
        if (countryMode) {
            show(symbolData(code));
        } else if (mode === 'capitals_v1') {
            const render = async () => {
                if (seq !== symbolSequence) return;
                const entry = citySymbols[code] || (cityFetchFailed ? await lookupCitySymbol(code) : null);
                if (entry) show(commonsImage(entry.file,entry.kind));
            };
            if (cityFetchComplete || citySymbols[code]) render();
            else {
                fetchCitySymbols().then(() => { render(); preloadNextSymbols(); });
                // Bei einer langsamen Sammelabfrage nicht erst viele Sekunden auf das aktuelle Bild warten.
                setTimeout(async () => {
                    if (seq !== symbolSequence || imageSelected || cityFetchComplete) return;
                    const entry = await lookupCitySymbol(code);
                    if (entry) show(commonsImage(entry.file,entry.kind));
                }, 1400);
            }
        }
    }
    function positionCursor() {
        const tip = $('vqCursorQuestion');
        if (!cursorAllowed || !cursorPos || !active || revealing || isTimeline() || gestureMoved && pointers.size) {
            tip.hidden = true;
            return;
        }
        tip.hidden = false;
        const {x,y} = cursorPos;
        const w = tip.offsetWidth, h = tip.offsetHeight;
        let left = x + 17, top = y + 15;
        if (left + w > width - 6) left = x - w - 12;
        if (top + h > height - 6) top = y - h - 10;
        tip.style.left = Math.max(6, Math.min(width - w - 6, left)) + 'px';
        tip.style.top = Math.max(6, Math.min(height - h - 6, top)) + 'px';
    }
    function setCursor(event, pos) {
        cursorAllowed = event.pointerType !== 'touch' && pos.x >= 0 && pos.x <= width && pos.y >= 0 && pos.y <= height;
        cursorPos = pos;
        positionCursor();
    }
    function showMapEffect(pos, tone, name) {
        if (!pos) return;
        const box = $('vqMapBox'), note = $('vqMapNote');
        const pulse = document.createElement('span');
        pulse.className = 'vq-map-pulse';
        pulse.dataset.tone = tone;
        pulse.style.left = pos.x + 'px'; pulse.style.top = pos.y + 'px';
        box.append(pulse);
        setTimeout(() => pulse.remove(), 680);
        clearTimeout(noteTimer);
        note.textContent = name;
        note.dataset.tone = tone;
        note.hidden = false;
        note.style.left = Math.max(5, Math.min(width-note.offsetWidth-5,pos.x-note.offsetWidth/2)) + 'px';
        note.style.top = Math.max(5, Math.min(height-note.offsetHeight-5,pos.y-note.offsetHeight-12)) + 'px';
        noteTimer = setTimeout(() => { note.hidden = true; }, 1350);
    }
    function clearMapNote() {
        clearTimeout(noteTimer);
        $('vqMapNote').hidden = true;
        $('vqMapBox').querySelectorAll('.vq-map-pulse').forEach(p => p.remove());
    }
    function stopHint() {
        clearInterval(hintTimer);
        hintTimer = null;
        hintCode = null; hintOn = false;
    }
    function startHint(code) {
        if (hintCode === code) return;
        stopHint();
        hintCode = code; hintOn = true;
        const item = byCode.get(code);
        if (item) {
            const halfW = width/(2*camera.scale);
            const visible = wrapOffsets(halfW).some(offset => {
                const x = width/2 + (item.anchor[0]+offset-camera.x)*camera.scale;
                const y = height/2 + (-item.anchor[1]-camera.y)*camera.scale;
                return x >= 5 && x <= width-5 && y >= 5 && y <= height-5;
            });
            if (!visible) fitView(countries[code][1]);
        }
        if (!reducedMotion.matches) hintTimer = setInterval(() => { hintOn = !hintOn; requestDraw(); }, 420);
        requestDraw();
    }

    function feedback(message, tone = '') {
        const status = $('vqFeedback');
        status.textContent = message;
        status.dataset.tone = tone;
        status.hidden = !message;
    }
    function codesFor(scope) {
        return Object.keys(countries).filter(code => scope === 'world' || countries[code][1] === scope);
    }
    function shuffled(list) {
        list = [...list];
        for (let i = list.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [list[i], list[j]] = [list[j], list[i]];
        }
        return list;
    }
    function newRunId() {
        return Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2, '0')).join('');
    }
    function timeText(seconds) {
        seconds = Math.max(0, Math.floor(Number(seconds) || 0));
        const minutes = Math.floor(seconds / 60);
        return (minutes >= 60 ? Math.floor(minutes / 60) + ':' + String(minutes % 60).padStart(2, '0') : String(minutes))
            + ':' + String(seconds % 60).padStart(2, '0');
    }
    function roundStats() {
        const first = isTimeline() ? answers.filter(x => x.nameCorrect).length
            : answers.filter(x => !x.skipped && x.wrong === 0).length;
        const year = isTimeline() ? answers.filter(x => x.yearCorrect).length : 0;
        const party = isTimeline() ? answers.filter(x => x.partyCorrect).length : 0;
        const skipped = answers.filter(x => x.skipped).length;
        const wrong = isTimeline() ? 3 * answers.length - first - year - party
            : answers.reduce((sum, x) => sum + x.wrong, 0);
        return {first, year, party, skipped, wrong};
    }
    function updateStats() {
        const s = roundStats();
        const total = order.length || (isTimeline() ? terms[mode].length : codesFor($('vqScope').value).length);
        $('vqCount').textContent = answers.length + ' / ' + total;
        $('vqFirst').textContent = String(s.first);
        $('vqWrong').textContent = String(isTimeline() ? s.year : s.wrong + currentWrong);
        $('vqParty').textContent = String(s.party);
        $('vqPoints').textContent = (s.first + s.year + s.party) + ' / ' + (3 * total);
        $('vqTime').textContent = timeText(elapsed);
        $('vqProgress').style.width = (total ? 100 * answers.length / total : 0) + '%';
    }
    function updateTimer() {
        if (active) elapsed = Math.floor((Date.now() - startedAt) / 1000);
        $('vqTime').textContent = timeText(elapsed);
    }
    setInterval(updateTimer, 500);

    function renderHistory(rows = historyByMode[mode] || [], error = historyError) {
        $('vqHistoryBody').replaceChildren();
        $('vqHistoryHead').replaceChildren();
        const timeline = isTimeline();
        const notice = $('vqHistoryNotice');
        const total = rows.reduce((sum, row) => sum + Number(row.answered_count || 0), 0);
        const firstTry = rows.reduce((sum, row) => sum + Number(row.first_try_count || 0), 0);
        const year = rows.reduce((sum, row) => sum + Number(row.year_correct || 0), 0);
        const party = rows.reduce((sum, row) => sum + Number(row.party_correct || 0), 0);
        const partyQuestions = rows.reduce((sum, row) => sum + Number(row.party_questions || 0), 0);
        const possible = total * (timeline ? 2 : 1) + (timeline ? partyQuestions : 0);
        const points = firstTry + (timeline ? year + party : 0);
        const average = possible ? Math.round(100 * points / possible) + ' %' : '–';
        $('vqAverage').textContent = error ? '–' : average;
        $('vqAverageLabel').textContent = timeline ? 'Ø Punkte' : 'Ø richtig';
        const summary = $('vqHistorySummary');
        summary.hidden = error || !total;
        summary.textContent = total
            ? average + ' · ' + points + ' von ' + possible + (timeline ? ' Punkten' : ' bearbeiteten Fragen') + ' aus ' + rows.length + ' Runden'
            : '';
        $('vqHistoryOpen').title = error
            ? 'Verlauf nicht verfügbar'
            : 'Trefferquote über die bearbeiteten Fragen der letzten ' + rows.length + ' Runden. Verlauf öffnen.';
        notice.className = error ? 'vq-err' : 'vq-muted';
        notice.textContent = error ? 'Ergebnisse konnten nicht geladen werden. Datenbank prüfen.'
            : rows.length ? '' : 'Noch keine Ergebnisse gespeichert.';
        $('vqHistoryTable').hidden = !rows.length;
        const headers = timeline
            ? ['Datum', 'Bearbeitet', 'Name', 'Startjahr', 'Partei', 'Punkte', 'Lösung gezeigt', 'Zeit', 'Status']
            : ['Datum', 'Umfang', 'Bearbeitet', 'Richtig', 'Fehler', 'Lösung gezeigt', 'Zeit', 'Status'];
        headers.forEach(label => {
            const th = document.createElement('th');
            th.textContent = label;
            $('vqHistoryHead').append(th);
        });
        rows.forEach(row => {
            const tr = document.createElement('tr');
            const answered = Number(row.answered_count);
            const first = Number(row.first_try_count);
            const years = Number(row.year_correct || 0);
            const parties = Number(row.party_correct || 0);
            const partyCount = Number(row.party_questions || 0);
            const date = String(row.finished_at).replace(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2}).*/, '$3.$2.$1 $4');
            const rowPoints = first + (timeline ? years + parties : 0);
            const rowPossible = answered * (timeline ? 2 : 1) + (timeline ? partyCount : 0);
            const percent = rowPossible ? Math.round(100 * rowPoints / rowPossible) : 0;
            const cells = [['Datum', date]];
            if (!timeline) cells.push(['Umfang', scopes[row.scope_key] || row.scope_key]);
            cells.push(['Bearbeitet', answered + ' / ' + row.question_count]);
            if (timeline) cells.push(['Name', first], ['Startjahr', years], ['Partei', partyCount ? parties + ' / ' + partyCount : '–'],
                ['Punkte', rowPoints + ' / ' + rowPossible + ' (' + percent + ' %)']);
            else cells.push(['Richtig', first + ' (' + percent + ' %)'], ['Fehler', row.wrong_clicks]);
            cells.push(['Lösung gezeigt', row.skipped_count], ['Zeit', timeText(row.duration_seconds)],
                ['Status', Number(row.completed) ? 'Abgeschlossen' : 'Teilrunde']);
            for (const [label, value] of cells) {
                const td = document.createElement('td');
                td.dataset.label = label;
                td.textContent = value;
                tr.append(td);
            }
            $('vqHistoryBody').append(tr);
        });
    }
    renderHistory();

    // ---- Karte: vektorbasierte, lokale Geometrie, ohne Tiles oder Fremd-JavaScript ----
    let questionMeasureKey = '';
    function measureQuestionHeight() {
        if (isTimeline()) return;
        const line = document.querySelector('#vokabelApp .vq-questionline');
        const text = $('vqCountry');
        const style = getComputedStyle(text);
        const lineStyle = getComputedStyle(line);
        const flag = $('vqQuestionSymbol').getBoundingClientRect();
        const available = Math.floor(line.clientWidth - flag.width - (parseFloat(lineStyle.columnGap) || 0));
        if (available < 20) return;
        const scope = $('vqScope').value;
        const key = [mode,scope,available,style.fontSize,style.fontWeight,style.fontFamily,style.lineHeight,flag.height].join('|');
        if (key === questionMeasureKey) return;
        questionMeasureKey = key;
        // Alle möglichen Titel in einer isolierten Messbox umbrechen, einmal statt pro Frage.
        // So bleiben auch lange Hauptstadtnamen vollständig lesbar, ohne die Karte zu verschieben.
        const probe = document.createElement('div');
        Object.assign(probe.style, {
            position:'absolute', left:'-100000px', top:'0', width:available+'px', visibility:'hidden',
            pointerEvents:'none', fontSize:style.fontSize, fontWeight:style.fontWeight,
            fontFamily:style.fontFamily, lineHeight:style.lineHeight, letterSpacing:style.letterSpacing,
            wordSpacing:style.wordSpacing, whiteSpace:'normal', overflowWrap:'anywhere',
            padding:'0', margin:'0', border:'0', boxSizing:'border-box'
        });
        const idx = mode === 'capitals_v1' ? 2 : 0;
        const labels = codesFor(scope).map(code => countries[code][idx]);
        for (const label of [...labels,'Abgeschlossen','Teilrunde','–']) {
            const node = document.createElement('div');
            node.textContent = label;
            Object.assign(node.style,{display:'block',margin:'0',padding:'0',border:'0',width:'100%'});
            probe.append(node);
        }
        document.body.append(probe);
        let max = Math.max(flag.height,parseFloat(style.lineHeight) || 0);
        for (const node of probe.children) max = Math.max(max,node.getBoundingClientRect().height);
        probe.remove();
        line.style.setProperty('--vq-question-height',Math.ceil(max)+'px');
    }
    // Nur eine Kartenzeichnung pro Frame; vor Hit-Tests bereits geplante Zeichnung ggf. abarbeiten.
    let drawFrame = 0;
    function requestDraw() {
        if (drawQueued) return;
        drawQueued = true;
        drawFrame = requestAnimationFrame(() => { drawQueued = false; drawFrame = 0; draw(); });
    }
    function drawImmediately() {
        if (drawFrame) cancelAnimationFrame(drawFrame);
        drawFrame = 0; drawQueued = false;
        draw();
    }
    function normalizeCamera() {
        // Wiederholte Längengrade halten den Pazifik über der Datumsgrenze zusammen.
        camera.x = ((camera.x + 180) % 360 + 360) % 360 - 180;
        camera.y = Math.max(-85, Math.min(85, camera.y));
    }
    function minScale() {
        return Math.max(.15, Math.min(width / 380, height / 166) * .75);
    }
    function setViewPressed(key) {
        selectedView = key;
        document.querySelectorAll('#vqViews [data-view]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.view === key));
        });
    }
    function fitBounds(bounds, key = null, maxScale = MAX_SCALE) {
        const [left, bottom, right, top] = bounds;
        if (!width || !height) return;
        camera.x = (left + right) / 2;
        camera.y = -(bottom + top) / 2;
        const spanX = Math.max(.004, right - left);
        const spanY = Math.max(.004, top - bottom);
        camera.scale = Math.min(maxScale, Math.max(minScale(), Math.min((width * .94) / spanX, (height * .92) / spanY)));
        normalizeCamera();
        setViewPressed(key);
        requestDraw();
    }
    function fitView(key) { if (views[key]) fitBounds(views[key], key); }
    function syncSize() {
        if (isTimeline()) return;
        const rect = $('vqMapBox').getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return;
        const nextWidth = rect.width, nextHeight = rect.height;
        const nextRatio = Math.min(2, window.devicePixelRatio || 1);
        const physicalWidth = Math.round(nextWidth * nextRatio);
        const physicalHeight = Math.round(nextHeight * nextRatio);
        if (width === nextWidth && height === nextHeight && pixelRatio === nextRatio
            && canvas.width === physicalWidth && canvas.height === physicalHeight) return;
        const firstSize = !width || !height;
        width = nextWidth; height = nextHeight; pixelRatio = nextRatio;
        // Selbst eine Zuweisung desselben Canvas-Maßes löscht dessen Inhalt.
        if (canvas.width !== physicalWidth) canvas.width = physicalWidth;
        if (canvas.height !== physicalHeight) canvas.height = physicalHeight;
        if (selectedView && (!active || firstSize)) fitView(selectedView);
        else camera.scale = Math.min(MAX_SCALE, Math.max(minScale(), camera.scale));
        // Bei echtem Resize noch im selben Layout-Zyklus zeichnen, kein leerer Zwischenframe.
        drawImmediately();
    }
    new ResizeObserver(syncSize).observe($('vqMapBox'));
    new ResizeObserver(measureQuestionHeight).observe(document.querySelector('#vokabelApp .vq-questionline'));
    if (document.fonts?.ready) document.fonts.ready.then(() => { questionMeasureKey = ''; measureQuestionHeight(); });

    function makePart(polygon) {
        const path = new Path2D();
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        let area = 0;
        polygon.forEach((ring, ri) => {
            if (ring.length < 4) return;
            let ringArea = 0;
            ring.forEach(([lon, lat], index) => {
                const x = lon, y = -lat;
                if (index === 0) path.moveTo(x, y); else path.lineTo(x, y);
                minX = Math.min(minX, x); maxX = Math.max(maxX, x);
                minY = Math.min(minY, y); maxY = Math.max(maxY, y);
                if (index) ringArea += ring[index-1][0] * lat - lon * ring[index-1][1];
            });
            path.closePath();
            area += (ri === 0 ? 1 : -1) * Math.abs(ringArea / 2);
        });
        if (!Number.isFinite(minX)) return null;
        return {path, minX, minY, maxX, maxY, area: Math.max(area, 0)};
    }

    async function loadMap() {
        try {
            const url = new URL(location.href);
            url.search = '?vokabel_map=1';
            url.hash = '';
            const response = await fetch(url, {credentials: 'same-origin'});
            if (!response.ok) {
                let message = 'Karte konnte nicht geladen werden (HTTP ' + response.status + ').';
                try { const data = await response.json(); if (data.error) message = data.error; } catch (_) {}
                throw new Error(message);
            }
            const data = await response.json();
            if (!Array.isArray(data.features)) throw new Error('Ungültige Kartendatei.');
            for (const feature of data.features) {
                const code = feature.properties.code;
                const name = countries[code]?.[0] || feature.properties.name;
                const polygonList = feature.geometry.type === 'Polygon' ? [feature.geometry.coordinates] : feature.geometry.coordinates;
                const parts = polygonList.map(makePart).filter(Boolean);
                if (!parts.length) continue;
                let main = parts[0];
                // Der größte zusammenhängende Landteil entscheidet, wann ein Punkt nötig ist.
                for (const part of parts) if (part.area > main.area) main = part;
                const anchor = feature.properties.anchor;
                const item = {code, name, parts, main, anchor, eligible: Boolean(countries[code])};
                geo.push(item);
                if (item.eligible) byCode.set(code, item);
            }
            const missing = Object.keys(countries).filter(code => !byCode.has(code));
            if (missing.length) throw new Error('Länder fehlen in Kartendatei: ' + missing.join(', '));
            mapReady = true;
            $('vqMapStatus').hidden = true;
            $('vqStart').disabled = active || Boolean(pendingSave) || saving;
            if (!isTimeline()) { syncSize(); fitView($('vqScope').value); }
        } catch (error) {
            $('vqMapStatus').textContent = error.message || 'Karte konnte nicht geladen werden.';
            if (!isTimeline()) feedback('Karte nicht verfügbar.', 'bad');
        }
    }

    function fillFor(item) {
        if (!item.eligible) return colors.inactive;
        if (wrongCode === item.code) return colors.wrong;
        if (hintOn && hintCode === item.code) return "#ffb32f";
        if (results.has(item.code)) return colors[results.get(item.code)];
        if (active && selectionScope !== 'world' && countries[item.code][1] !== selectionScope) return colors.inactive;
        return colors.land;
    }

    function wrapOffsets(halfW) {
        const left = camera.x - halfW, right = camera.x + halfW;
        const min = Math.ceil((left - 180) / 360);
        const max = Math.floor((right + 180) / 360);
        const offsets = [];
        for (let k = min; k <= max; k++) offsets.push(360 * k);
        return offsets;
    }

    function draw() {
        ctx.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
        ctx.fillStyle = colors.sea;
        ctx.fillRect(0, 0, width, height);
        markers = [];
        if (!mapReady) return;
        const scale = camera.scale;
        const halfW = width / (2 * scale), halfH = height / (2 * scale);
        const offsets = wrapOffsets(halfW);
        const left = camera.x - halfW, right = camera.x + halfW;
        const top = camera.y - halfH, bottom = camera.y + halfH;
        // Pfade bleiben in Kartenkoordinaten, damit auch sehr kleine Länder präzise zoombar sind.
        for (const offset of offsets) {
            ctx.setTransform(pixelRatio * scale, 0, 0, pixelRatio * scale,
                pixelRatio * (width / 2 - (camera.x - offset) * scale),
                pixelRatio * (height / 2 - camera.y * scale));
            ctx.lineWidth = .7 / scale;
            ctx.lineJoin = 'round';
            for (const item of geo) {
                ctx.strokeStyle = hintOn && hintCode === item.code ? '#95520a' : colors.stroke;
                ctx.lineWidth = (hintOn && hintCode === item.code ? 2.3 : .7) / scale;
                ctx.fillStyle = fillFor(item);
                for (const part of item.parts) {
                    if (part.maxX + offset < left || part.minX + offset > right || part.maxY < top || part.minY > bottom) continue;
                    ctx.fill(part.path, 'evenodd');
                    ctx.stroke(part.path);
                }
            }
        }
        ctx.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
        // Kleine Staaten erscheinen als Punkte, bis ihr eigentlicher Umriss ausreichend groß ist.
        for (const item of geo) {
            if (!item.eligible) continue;
            const m = item.main;
            const mainAreaPixels = m.area * scale * scale;
            const tiny = mainAreaPixels < 105 || Math.min(m.maxX - m.minX, m.maxY - m.minY) * scale < 9;
            if (!tiny) continue;
            for (const offset of offsets) {
                const x = width / 2 + (item.anchor[0] + offset - camera.x) * scale;
                const y = height / 2 + (-item.anchor[1] - camera.y) * scale;
                if (x < -8 || x > width + 8 || y < -8 || y > height + 8) continue;
                const radius = 4.5;
                markers.push({item, x, y, radius});
                ctx.beginPath();
                ctx.arc(x, y, hintOn && hintCode === item.code ? 7 : radius, 0, 2 * Math.PI);
                ctx.fillStyle = fillFor(item);
                ctx.fill();
                ctx.lineWidth = 1.15;
                ctx.strokeStyle = hintOn && hintCode === item.code ? '#95520a' : '#545d5c';
                ctx.stroke();
            }
        }
        ctx.setTransform(1, 0, 0, 1, 0, 0);
    }

    function zoomAt(x, y, factor) {
        const before = camera.scale;
        const next = Math.max(minScale(), Math.min(MAX_SCALE, before * factor));
        camera.x += (x - width / 2) * (1 / before - 1 / next);
        camera.y += (y - height / 2) * (1 / before - 1 / next);
        camera.scale = next;
        normalizeCamera();
        setViewPressed(null);
        requestDraw();
    }
    function pan(dx, dy) {
        camera.x -= dx / camera.scale;
        camera.y -= dy / camera.scale;
        normalizeCamera();
        setViewPressed(null);
        requestDraw();
    }
    function focusCountry(code) {
        const item = byCode.get(code);
        if (!item) return;
        const m = item.main;
        let [x, lat] = item.anchor;
        // Fokus auf beschrifteten Landesteil, nicht auf global verteilte Überseegebiete.
        const span = Math.max(m.maxX - m.minX, m.maxY - m.minY);
        if (span > 10) {
            const part = item.parts.find(p => x >= p.minX && x <= p.maxX && -lat >= p.minY && -lat <= p.maxY) || m;
            const pad = 1.5;
            fitBounds([part.minX - pad, -part.maxY - pad, part.maxX + pad, -part.minY + pad]);
        } else {
            const s = Math.max(.12, Math.min(span * .9, 12));
            fitBounds([x - s, lat - s, x + s, lat + s], null, 2000);
        }
    }

    function hitAt(x, y) {
        // Überlappende kleine Staaten nicht willkürlich bewerten: die Karte zuerst vergrößern.
        const near = markers.map(marker => ({marker, d: Math.hypot(marker.x - x, marker.y - y)}))
            .filter(v => v.d <= 11).sort((a, b) => a.d - b.d);
        if (near.length) {
            const closest = near[0].marker;
            const ambiguous = near.some(v => v.marker.item.code !== closest.item.code && v.d - near[0].d < 7);
            if (ambiguous && camera.scale < MAX_SCALE) {
                zoomAt(x, y, 2.5);
                feedback('Ausschnitt vergrößert.');
                return null;
            }
            return closest.item;
        }
        const worldX = camera.x + (x - width / 2) / camera.scale;
        const worldY = camera.y + (y - height / 2) / camera.scale;
        const lon = ((worldX + 180) % 360 + 360) % 360 - 180;
        // Feine Überlappungen an vereinfachten Grenzen: zuletzt gezeichnetes Land zuerst.
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        for (let i = geo.length - 1; i >= 0; i--) {
            const item = geo[i];
            for (const p of item.parts) {
                if (lon < p.minX || lon > p.maxX || worldY < p.minY || worldY > p.maxY) continue;
                if (ctx.isPointInPath(p.path, lon, worldY, 'evenodd')) return item;
            }
        }
        return null;
    }

    // Pointer Events: dieselbe Karte per Maus, Touch und Stift.
    const pointers = new Map();
    let gestureMoved = false, gestureOrigin = null;
    function pointerPosition(event) {
        const r = canvas.getBoundingClientRect();
        return {x: event.clientX - r.left, y: event.clientY - r.top};
    }
    function pinchState() {
        const [a, b] = Array.from(pointers.values());
        if (!a || !b) return null;
        return {x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, distance: Math.hypot(a.x - b.x, a.y - b.y)};
    }
    canvas.addEventListener('pointerdown', event => {
        if (!mapReady || (event.pointerType === 'mouse' && event.button !== 0)) return;
        const pos = pointerPosition(event);
        setCursor(event, pos);
        if (!pointers.size) { gestureMoved = false; gestureOrigin = pos; }
        else gestureMoved = true;
        pointers.set(event.pointerId, pos);
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        const pos = pointerPosition(event);
        setCursor(event,pos);
        if (!pointers.has(event.pointerId)) return;
        const old = pointers.get(event.pointerId);
        const previousPinch = pinchState();
        pointers.set(event.pointerId, pos);
        if (pointers.size > 1 && previousPinch) {
            const next = pinchState();
            pan(next.x - previousPinch.x, next.y - previousPinch.y);
            if (previousPinch.distance > 0 && next.distance > 0) zoomAt(next.x, next.y, next.distance / previousPinch.distance);
            gestureMoved = true;
        } else if (gestureOrigin) {
            if (!gestureMoved && Math.hypot(pos.x - gestureOrigin.x, pos.y - gestureOrigin.y) > 5) {
                gestureMoved = true;
                pan(pos.x - gestureOrigin.x, pos.y - gestureOrigin.y);
            } else if (gestureMoved) {
                pan(pos.x - old.x, pos.y - old.y);
            }
        }
        if (gestureMoved) { canvas.classList.add('vq-dragging'); $('vqCursorQuestion').hidden = true; }
    });
    function pointerDone(event, cancelled = false) {
        if (!pointers.has(event.pointerId)) return;
        const pos = pointerPosition(event);
        if (gestureOrigin && Math.hypot(pos.x - gestureOrigin.x, pos.y - gestureOrigin.y) > 5) gestureMoved = true;
        pointers.delete(event.pointerId);
        if (!pointers.size) {
            canvas.classList.remove('vq-dragging');
            if (!cancelled && !gestureMoved) {
                // Nur bei noch ausstehender Zoom-/Pan-Zeichnung aktualisieren.
                if (drawQueued) drawImmediately();
                const item = hitAt(pos.x, pos.y);
                if (item) choose(item,pos);
            }
            gestureOrigin = null;
            if (!cancelled) setCursor(event,pos);
        }
    }
    canvas.addEventListener('pointerenter', event => setCursor(event,pointerPosition(event)));
    canvas.addEventListener('pointerleave', () => { cursorAllowed = false; $('vqCursorQuestion').hidden = true; });
    canvas.addEventListener('pointerup', event => pointerDone(event));
    canvas.addEventListener('pointercancel', event => pointerDone(event, true));
    canvas.addEventListener('lostpointercapture', event => pointerDone(event, true));
    canvas.addEventListener('wheel', event => {
        if (!mapReady) return;
        event.preventDefault();
        const p = pointerPosition(event);
        zoomAt(p.x, p.y, Math.exp(-Math.max(-180, Math.min(180, event.deltaY)) * .0035));
    }, {passive: false});
    canvas.addEventListener('keydown', event => {
        if (!mapReady) return;
        const action = {
            '+': () => zoomAt(width / 2, height / 2, 1.6),
            '=': () => zoomAt(width / 2, height / 2, 1.6),
            '-': () => zoomAt(width / 2, height / 2, 1 / 1.6),
            ArrowLeft: () => pan(65, 0), ArrowRight: () => pan(-65, 0),
            ArrowUp: () => pan(0, 65), ArrowDown: () => pan(0, -65)
        }[event.key];
        if (action) { event.preventDefault(); action(); }
    });
    $('vqZoomIn').addEventListener('click', () => zoomAt(width / 2, height / 2, 1.65));
    $('vqZoomOut').addEventListener('click', () => zoomAt(width / 2, height / 2, 1 / 1.65));
    $('vqViews').addEventListener('click', event => {
        const button = event.target.closest('[data-view]');
        if (button && mapReady) fitView(button.dataset.view);
    });

    // ---- Quiz: zufällige Reihenfolge, jede Frage genau einmal ----
    function mapPrompt() {
        return mode === 'capitals_v1' ? 'Gesuchte Hauptstadt' : 'Gesuchtes Land';
    }
    function idleLabel() {
        return (isTimeline() ? (mode === 'chancellors_v1' ? 'Bundeskanzler' : 'US-Präsidenten') : mapPrompt()) + ' · Frage 1';
    }
    function showQuestion() {
        if (isTimeline()) {
            showTermQuestion();
            return;
        }
        stopHint();
        const code = order[answers.length];
        $('vqCountry').textContent = countries[code][mode === 'capitals_v1' ? 2 : 0];
        $('vqCursorName').textContent = $('vqCountry').textContent;
        setQuestionSymbol(code);
        preloadNextSymbols();
        positionCursor();
        $('vqPromptLabel').textContent = mapPrompt() + ' · Frage ' + (answers.length + 1);
        $('vqReveal').hidden = false;
        $('vqReveal').disabled = false;
        $('vqNext').hidden = true;
        revealing = false;
        requestDraw();
    }
    function start() {
        if ((!isTimeline() && !mapReady) || active || pendingSave || saving) return;
        selectionScope = isTimeline() ? 'all' : $('vqScope').value;
        order = isTimeline() ? terms[mode].map((_, index) => index) : shuffled(codesFor(selectionScope));
        $('vqTermBody').replaceChildren();
        $('vqTermTable').hidden = true;
        answers = [];
        results.clear();
        stopHint(); clearMapNote();
        currentWrong = 0; wrongCode = null; flashId++;
        elapsed = 0; startedAt = Date.now(); runId = newRunId();
        active = true; revealing = false;
        $('vqResult').hidden = true;
        $('vqStart').disabled = true;
        $('vqScope').disabled = true;
        $('vqMode').disabled = true;
        $('vqEnd').disabled = false;
        if (!isTimeline()) { measureQuestionHeight(); syncSize(); fitView(selectionScope); }
        feedback('');
        showQuestion();
        updateStats();
    }
    function itemLabel(item) {
        return mode === 'capitals_v1' && item.eligible ? countries[item.code][2] + ' · ' + item.name : item.name;
    }
    function choose(item, pos) {
        if (isTimeline()) return;
        if (results.has(item.code)) {
            const label = itemLabel(item);
            feedback(label);
            showMapEffect(pos,'info',label);
            return;
        }
        if (!active || revealing) return;
        if (!item.eligible) {
            feedback('Nicht im Quiz: ' + item.name);
            return;
        }
        if (selectionScope !== 'world' && countries[item.code][1] !== selectionScope) {
            feedback('Außerhalb des Quizumfangs: ' + item.name);
            return;
        }
        const target = order[answers.length];
        if (item.code === target) {
            answers.push({code: target, wrong: currentWrong, skipped: false});
            results.set(target, currentWrong === 0 ? 'first' : 'retry' + Math.min(currentWrong, 4));
            currentWrong = 0;
            stopHint();
            wrongCode = null; flashId++;
            feedback('Richtig: ' + countries[target][0], 'good');
            playChoiceSound(true);
            showMapEffect(pos,'good',itemLabel(item));
            updateStats();
            requestDraw();
            if (answers.length === order.length) finish();
            else showQuestion();
        } else {
            currentWrong = Math.min(10000, currentWrong + 1);
            wrongCode = item.code;
            const id = ++flashId;
            feedback('Falsch: ' + item.name, 'bad');
            playChoiceSound(false);
            showMapEffect(pos,'bad',itemLabel(item));
            if (currentWrong >= 4) startHint(target);
            updateStats();
            requestDraw();
            setTimeout(() => {
                if (flashId === id) { wrongCode = null; requestDraw(); }
            }, 550);
        }
    }
    function reveal() {
        if (!active || revealing) return;
        if (isTimeline()) { submitTerm(true); return; }
        const code = order[answers.length];
        stopHint(); clearMapNote();
        $('vqCursorQuestion').hidden = true;
        answers.push({code, wrong: currentWrong, skipped: true});
        results.set(code, 'skip');
        currentWrong = 0; wrongCode = null; flashId++;
        revealing = true;
        $('vqReveal').hidden = true;
        $('vqNext').hidden = false;
        $('vqNext').textContent = answers.length === order.length ? 'Ergebnis' : 'Weiter';
        focusCountry(code);
        feedback(mode === 'capitals_v1' ? 'Lösung: ' + countries[code][0] : 'Lösung angezeigt.');
        updateStats();
        requestDraw();
    }
    function next() {
        if (!active || !revealing) return;
        revealing = false;
        if (answers.length === order.length) finish();
        else {
            // Im Weltquiz nach gezeigter Lösung zurück zur Übersicht; regional entsprechend.
            fitView(selectionScope);
            feedback('');
            showQuestion();
        }
    }

    // ---- Chronik: zwei unabhängig bewertete Eingaben, keine Wiederholung derselben Frage ----
    function normalizeName(value) {
        return value.replace(/[ÄÖÜäöüßẞ]/g, c => ({Ä:'ae',Ö:'oe',Ü:'ue',ä:'ae',ö:'oe',ü:'ue',ß:'ss',ẞ:'ss'})[c])
            .toLowerCase().replace(/[^a-z0-9]/g, '');
    }
    function editDistance(a, b) {
        let prev = Array.from({length: b.length + 1}, (_, i) => i);
        for (let i = 1; i <= a.length; i++) {
            const row = [i];
            for (let j = 1; j <= b.length; j++) {
                row[j] = Math.min(row[j-1] + 1, prev[j] + 1, prev[j-1] + Number(a[i-1] !== b[j-1]));
            }
            prev = row;
        }
        return prev[b.length];
    }
    function nameMatches(value, term) {
        const input = normalizeName(value);
        if (!input) return false;
        return [term[0], ...term[3]].some(value => {
            const expected = normalizeName(value);
            if (input === expected) return true;
            if (expected.length < 4 || input.length < 3) return false;
            if (editDistance(input, expected) <= (expected.length >= 8 ? 2 : 1)) return true;
            if (input.length !== expected.length) return false;
            for (let i = 0; i < input.length - 1; i++) {
                if (input.slice(0,i) + input[i+1] + input[i] + input.slice(i+2) === expected) return true;
            }
            return false;
        });
    }
    function termEnd(index) {
        return index === 0 ? 'heute' : String(terms[mode][index - 1][1]);
    }
    function configurePartyOptions() {
        const select = $('vqTermParty');
        select.replaceChildren(new Option('–', ''));
        if (!isTimeline()) return;
        const counts = {};
        for (const term of terms[mode]) {
            for (const key of term[4]) counts[key] = (counts[key] || 0) + 1;
        }
        const keys = Object.keys(counts).sort((a,b) => counts[b] - counts[a] || partyLabels[a].localeCompare(partyLabels[b], 'de'));
        for (const key of keys) select.add(new Option(partyLabels[key],key));
    }
    function showTermQuestion() {
        const index = answers.length;
        const number = terms[mode].length - index;
        $('vqPromptLabel').textContent = 'Frage ' + (index + 1) + ' · ' + number + '. ' + (mode === 'chancellors_v1' ? 'Kanzler/in' : 'Präsident');
        $('vqCountry').textContent = index === 0 ? 'Bis heute' : 'Bis ' + termEnd(index);
        $('vqTermForm').hidden = false;
        $('vqTermName').value = '';
        $('vqTermYear').value = '';
        $('vqTermParty').value = '';
        $('vqReveal').hidden = false;
        $('vqReveal').disabled = false;
        $('vqNext').hidden = true;
        $('vqTermName').focus();
    }
    function submitTerm(skipped = false) {
        if (!active || !isTimeline()) return;
        const index = answers.length;
        const term = terms[mode][index];
        if (!term) return;
        const name = skipped ? '' : $('vqTermName').value.trim();
        const yearText = skipped ? '' : $('vqTermYear').value.trim();
        const party = skipped ? '' : $('vqTermParty').value;
        if (!skipped && !name && !yearText && !party) {
            feedback('Name, Startjahr oder Partei eingeben.', 'bad');
            return;
        }
        if (yearText && !/^[0-9]{4}$/.test(yearText)) return;
        const year = yearText ? Number(yearText) : 0;
        const nameCorrect = !skipped && nameMatches(name, term);
        const yearCorrect = !skipped && (year === term[1] || year === term[2]);
        const partyCorrect = !skipped && term[4].includes(party);
        answers.push({index, name, year, party, skipped, nameCorrect, yearCorrect, partyCorrect});
        const tr = document.createElement('tr');
        const range = term[1] + ' – ' + termEnd(index);
        const yearNote = term[1] !== term[2] ? ' (Wahl ' + term[2] + ')' : '';
        const partyAnswer = term[4].map(key => partyLabels[key]).join(' / ');
        const cells = [
            [range, ''], [term[0], ''],
            [skipped ? '–' : nameCorrect ? '✓' : (name || '–') + ' ✗', skipped ? '' : nameCorrect ? 'vq-correct' : 'vq-incorrect'],
            [skipped ? '–' + yearNote : yearCorrect ? '✓' + yearNote : (year || '–') + ' ✗' + yearNote,
                skipped ? '' : yearCorrect ? 'vq-correct' : 'vq-incorrect'],
            [skipped ? partyAnswer : partyCorrect ? '✓ ' + partyAnswer : '✗ ' + partyAnswer + (party ? ' (' + partyLabels[party] + ')' : ''),
                skipped ? '' : partyCorrect ? 'vq-correct' : 'vq-incorrect']
        ];
        cells.forEach(([value, className]) => {
            const td = document.createElement('td');
            td.textContent = value;
            td.className = className;
            tr.append(td);
        });
        $('vqTermBody').append(tr);
        $('vqTermTable').hidden = false;
        $('vqTermTable').scrollTop = $('vqTermTable').scrollHeight;
        feedback(skipped ? 'Lösung: ' + term[0] : (Number(nameCorrect) + Number(yearCorrect) + Number(partyCorrect)) + '/3 Punkte · ' + term[0],
            skipped ? '' : nameCorrect && yearCorrect && partyCorrect ? 'good' : 'bad');
        updateStats();
        if (answers.length === order.length) finish();
        else showQuestion();
    }
    $('vqTermForm').addEventListener('submit', event => { event.preventDefault(); submitTerm(); });

    function unlockRound() {
        $('vqStart').disabled = !isTimeline() && !mapReady;
        $('vqScope').disabled = false;
        $('vqMode').disabled = false;
    }
    async function saveResult() {
        if (!pendingSave || saving) return;
        saving = true;
        $('vqRetry').hidden = true;
        $('vqSaveStatus').className = 'vq-muted';
        $('vqSaveStatus').textContent = 'Wird gespeichert …';
        const url = new URL(location.href);
        url.search = '';
        url.hash = '';
        try {
            const response = await fetch(url, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'save', csrf, ...pendingSave})
            });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.error || 'Speichern fehlgeschlagen.');
            pendingSave = null;
            $('vqSaveStatus').textContent = 'Ergebnis gespeichert.';
            historyByMode[mode] = data.history || [];
            historyError = false;
            renderHistory();
            unlockRound();
        } catch (error) {
            $('vqSaveStatus').className = 'vq-err';
            $('vqSaveStatus').textContent = (error.message || 'Speichern fehlgeschlagen.') + ' Bitte erneut versuchen.';
            $('vqRetry').hidden = false;
        } finally {
            saving = false;
        }
    }
    function finish() {
        if (!active) return;
        updateTimer();
        active = false; revealing = false; wrongCode = null; flashId++;
        stopHint(); hideQuestionSymbol(); $('vqCursorQuestion').hidden = true;
        // Eine absichtlich beendete Teilrunde bewertet nur bearbeitete Fragen.
        currentWrong = 0;
        $('vqReveal').hidden = false;
        $('vqReveal').disabled = true;
        $('vqEnd').disabled = true;
        $('vqNext').hidden = true;
        $('vqTermForm').hidden = true;
        $('vqPromptLabel').textContent = 'Runde beendet';
        $('vqCountry').textContent = answers.length === order.length ? 'Abgeschlossen' : 'Teilrunde';
        updateStats();
        requestDraw();
        if (!answers.length) {
            unlockRound();
            feedback('Keine Antworten gespeichert.');
            return;
        }
        const s = roundStats();
        const points = s.first + (isTimeline() ? s.year + s.party : 0);
        const possible = answers.length * (isTimeline() ? 3 : 1);
        const percent = Math.round(points * 100 / possible);
        $('vqResult').hidden = false;
        $('vqResultTitle').textContent = answers.length === order.length ? 'Rundenergebnis' : 'Ergebnis der Teilrunde';
        $('vqResultText').textContent = isTimeline()
            ? points + ' / ' + possible + ' Punkte (' + percent + ' %) · ' + s.first + ' Namen · ' + s.year + ' Startjahre · ' + s.party + ' Parteien · ' + timeText(elapsed)
            : s.first + ' von ' + answers.length + ' richtig (' + percent + ' %) · ' +
            s.wrong + ' Fehler · ' + s.skipped + (s.skipped === 1 ? ' Lösung gezeigt · ' : ' Lösungen gezeigt · ') + timeText(elapsed);
        feedback('');
        pendingSave = {quiz: mode, run_id: runId, scope: selectionScope, duration_seconds: Math.min(elapsed, 604800), answers: [...answers]};
        saveResult();
    }

    const historyDialog = $('vqHistoryDialog');
    $('vqHistoryOpen').addEventListener('click', () => {
        if (!historyDialog.open) historyDialog.showModal();
    });
    $('vqHistoryClose').addEventListener('click', () => historyDialog.close());
    historyDialog.addEventListener('click', event => {
        if (event.target !== historyDialog) return;
        const rect = historyDialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right
            || event.clientY < rect.top || event.clientY > rect.bottom) {
            historyDialog.close();
        }
    });

    $('vqStart').addEventListener('click', start);
    $('vqReveal').addEventListener('click', reveal);
    $('vqNext').addEventListener('click', next);
    $('vqEnd').addEventListener('click', finish);
    $('vqRetry').addEventListener('click', saveResult);
    function resetMode() {
        if (active || pendingSave || saving) return;
        mode = $('vqMode').value;
        stopHint(); hideQuestionSymbol(); clearMapNote(); $('vqCursorQuestion').hidden = true;
        cursorAllowed = false;
        if (mode === 'capitals_v1') fetchCitySymbols();
        const timeline = isTimeline();
        $('vokabelApp').dataset.timeline = String(timeline);
        ['vqScope', 'vqViews', 'vqMapBox', 'vqLegend'].forEach(id => { $(id).hidden = timeline; });
        $('vqTimeline').hidden = !timeline;
        $('vqTermForm').hidden = true;
        $('vqTermTable').hidden = true;
        $('vqTermBody').replaceChildren();
        $('vqNext').hidden = true;
        $('vqReveal').hidden = false;
        $('vqReveal').disabled = true;
        $('vqEnd').disabled = true;
        $('vqFirstLabel').textContent = timeline ? 'Name' : 'Richtig';
        $('vqWrongLabel').textContent = timeline ? 'Startjahr' : 'Fehler';
        $('vqPointStat').hidden = !timeline;
        $('vqPartyStat').hidden = !timeline;
        configurePartyOptions();
        order = []; answers = []; results.clear();
        $('vqResult').hidden = true;
        elapsed = 0; currentWrong = 0;
        $('vqPromptLabel').textContent = idleLabel();
        $('vqCountry').textContent = '–';
        feedback('');
        unlockRound();
        if (!timeline) {
            questionMeasureKey = '';
            measureQuestionHeight();
            if (mapReady) { syncSize(); fitView($('vqScope').value); }
        }
        updateStats();
        renderHistory();
    }
    $('vqMode').addEventListener('change', resetMode);
    $('vqScope').addEventListener('change', resetMode);
    window.addEventListener('beforeunload', event => {
        if (active || pendingSave) { event.preventDefault(); event.returnValue = ''; }
    });
    resetMode();
    syncSize();
    loadMap();
})();
</script>
</body>
</html>
