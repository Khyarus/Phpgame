<?php
require __DIR__ . '/../vendor/autoload.php';
use Engine\Game;
use Storage\Db;
use Storage\DbStorage;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
$pdo = Db::get();

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

switch ($path) {
    case '/api/new-game':
        $body = json_decode(file_get_contents("php://input"), true);
        $seed = $body['seed'] ?? random_int(1000, 999999);
        $saveId = uniqid("save_", true);

        $storage = new DbStorage($pdo, $saveId);
        $game = new Game($storage, $saveId);
        $result = $game->newGame($seed);

        // ⚙️ Importante: salvar logo após criar o novo jogo
        $storage->save($result['full_state']);

        echo json_encode($result);
    break;

    case '/api/turn':
        $body = json_decode(file_get_contents("php://input"), true);
        $saveId = $body['save_id'] ?? null;

        if (!$saveId) {
            echo json_encode(["ok" => false, "error" => "missing_save_id"]);
            break;
        }

        $storage = new DbStorage($pdo, $saveId);
        $game = new Game($storage, $saveId);
        $result = $game->processTurn($body);

        echo json_encode($result);
        break;
    
    case '/api/list-saves':
        $stmt = $pdo->query("SELECT id, seed, state_version, updated_at FROM saves ORDER BY updated_at DESC LIMIT 20");
        $saves = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $saves[] = [
                "id" => $r["id"],
                "seed" => (int)$r["seed"],
                "version" => (int)$r["state_version"],
                "updated_at" => date("Y-m-d H:i:s", $r["updated_at"]),
            ];
        }
        echo json_encode(["ok" => true, "saves" => $saves]);
    break;

    case '/api/load-game':
        $body = json_decode(file_get_contents("php://input"), true);
        $saveId = $body["save_id"] ?? null;
        if (!$saveId) {
            echo json_encode(["ok" => false, "error" => "missing_save_id"]);
            break;
        }

        $storage = new \Storage\DbStorage($pdo, $saveId);
        $state = $storage->load();

        if (!$state) {
            echo json_encode(["ok" => false, "error" => "save_not_found"]);
            break;
        }

        echo json_encode(["ok" => true, "save_id" => $saveId, "full_state" => $state]);
    break;

    default:
        http_response_code(404);
        echo json_encode(["ok" => false, "error" => "route_not_found"]);
}
