<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$method = $_SERVER["REQUEST_METHOD"];

function generateMap(int $seed, int $width = 1000, int $height = 1000): string {
    mt_srand($seed);
    $map = [];
    for ($y = 0; $y < $height; $y++) {
        $row = "";
        for ($x = 0; $x < $width; $x++) {
            if ($x === 0 || $y === 0 || $x === $width - 1 || $y === $height - 1) {
                $row .= "#";
            } else {
                $row .= (mt_rand(0, 99) < 15) ? "#" : ".";
            }
        }
        $map[] = $row;
    }
    return implode("\n", $map);
}

switch ($path) {
    case '/':
        echo json_encode([
            "ok" => true,
            "message" => "Servidor PHP online",
            "hint" => "Tente /api/status"
        ]);
        break;

    case '/api/status':
        $dbPath = __DIR__ . '/../var/data.sqlite';
        $dbStatus = file_exists($dbPath) ? 'connected' : 'missing';
        echo json_encode(["ok" => true, "message" => "API online", "db" => $dbStatus]);
        break;

    case '/api/new-game':
        if (!in_array($method, ['GET', 'POST'])) {
            http_response_code(405);
            echo json_encode(["ok" => false, "error" => "method_not_allowed"]);
            break;
        }

        $seed = $_POST['seed'] ?? random_int(1000, 999999);
        $map = generateMap((int)$seed, 1000, 1000);
        $statePath = __DIR__ . '/../var/last_state.json';

        $state = [
            "player" => ["x" => 500, "y" => 500, "hp" => 10],
            "map" => $map,
            "seed" => (int)$seed,
            "state_version" => 1,
            "log" => ["Novo jogo iniciado! Seed: $seed"]
        ];

        file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT));

        // janela inicial (15x15 centrada no player)
        $viewW = 15;
        $viewH = 15;
        $px = $state["player"]["x"];
        $py = $state["player"]["y"];
        $mapRows = explode("\n", $map);
        $view = [];
        for ($y = $py - intdiv($viewH, 2); $y <= $py + intdiv($viewH, 2); $y++) {
            if (!isset($mapRows[$y])) continue;
            $row = "";
            for ($x = $px - intdiv($viewW, 2); $x <= $px + intdiv($viewW, 2); $x++) {
                $row .= $mapRows[$y][$x] ?? "#";
            }
            $view[] = $row;
        }
        $visibleMap = implode("\n", $view);

        $relX = intdiv($viewW, 2);
        $relY = intdiv($viewH, 2);
        $save_id = uniqid("save_", true);

        echo json_encode([
            "ok" => true,
            "save_id" => $save_id,
            "full_state" => [
                "player" => ["x" => $relX, "y" => $relY, "hp" => 10],
                "map" => $visibleMap,
                "seed" => $seed,
                "state_version" => 1,
                "log" => ["Novo jogo iniciado! Seed: $seed"]
            ]
        ]);
        break;

    case '/api/turn':
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(["ok" => false, "error" => "method_not_allowed"]);
            break;
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $actions = $data["actions"] ?? [];
        $save_id = $data["save_id"] ?? null;

        $statePath = __DIR__ . '/../var/last_state.json';
        if (!file_exists($statePath)) {
            echo json_encode(["ok" => false, "error" => "no_saved_state"]);
            break;
        }

        $state = json_decode(file_get_contents($statePath), true);
        $mapRows = explode("\n", $state["map"]);

        foreach ($actions as $a) {
            if ($a["type"] === "MOVE") {
                $dx = $a["dx"] ?? 0;
                $dy = $a["dy"] ?? 0;
                $nx = $state["player"]["x"] + $dx;
                $ny = $state["player"]["y"] + $dy;

                if ($ny >= 0 && $ny < count($mapRows) && $nx >= 0 && $nx < strlen($mapRows[$ny])) {
                    if ($mapRows[$ny][$nx] !== "#") {
                        $state["player"]["x"] = $nx;
                        $state["player"]["y"] = $ny;
                        $dir = $dx > 0 ? "leste" : ($dx < 0 ? "oeste" : ($dy > 0 ? "sul" : "norte"));
                        $state["log"][] = "Você se moveu para $dir.";
                    } else {
                        $state["log"][] = "Bateu na parede!";
                    }
                }
            } elseif ($a["type"] === "WAIT") {
                $state["log"][] = "Você esperou um turno.";
            }
        }

        // câmera 15x15
        $viewW = 15;
        $viewH = 15;
        $px = $state["player"]["x"];
        $py = $state["player"]["y"];
        $view = [];
        for ($y = $py - intdiv($viewH, 2); $y <= $py + intdiv($viewH, 2); $y++) {
            if (!isset($mapRows[$y])) continue;
            $row = "";
            for ($x = $px - intdiv($viewW, 2); $x <= $px + intdiv($viewW, 2); $x++) {
                $row .= $mapRows[$y][$x] ?? "#";
            }
            $view[] = $row;
        }
        $visibleMap = implode("\n", $view);

        file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT));

        $relX = intdiv($viewW, 2);
        $relY = intdiv($viewH, 2);

        echo json_encode([
            "ok" => true,
            "save_id" => $save_id,
            "full_state" => [
                "player" => ["x" => $relX, "y" => $relY, "hp" => $state["player"]["hp"]],
                "map" => $visibleMap,
                "seed" => $state["seed"],
                "state_version" => $state["state_version"] + 1,
                "log" => $state["log"]
            ]
        ]);
        break;

    default:
        http_response_code(404);
        echo json_encode(["ok" => false, "error" => "route_not_found", "path" => $path]);
        break;
}
