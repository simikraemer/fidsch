<?php
// navbar.php  (nur Session/Auth + Menü; KEIN Doctype/Head/Body)

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ===== IP-Whitelist: UI-Auth ohne 401 erzwingen =====
$authMode = $_SESSION['auth_mode'] ?? 'guest';
$isAuthed = !empty($_SESSION['is_authed']);

if (!$isAuthed) {
    $config_path = '/work/credentials.json';
    $cfg = is_readable($config_path) ? json_decode(file_get_contents($config_path), true) : [];
    $webpw = $cfg['webpw'] ?? [];
    $allowed_ips = $webpw['allowed_ips'] ?? [];
    $allowed_subnets = $webpw['allowed_subnet'] ?? [];

    if (!is_array($allowed_ips)) {
        $allowed_ips = [];
    }

    if (is_string($allowed_subnets) && $allowed_subnets !== '') {
        $allowed_subnets = [$allowed_subnets];
    } elseif (!is_array($allowed_subnets)) {
        $allowed_subnets = [];
    }

    $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';

    $ip_in_subnet = static function (string $ip, string $cidr): bool {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        if (strpos($cidr, '/') === false) {
            return false;
        }

        [$subnet_ip, $mask_bits_raw] = explode('/', $cidr, 2);

        if (!filter_var($subnet_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        if ($mask_bits_raw === '' || !ctype_digit($mask_bits_raw)) {
            return false;
        }

        $mask_bits = (int)$mask_bits_raw;

        if ($mask_bits < 0 || $mask_bits > 32) {
            return false;
        }

        $ip_dec = ip2long($ip);
        $subnet_dec = ip2long($subnet_ip);

        if ($ip_dec === false || $subnet_dec === false) {
            return false;
        }

        if ($mask_bits === 0) {
            return true;
        }

        $mask = -1 << (32 - $mask_bits);
        return (($ip_dec & $mask) === ($subnet_dec & $mask));
    };

    $isAllowedIp = in_array($client_ip, $allowed_ips, true);
    $isAllowedSubnet = false;

    foreach ($allowed_subnets as $subnet) {
        if (is_string($subnet) && $subnet !== '' && $ip_in_subnet($client_ip, $subnet)) {
            $isAllowedSubnet = true;
            break;
        }
    }

    if ($isAllowedIp || $isAllowedSubnet) {
        $isAuthed = true;
        $authMode = 'ip';
        $_SESSION['is_authed'] = true;
        $_SESSION['auth_mode'] = 'ip';
    }
}

$spotifyTokenNeedsAttention = false;
$rwthJobsNewCount = 0;

if ($isAuthed) {
    $spotifyBadgeCacheTtl = 1800; // 30 Minuten
    $spotifyBadgeCheckedAt = (int)($_SESSION['nav_spotify_token_badge_checked_at'] ?? 0);

    if (
        isset($_SESSION['nav_spotify_token_badge_value']) &&
        $spotifyBadgeCheckedAt > 0 &&
        (time() - $spotifyBadgeCheckedAt) < $spotifyBadgeCacheTtl
    ) {
        $spotifyTokenNeedsAttention = (bool)$_SESSION['nav_spotify_token_badge_value'];
    } else {
        try {
            if (
                (!isset($checkconn) || !($checkconn instanceof mysqli)) &&
                (!isset($conn) || !($conn instanceof mysqli))
            ) {
                require_once __DIR__ . '/db.php';
            }

            $navDb = null;

            if (isset($checkconn) && $checkconn instanceof mysqli) {
                $navDb = $checkconn;
            } elseif (isset($conn) && $conn instanceof mysqli) {
                $navDb = $conn;
            }

            if ($navDb instanceof mysqli) {
                $appKey = 'spotify_monthly_top50';

                $stmt = $navDb->prepare("
                    SELECT
                        CASE
                            WHEN reauth_required = 1 THEN 1
                            WHEN refresh_token_expires_at IS NOT NULL
                             AND refresh_token_expires_at <= DATE_ADD(NOW(), INTERVAL 14 DAY)
                            THEN 1
                            ELSE 0
                        END AS needs_attention
                    FROM spotify_token_state
                    WHERE app_key = ?
                    LIMIT 1
                ");
                $stmt->bind_param('s', $appKey);
                $stmt->execute();

                $row = $stmt->get_result()->fetch_assoc();
                $spotifyTokenNeedsAttention = !empty($row['needs_attention']);
            }
        } catch (Throwable $e) {
            $spotifyTokenNeedsAttention = false;
        }

        $_SESSION['nav_spotify_token_badge_checked_at'] = time();
        $_SESSION['nav_spotify_token_badge_value'] = $spotifyTokenNeedsAttention ? 1 : 0;
    }
}


// ===== RWTH Jobs: Counter erst ab 01.12.2026 =====
// Der eigentliche Fetch läuft extern per Cron und darf keinen Seitenaufruf blockieren.
// Vor dem 01.12.2026 wird die RWTH-Count-Abfrage komplett übersprungen.
$rwthJobsCounterEnabled =
    (new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin')))->format('Y-m-d') >= '2026-12-01';

if ($isAuthed && $rwthJobsCounterEnabled) {
    try {
        if (!isset($checkconn) || !($checkconn instanceof mysqli)) {
            require_once __DIR__ . '/db.php';
        }

        if (isset($checkconn) && $checkconn instanceof mysqli) {
            $checkconn->set_charset('utf8mb4');

            $todayRwthJobs = (new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin')))->format('Y-m-d');
            $stmtRwthJobs = $checkconn->prepare("
                SELECT COUNT(*) AS c
                FROM rwth_jobs j
                LEFT JOIN rwth_jobs_sync s ON s.id = 1
                WHERE j.status = 'new'
                  AND (j.deadline_at IS NULL OR j.deadline_at >= ?)
                  AND (
                        s.last_success_at IS NULL
                        OR DATE(j.last_seen_at) = DATE(s.last_success_at)
                      )
            ");
            if ($stmtRwthJobs) {
                $stmtRwthJobs->bind_param('s', $todayRwthJobs);
                $stmtRwthJobs->execute();
                $row = $stmtRwthJobs->get_result()->fetch_assoc();
                $rwthJobsNewCount = max(0, (int)($row['c'] ?? 0));
                $stmtRwthJobs->close();
            }
        }
    } catch (Throwable $e) {
        // Navbar darf bei DB-Problemen nie die restliche Seite kaputtmachen.
        $rwthJobsNewCount = 0;
        error_log('RWTH jobs navbar badge: ' . $e->getMessage());
    }
}

?>
<nav class="navbar" data-auth="<?= htmlspecialchars($authMode, ENT_QUOTES) ?>">
    <ul class="nav-links">
        <!-- Start -->
        <li class="nav-item">
            <a href="/"><img src="/img/odal.png" alt="Start" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"></a>
        </li>

        <div class="nav-divider"></div>

        <?php if ($isAuthed): ?>

            <!-- Fit -->
            <li class="nav-item has-submenu">
                <a href="/fit/start"><img src="/img/diet.png" alt="Fit" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"></a>
                <ul class="submenu">
                    <li><a href="/fit/stats"><img src="/img/graph.png" alt="Übersicht" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Übersicht</span></a></li>
                    <li><a href="/fit/kalorien"><img src="/img/burger.png" alt="Kalorien" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Kalorien</span></a></li>
                    <li><a href="/fit/gym"><img src="/img/hantel.png" alt="Gym" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Gym</span></a></li>
                    <!-- <li><a href="/fit/training"><img src="/img/cardio.png" alt="Training" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Training</span></a></li> -->
                    <li><a href="/fit/food"><img src="/img/table.png" alt="Food Dashboard" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Verteilung</span></a></li>
                    <li><a href="/fit/gewicht"><img src="/img/waage.png" alt="Gewicht" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Gewicht</span></a></li>
                    <li><a href="/fit/kalorien_data"><img src="/img/db.png" alt="Kalorien" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Kal-DB</span></a></li>
                    <li><a href="/fit/pizza"><img src="/img/pizza.png" alt="Pizza" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Pizza-Rechner</span></a></li>
                </ul>
            </li>

            <!-- Biz -->
            <li class="nav-item has-submenu">
                <a href="/biz/start"><img src="/img/biz.png" alt="Biz" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"></a>
                <ul class="submenu">
                    <li><a href="/biz/stats"><img src="/img/graph.png" alt="Übersicht" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Übersicht</span></a></li>
                    <li><a href="/biz/data"><img src="/img/table.png" alt="Daten" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Daten</span></a></li>
                    <li><a href="/biz/insert"><img src="/img/upload.png" alt="Hochladen" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Hochladen</span></a></li>
                    <li><a href="/biz/kategorien"><img src="/img/db.png" alt="Kategorien" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Kategorien</span></a></li>
                    <li><a href="/biz/konten"><img src="/img/bank.png" alt="Hochladen" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Konten</span></a></li>
                    <li><a href="/biz/postbsc"><img src="/img/plan.png" alt="Hochladen" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Post Bachelor</span></a></li>
                </ul>
            </li>

            <!-- Blog -->
            <!-- <li class="nav-item has-submenu">
                <a href="/blog/new">
                    <img src="/img/blog.png" alt="Blog" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                </a>
                <ul class="submenu">
                    <li>
                        <a href="/blog/new">
                            <img src="/img/upload.png" alt="Neuer Beitrag" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                            <span class="submenu-text">Neuer Beitrag</span>
                        </a>
                    </li>
                    <li>
                        <a href="/blog/manage">
                            <img src="/img/graph.png" alt="Beiträge verwalten" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                            <span class="submenu-text">Beiträge verwalten</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://fidsch.de">
                            <img src="/img/link.png" alt="Blog" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                            <span class="submenu-text">Zum Blog</span>
                        </a>
                    </li>
                </ul>
            </li> -->

            <!-- Sci -->
            <li class="nav-item has-submenu">
                <a href="/sci/start">
                    <img src="/img/uni.png" alt="Sci" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                </a>
                <ul class="submenu">
                    <li><a href="/sci/lerntime"><img src="/img/graph.png" alt="Übersicht" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Übersicht</span></a></li>
                    <li><a href="/sci/kartei"><img src="/img/kartei.png" alt="Übersicht" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Kartei</span></a></li>
                    <li><a href="/sci/vokabel"><img src="/img/region.png" alt="Vokabel" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Vokabel</span></a></li>
                    <!-- <li><a href="/sci/anki"><img src="/img/anki.png" alt="Übersicht" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Anki</span></a></li> -->
                    <li><a href="/sci/plan"><img src="/img/plan.png" alt="Übersicht" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Studienplan</span></a></li>
                    <li><a href="/sci/yolo"><img src="/img/graph.png" alt="YOLO-Auswertung" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">YOLO</span></a></li>
                </ul>
            </li>

            <!-- Check -->
            <li class="nav-item has-submenu">
                <a
                    href="/check/start"
                    <?= $rwthJobsNewCount > 0
                        ? 'title="' . $rwthJobsNewCount . ' ungeprüfte RWTH-Stellen"'
                        : ($spotifyTokenNeedsAttention ? 'title="Spotify-Token benötigt Aufmerksamkeit"' : '') ?>
                >
                    <span class="nav-icon-badge-wrap">
                        <img src="/img/glocke.png" alt="Check" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                        <?php if ($rwthJobsNewCount > 0): ?>
                            <span class="nav-alert-badge js-rwth-jobs-badge"><?= min(99, $rwthJobsNewCount) ?></span>
                        <?php endif; ?>
                        <?php if ($spotifyTokenNeedsAttention): ?>
                            <span class="nav-alert-badge js-check-spotify-fallback<?= $rwthJobsNewCount > 0 ? ' hidden' : '' ?>">!</span>
                        <?php endif; ?>
                    </span>
                </a>
                <ul class="submenu">
                    <li>
                        <a href="/check/todo">
                            <img src="/img/todo.png" alt="ToDo" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                            <span class="submenu-text">ToDo</span>
                        </a>
                    </li>
                    <li>
                        <a href="/check/rwthjobs">
                            <span class="nav-icon-badge-wrap">
                                <img src="/img/uni.png" alt="RWTH Jobs" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                                <?php if ($rwthJobsNewCount > 0): ?>
                                    <span class="nav-alert-badge js-rwth-jobs-badge"><?= min(99, $rwthJobsNewCount) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="submenu-text">RWTH Jobs</span>
                        </a>
                    </li>
                    <li>
                        <a href="/check/spotify">
                            <span class="nav-icon-badge-wrap">
                                <img src="/img/spotify.png" alt="Spotify Token" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                                <?php if ($spotifyTokenNeedsAttention): ?>
                                    <span class="nav-alert-badge">!</span>
                                <?php endif; ?>
                            </span>
                            <span class="submenu-text">Spotify Token</span>
                        </a>
                    </li>
                </ul>
            </li>

            

            <!-- PHAN -->
            <li class="nav-item has-submenu">
                <a href="/phan/alben">
                    <img
                        src="/img/sonne.png"
                        alt="PHAN"
                        class="nav-icon"
                        loading="eager"
                        decoding="sync"
                        fetchpriority="high"
                    >
                </a>

                <ul class="submenu">
                    <li>
                        <a href="/phan/stories">
                            <img
                                src="/img/blog.png"
                                alt="Stories"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Storys</span>
                        </a>
                    </li>

                    <li>
                        <a href="/phan/chars">
                            <img
                                src="/img/char.png"
                                alt="Charaktere"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Charaktere</span>
                        </a>
                    </li>

                    <li>
                        <a href="/phan/regions">
                            <img
                                src="/img/region.png"
                                alt="Regionen"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Regionen</span>
                        </a>
                    </li>
                    <li>
                        <a href="/phan/relations">                            
                            <img
                                src="/img/relation.png"
                                alt="Relations"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Beziehungen</span>
                        </a>
                    </li>
                    <li>
                        <a href="/phan/factions">
                            <img
                                src="/img/factions.png"
                                alt="Fraktionen"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">
                                Fraktionen
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="/phan/alben">
                            <img
                                src="/img/vinyl.png"
                                alt="Alben"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">
                                Alben
                            </span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- Tools -->
            <li class="nav-item has-submenu">
                <a href="/tools/files"><img src="/img/tool.png" alt="Tool" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"></a>
                <ul class="submenu">       
                    <li><a href="/tools/files"><img src="/img/upload.png" alt="Files" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Files</span></a></li>
                    <li><a href="/tools/log"><img src="/img/log.png" alt="MAC" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Login-Logs</span></a></li>
                    <li><a href="/tools/pdfmerge"><img src="/img/merge.png" alt="MERGER" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">PDF-Merger</span></a></li>
                    <li><a href="/tools/timer"><img src="/img/timer.png" alt="TIMER" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Timer</span></a></li>
                    <li><a href="/tools/mac"><img src="/img/mac.png" alt="MAC" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">MAC-Konverter</span></a></li>
                    <li><a href="/tools/path"><img src="/img/path.png" alt="Path" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Path-Konverter</span></a></li>
                    <li><a href="/tools/bit"><img src="/img/bit.png" alt="Bit" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Bit-Konverter</span></a></li>
                    <li><a href="/tools/unixtime"><img src="/img/hourglass.png" alt="Unixtime" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">Unixtime-Konverter</span></a></li>
                    <li><a href="/tools/ips"><img src="/img/network.png" alt="IPv4" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high"><span class="submenu-text">IPv4-Konverter</span></a></li>
                </ul>
            </li>

            <div class="nav-divider"></div>

            <!-- Externe Dienste -->
            <li class="nav-item has-submenu">
                <a
                    href="https://audiobookshelf.fidsch.de/"
                    target="_blank"
                    rel="noopener"
                >
                    <img
                        src="/img/link.png"
                        alt="Externe Dienste"
                        class="nav-icon"
                        loading="eager"
                        decoding="sync"
                        fetchpriority="high"
                    >
                </a>

                <ul class="submenu">
                    <li>
                        <a
                            href="https://wiki.fidsch.de/"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                src="/img/wiki.png"
                                alt="wiki"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Wiki</span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="https://audiobookshelf.fidsch.de/"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                src="/img/audiobook.png"
                                alt="Audiobookshelf"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Hörbuch</span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="https://navidrome.fidsch.de/"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                src="/img/vinyl.png"
                                alt="Navidrome"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Musik</span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="https://9.fidsch.de/photoprism/"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                src="/img/image.png"
                                alt="PhotoPrism"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Fotos</span>
                        </a>
                    </li>

                    <li>
                        <a
                            href="https://vault.fidsch.de"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                src="/img/tresor.png"
                                alt="Vault"
                                class="nav-icon"
                                loading="eager"
                                decoding="sync"
                                fetchpriority="high"
                            >
                            <span class="submenu-text">Vault</span>
                        </a>
                    </li>
                </ul>
            </li>
            
        <?php else: ?>
            <!-- Not authed: show clickable "dots" login button -->
            <li class="nav-item">
                <a href="?login=1" title="Login">
                    <img src="/img/dots.png" alt="Login" class="nav-icon" loading="eager" decoding="sync" fetchpriority="high">
                </a>
            </li>
        <?php endif; ?>
    </ul>
</nav>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const navbar = document.querySelector('.navbar');
  const items = Array.from(document.querySelectorAll('.nav-item.has-submenu'));
  const mobileNav = window.matchMedia('(max-width: 650px)');
  let r1, r2;

  const pulseInstantClose = () => {
    if (!navbar) return;
    navbar.classList.add('submenu-switch');
    cancelAnimationFrame(r1);
    cancelAnimationFrame(r2);
    r1 = requestAnimationFrame(() => {
      r2 = requestAnimationFrame(() => {
        navbar.classList.remove('submenu-switch');
      });
    });
  };

  const closeMobileSubmenus = (except = null) => {
    items.forEach(item => {
      if (item !== except) {
        item.classList.remove('submenu-open');
      }
    });
  };

  items.forEach(item => {
    // Desktop bleibt unverändert: Hover steuert weiterhin das Untermenü.
    item.addEventListener('mouseenter', pulseInstantClose);

    const trigger = item.querySelector(':scope > a');
    if (!trigger) return;

    trigger.addEventListener('click', event => {
      if (!mobileNav.matches) return;

      // Auf Smartphones ist das Haupticon ausschließlich der Menü-Trigger.
      // Der hinterlegte href wird dort bewusst NICHT aufgerufen.
      event.preventDefault();
      event.stopPropagation();

      const shouldOpen = !item.classList.contains('submenu-open');
      closeMobileSubmenus(item);
      item.classList.toggle('submenu-open', shouldOpen);
    });
  });

  document.addEventListener('click', event => {
    if (!mobileNav.matches || !navbar) return;
    if (!navbar.contains(event.target)) {
      closeMobileSubmenus();
    }
  });

  mobileNav.addEventListener('change', event => {
    if (!event.matches) {
      closeMobileSubmenus();
    }
  });
});
</script>
