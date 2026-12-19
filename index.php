<?php
// index.php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Expliziter Login über den Navbar-Button.
// Muss vor jeglicher HTML-Ausgabe verarbeitet werden, damit 401,
// WWW-Authenticate, 429 und Redirect-Header sicher gesetzt werden können.
if (isset($_GET['login']) && $_GET['login'] === '1') {
    require_once __DIR__ . '/auth.php';

    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    header('Location: ' . ($uri ?: '/'), true, 303);
    exit;
}

$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

// --- Routing-Tabellen ---
$routesFit = [
    'start'         => 'Start.php',          // /fit/ → Start.php
    'stats'         => 'Start.php',
    'kalorien'      => 'Kalorien_New.php',
    'kalorien_data' => 'Kalorien_Data.php',
    'gewicht'       => 'Gewicht_New.php',
    'pizza'         => 'Pizza.php',
    'training'      => 'Training_New.php',
    'gym'           => 'Gym.php',
    'food'          => 'FoodDashboard.php',
];

$routesBiz = [
    'start'  => 'Start.php',
    'stats'  => 'Start.php',
    'data'   => 'Data.php',
    'insert' => 'Insert.php',
    'kategorien' => 'Kategorien.php',
    'konten' => 'Konten.php',
    'postbsc' => 'PostBachelor.php',
];

$routesBlog = [
    'new'    => 'New.php',
    'manage' => 'Manage.php',
];

$routesSci = [
    'start'       => 'Lerntime.php',
    'fragen'      => 'Fragen.php',
    'kartei'      => 'Kartei.php',
    'data'        => 'Data.php',
    'insert'      => 'Insert.php',
    'lerntime'    => 'Lerntime.php',
    'plan'        => 'LifePrivate.php',
    'studienplan' => 'LifePublic.php',
    'yolo'        => 'YOLO.php',
    'anki'        => 'Anki.php',
    'vokabel'     => 'Vokabel.php',
];

$routesCheck = [
    'start'    => 'ToDo.php',
    'todo'     => 'ToDo.php',
    'spotify'  => 'SpotifyToken.php',
    'rwthjobs' => 'RWTHjobs.php',
];

$routesTool = [
    'mac'      => 'MAC.php',
    'path'     => 'PATH.php',
    'bit'      => 'BYTES.php',
    'ips'      => 'IPS.php',
    'unixtime' => 'UNIXTIME.php',
    'log'      => 'LoginLogs.php',
    'timer'    => 'TIMER.php',
    'pdfmerge' => 'PDFMERGE.php',
    'files'    => 'Files.php',
];

$routesPhan = [
    'chars'     => 'Chars.php',
    'regions'   => 'Regions.php',
    'factions'  => 'Fraktion.php',
    'relations' => 'Relations.php',
    'stories'   => 'Stories.php',
    'alben'     => 'Alben.php',
];

// --- Sonderfall: öffentliche Pretty-URL ohne /sci/ ---
if ($path === 'studienplan') {
    require __DIR__ . '/sci/LifePublic.php';

// --- Routing-Logik ---
} elseif (str_starts_with($path, 'fit')) {
    $slug = trim(preg_replace('#^fit/?#', '', $path), '/');
    if ($slug === '') {
        $slug = 'start';
    }

    if (array_key_exists($slug, $routesFit)) {
        require __DIR__ . '/fit/' . $routesFit[$slug];
    } else {
        http_response_code(404);
        echo "Seite nicht gefunden.";
    }

} elseif (str_starts_with($path, 'biz')) {
    $slug = trim(preg_replace('#^biz/?#', '', $path), '/');
    if ($slug === '') {
        $slug = 'start';
    }

    if (array_key_exists($slug, $routesBiz)) {
        require __DIR__ . '/biz/' . $routesBiz[$slug];
    } else {
        http_response_code(404);
        echo "Seite nicht gefunden.";
    }

} elseif (str_starts_with($path, 'sci')) {
    $slug = trim(preg_replace('#^sci/?#', '', $path), '/');
    if ($slug === '') {
        $slug = 'start';
    }

    if (array_key_exists($slug, $routesSci)) {
        require __DIR__ . '/sci/' . $routesSci[$slug];
    } else {
        http_response_code(404);
        echo "Seite nicht gefunden.";
    }
    
} elseif (str_starts_with($path, 'phan')) {
    $slug = trim(preg_replace('#^phan/?#', '', $path), '/');

    if ($slug === '') {
        $slug = 'chars';
    }

    if (array_key_exists($slug, $routesPhan)) {
        require __DIR__ . '/phan/' . $routesPhan[$slug];
    } else {
        http_response_code(404);
        echo "Seite nicht gefunden.";
    }

} elseif (str_starts_with($path, 'blog')) {
    $slug = trim(preg_replace('#^blog/?#', '', $path), '/');

    // /blog führt direkt zur Beitragsverwaltung
    if ($slug === '') {
        $slug = 'manage';
    }

    if (array_key_exists($slug, $routesBlog)) {
        require __DIR__ . '/blog/' . $routesBlog[$slug];
    } else {
        http_response_code(404);
        echo 'Seite nicht gefunden.';
    }

} elseif (str_starts_with($path, 'check')) {
    $slug = trim(preg_replace('#^check/?#', '', $path), '/');
    if ($slug === '') {
        $slug = 'start';
    }

    if (array_key_exists($slug, $routesCheck)) {
        require __DIR__ . '/check/' . $routesCheck[$slug];
    } else {
        http_response_code(404);
        echo "Seite nicht gefunden.";
    }

} elseif (str_starts_with($path, 'tools')) {
    $slug = trim(preg_replace('#^tools/?#', '', $path), '/');
    if ($slug === '') {
        http_response_code(404);
        echo "Seite nicht gefunden.";
    } elseif (array_key_exists($slug, $routesTool)) {
        require __DIR__ . '/tools/' . $routesTool[$slug];
    } else {
        http_response_code(404);
        echo "Seite nicht gefunden.";
    }

} elseif ($path === '' || $path === 'index.php') {
    $page_title = 'Fidsch';
    require_once __DIR__ . '/head.php';
    require_once __DIR__ . '/navbar.php';
    ?>
    <main class="container">
        <div style="text-align: center;">
            <h1 class="ueberschrift">Private Webseite</h1>

            <p>
                Diese Seite ist eine private, nicht-öffentliche Webanwendung und richtet sich ausschließlich an
                autorisierte Nutzer. Inhalte, Funktionen und Daten sind nicht für die allgemeine Nutzung bestimmt.
            </p>

            <p>
                Falls du hier gelandet bist, ohne Zugriff zu haben, kannst du diese Seite einfach schließen.
                Ein Login bzw. Zugriff ist nur für berechtigte Personen vorgesehen.
            </p>

            <p style="opacity: .8; font-size: .95rem; margin-top: 1rem;">
                Unautorisierte Zugriffsversuche werden protokolliert.
            </p>
        </div>
    </main>
    </body>
    </html>
    <?php

} else {
    http_response_code(404);
    echo "Seite nicht gefunden.";
}