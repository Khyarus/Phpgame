<?php
require __DIR__ . '/../vendor/autoload.php';
use Engine\Game;
use Storage\FileStorage;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$storage = new FileStorage(__DIR__ . '/../var/last_state.json');
$game = new Game($storage);

switch ($path) {
    case '/':
        echo json_encode(["ok" => true, "message" => "Servidor PHP online"]);
        break;

    case '/api/status':
        echo json_encode(["ok" => true, "message" => "API online"]);
        break;

    case '/api/new-game':
        $body = json_decode(file_get_contents("php://input"), true);
        $seed = $body['seed'] ?? random_int(1000, 999999);
        $result = $game->newGame($seed);
        echo json_encode($result);
        break;

    case '/api/turn':
        $body = json_decode(file_get_contents("php://input"), true);
        $result = $game->processTurn($body);
        echo json_encode($result);
        break;

    default:
        http_response_code(404);
        echo json_encode(["ok" => false, "error" => "route_not_found"]);
}
