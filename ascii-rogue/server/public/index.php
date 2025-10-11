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

        // recorte inicial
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

        echo json_encode([
            "ok" => true,
            "save_id" => uniqid("save_", true),
            "full_state" => [
                "player" => ["x" => intdiv($viewW, 2), "y" => intdiv($viewH, 2), "hp" => 10],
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
        $state["enemies"] = $state["enemies"] ?? [];
        $state["powerups"] = $state["powerups"] ?? [];
        $mapRows = explode("\n", $state["map"]);

        // --- ação do jogador ---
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

        // --- define janela visível ---
        $px = $state["player"]["x"];
        $py = $state["player"]["y"];
        $viewW = 15;
        $viewH = 15;
        $halfW = intdiv($viewW, 2);
        $halfH = intdiv($viewH, 2);
        $minX = max(1, $px - $halfW);
        $maxX = min(strlen($mapRows[0]) - 2, $px + $halfW);
        $minY = max(1, $py - $halfH);
        $maxY = min(count($mapRows) - 2, $py + $halfH);

        // --- spawn de inimigos e powerups nas bordas ---
        // inimigos
        if (mt_rand(1, 100) <= 3) {
            $sides = [[0,1],[0,-1],[1,0],[-1,0]];
            for ($i = 0; $i < 30; $i++) {
                $side = $sides[array_rand($sides)];
                $x = $px + $side[0] * $halfW;
                $y = $py + $side[1] * $halfH;
                $x = max(1, min(strlen($mapRows[0]) - 2, $x + mt_rand(-2, 2)));
                $y = max(1, min(count($mapRows) - 2, $y + mt_rand(-2, 2)));
                if ($mapRows[$y][$x] === ".") {
                    $state["enemies"][] = ["x" => $x, "y" => $y];
                    $state["log"][] = "👁️ Um inimigo surgiu na borda da sua visão!";
                    break;
                }
            }
        }

        // powerups
        if (mt_rand(1, 100) <= 2) {
            $sides = [[0,1],[0,-1],[1,0],[-1,0]];
            for ($i = 0; $i < 30; $i++) {
                $side = $sides[array_rand($sides)];
                $x = $px + $side[0] * $halfW;
                $y = $py + $side[1] * $halfH;
                $x = max(1, min(strlen($mapRows[0]) - 2, $x + mt_rand(-2, 2)));
                $y = max(1, min(count($mapRows) - 2, $y + mt_rand(-2, 2)));
                if ($mapRows[$y][$x] === ".") {
                    $state["powerups"][] = ["x" => $x, "y" => $y];
                    $state["log"][] = "✨ Um brilho dourado aparece nas bordas do seu campo de visão...";
                    break;
                }
            }
        }

        // --- movimento dos inimigos ---
        $newEnemies = [];
        foreach ($state["enemies"] as $e) {
            $dx = $state["player"]["x"] <=> $e["x"];
            $dy = $state["player"]["y"] <=> $e["y"];
            $nx = $e["x"] + $dx;
            $ny = $e["y"] + $dy;
            if ($mapRows[$ny][$nx] !== "#") {
                $e["x"] = $nx;
                $e["y"] = $ny;
            }
            if ($e["x"] === $state["player"]["x"] && $e["y"] === $state["player"]["y"]) {
                $state["player"]["hp"] -= 1;
                $state["log"][] = "💀 Um inimigo te atingiu!";
            } else {
                $newEnemies[] = $e;
            }
        }
        $state["enemies"] = $newEnemies;

        // --- coleta de power-up ---
        $newPowerups = [];
        foreach ($state["powerups"] as $p) {
            if ($p["x"] === $state["player"]["x"] && $p["y"] === $state["player"]["y"]) {
                $state["log"][] = "💥 Você pegou o poder dourado! Todos os inimigos próximos foram destruídos!";
                $px = $state["player"]["x"];
                $py = $state["player"]["y"];
                $state["enemies"] = array_filter($state["enemies"], function($e) use ($px, $py) {
                    return abs($e["x"] - $px) > 7 || abs($e["y"] - $py) > 7;
                });
            } else {
                $newPowerups[] = $p;
            }
        }
        $state["powerups"] = $newPowerups;

        // --- gera mapa visível ---
        $view = [];
        for ($y = $py - $halfH; $y <= $py + $halfH; $y++) {
            if (!isset($mapRows[$y])) continue;
            $row = "";
            for ($x = $px - $halfW; $x <= $px + $halfW; $x++) {
                $ch = $mapRows[$y][$x] ?? "#";
                $row .= $ch;
            }
            $view[] = $row;
        }

        // desenha inimigos e power-ups
        foreach ($state["enemies"] as $e) {
            $vy = $e["y"] - ($py - $halfH);
            $vx = $e["x"] - ($px - $halfW);
            if ($vy >= 0 && $vy < $viewH && $vx >= 0 && $vx < $viewW) {
                $chars = str_split($view[$vy]);
                $chars[$vx] = "R";
                $view[$vy] = implode("", $chars);
            }
        }

        foreach ($state["powerups"] as $p) {
            $vy = $p["y"] - ($py - $halfH);
            $vx = $p["x"] - ($px - $halfW);
            if ($vy >= 0 && $vy < $viewH && $vx >= 0 && $vx < $viewW) {
                $chars = str_split($view[$vy]);
                $chars[$vx] = "G";
                $view[$vy] = implode("", $chars);
            }
        }

        $visibleMap = implode("\n", $view);

        // salva
        file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT));

        echo json_encode([
            "ok" => true,
            "save_id" => $save_id,
            "full_state" => [
                "player" => [
                    "x" => intdiv($viewW, 2),
                    "y" => intdiv($viewH, 2),
                    "hp" => $state["player"]["hp"]
                ],
                "map" => $visibleMap,
                "seed" => $state["seed"],
                "state_version" => $state["state_version"] + 1,
                "log" => $state["log"]
            ]
        ]);
        break;

    default:
        http_response_code(404);
        echo json_encode([
            "ok" => false,
            "error" => "route_not_found",
            "path" => $path
        ]);
        break;
}
