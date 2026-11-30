<?php

declare(strict_types=1);
// session_destroy();
ob_start();
session_start();

require_once __DIR__ . '/src/AllSrc.php';
require_once __DIR__ . '/src/format.php';

use cookies\ClickPower;
use user\SaveFile;
use shop\Registry;

function jsonResponse(array $data, int $code = 200): void
{
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Actuele prijzen van alle winkelitems (verdubbelaar wordt duurder).
 */
function winkelKosten(Registry $shop): array
{
    $kosten = [];

    foreach ($shop->alle() as $item) {
        $kosten[$item->getNaam()] = $item->getKost();
    }

    return $kosten;
}

$SaveFile   = new SaveFile();
$ClickPower = new ClickPower($SaveFile);
$Shop       = new Registry();

// Passieve inkomsten syncen op basis van verstreken tijd
// $ClickPower->syncTime();

$action = $_POST['action'] ?? '';

// -------- AJAX: click --------
if ($action === 'click') {
    $ClickPower->cookieClick();
    jsonResponse([
        'amount'     => $SaveFile->getAmount(),
        'clickPower' => $ClickPower->getAmount(),
        'perSecond'  => $ClickPower->getPerSecond(),
        'costs'      => winkelKosten($Shop),
    ]);
}

// -------- AJAX: tick (elke seconde, voor live UI) --------
if ($action === 'tick') {
    $SaveFile->addAmount($ClickPower->getPerSecond());
    jsonResponse([
        'amount'     => $SaveFile->getAmount(),
        'clickPower' => $ClickPower->getAmount(),
        'perSecond'  => $ClickPower->getPerSecond(),
        'costs'      => winkelKosten($Shop),
    ]);
}

// -------- AJAX: buy --------
if ($action === 'buy') {
    $naam = $_POST['name'] ?? '';
    $item = $Shop->vind($naam);

    if ($item === null) {
        jsonResponse(['error' => 'Onbekend item'], 400);
    }

    if (!$SaveFile->kanBetalen($item->getKost())) {
        jsonResponse([
            'error'  => 'Te weinig cookies',
            'amount' => $SaveFile->getAmount(),
        ], 400);
    }

    $SaveFile->subtractAmount($item->getKost());
    $item->pasToe($ClickPower, $SaveFile);

    jsonResponse([
        'ok'         => true,
        'amount'     => $SaveFile->getAmount(),
        'clickPower' => $ClickPower->getAmount(),
        'perSecond'  => $ClickPower->getPerSecond(),
        'costs'      => winkelKosten($Shop),
    ]);
}
// -------- AJAX: golden (gratis random item) --------
if ($action === 'golden') {
    $item = $Shop->random();

    if ($item === null) {
        jsonResponse(['error' => 'Geen items beschikbaar'], 500);
    }

    // BELANGRIJK: geen kost aftrekken — het is een gratis reward
    $item->pasToe($ClickPower, $SaveFile);

    jsonResponse([
        'ok'         => true,
        'won'        => $item->getNaam(),
        'amount'     => $SaveFile->getAmount(),
        'clickPower' => $ClickPower->getAmount(),
        'perSecond'  => $ClickPower->getPerSecond(),
        'costs'      => winkelKosten($Shop),
    ]);
}

// -------- Page render --------
while (ob_get_level() > 0) ob_end_clean();

$items = $Shop->alle();
?>
<!doctype html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <title>Cookie Clicker</title>
    <link rel="stylesheet" href="public/style.css?v=<?= filemtime(__DIR__ . '/public/style.css') ?>">
</head>

<body>

    <h1>🍪 Cookie Clicker</h1>

    <div class="stats">
        <p>Cookies: <strong id="amount"><?= htmlspecialchars(formatteerGetal($SaveFile->getAmount())) ?></strong></p>
        <p>Per klik: <strong id="clickPower"><?= htmlspecialchars(formatteerGetal($ClickPower->getAmount())) ?></strong></p>
        <p>Per seconde: <strong id="perSecond"><?= htmlspecialchars(formatteerGetal($ClickPower->getPerSecond())) ?></strong></p>
    </div>

    <p id="status" aria-live="polite"></p>

    <button id="cookieClick" class="click-btn">🍪 Klik op de cookie</button>

    <h2>Winkel</h2>
    <div class="shop">
        <?php foreach ($items as $item): ?>
            <button class="buy" data-item="<?= htmlspecialchars($item->getNaam()) ?>">
                <?= htmlspecialchars($item->getNaam()) ?> — <?= htmlspecialchars(formatteerGetal($item->getKost())) ?> 🍪
            </button>
        <?php endforeach; ?>
    </div>
    <script src="public/golden-cookie.js"></script>
    <script src="public/app.js"></script>

</body>

</html>