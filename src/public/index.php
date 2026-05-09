<?php

require_once __DIR__ . '/../vendor/autoload.php';

$host = getenv('DB_HOST') ?: 'db';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'auction_app';
$user = getenv('DB_USER') ?: 'app_user';
$password = getenv('DB_PASSWORD') ?: 'app_password';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$route = $_GET['route'] ?? '/';

function render($template, $data = []) {
    extract($data);
    $templateFile = __DIR__ . '/../views/' . $template . '.php';
    if (file_exists($templateFile)) {
        include $templateFile;
    } else {
        echo "Template not found: $template";
    }
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

if ($route === '/' || $route === '') {
    $stmt = $pdo->query("SELECT * FROM auctions ORDER BY ends_at ASC");
    $auctions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    include __DIR__ . '/../views/layout.php';
}
elseif ($route === 'api/auctions') {
    $stmt = $pdo->query("SELECT * FROM auctions ORDER BY ends_at ASC");
    $auctions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    jsonResponse($auctions);
}
elseif ($route === 'api/auctions/refresh' && isset($_SERVER['HX_REQUEST'])) {
    $stmt = $pdo->query("SELECT * FROM auctions ORDER BY ends_at ASC");
    $auctions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($auctions as $auction): ?>
        <div class="auction-card" id="auction-<?= $auction['id'] ?>">
            <h3><?= htmlspecialchars($auction['title']) ?></h3>
            <p><?= htmlspecialchars($auction['description']) ?></p>
            <p class="price">Current: $<?= number_format($auction['current_price'], 2) ?></p>
            <p class="timer" data-ends="<?= $auction['ends_at'] ?>">Loading...</p>
            <button hx-post="/api/bid/<?= $auction['id'] ?>"
                    hx-vals='{"amount": "10"}'
                    hx-target="#auction-<?= $auction['id'] ?>"
                    hx-swap="outerHTML">
                Bid +$10
            </button>
        </div>
    <?php endforeach;
    exit;
}
elseif (preg_match('#^api/bid/(\d+)$#', $route, $matches) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $auctionId = $matches[1];
    $bidAmount = $_POST['amount'] ?? 10;

    $stmt = $pdo->prepare("SELECT * FROM auctions WHERE id = ?");
    $stmt->execute([$auctionId]);
    $auction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$auction) {
        jsonResponse(['error' => 'Auction not found'], 404);
    }

    $newPrice = $auction['current_price'] + $bidAmount;
    $update = $pdo->prepare("UPDATE auctions SET current_price = ? WHERE id = ?");
    $update->execute([$newPrice, $auctionId]);

    if (isset($_SERVER['HX_REQUEST'])) {
        $stmt = $pdo->prepare("SELECT * FROM auctions WHERE id = ?");
        $stmt->execute([$auctionId]);
        $auction = $stmt->fetch(PDO::FETCH_ASSOC); ?>
        <div class="auction-card" id="auction-<?= $auction['id'] ?>">
            <h3><?= htmlspecialchars($auction['title']) ?></h3>
            <p><?= htmlspecialchars($auction['description']) ?></p>
            <p class="price">Current: $<?= number_format($auction['current_price'], 2) ?></p>
            <p class="timer" data-ends="<?= $auction['ends_at'] ?>">Loading...</p>
            <button hx-post="/api/bid/<?= $auction['id'] ?>"
                    hx-vals='{"amount": "10"}'
                    hx-target="#auction-<?= $auction['id'] ?>"
                    hx-swap="outerHTML">
                Bid +$10
            </button>
        </div>
        <?php exit;
    }

    jsonResponse(['success' => true, 'new_price' => $newPrice]);
}
else {
    http_response_code(404);
    echo "404 - Not Found";
}