<?php
// ========== CONFIGURAÇÕES INICIAIS ==========
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../php_error.log');
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

// ========== FUNÇÃO DE GERAÇÃO DE MAPA ==========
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

// ========== ROTAS ==========
switch ($path) {

    // ===== ROTA RAIZ =====
    case '/':
        echo json_encode(["ok" => true, "message" => "Servidor PHP online"]);
        break;

    // ===== STATUS =====
    case '/api/status':
        echo json_encode(["ok" => true, "message" => "API online"]);
        break;

    // ===== NOVO JOGO =====
    case '/api/new-game':
        $raw = file_get_contents("php://input");
        $data = json_decode($raw, true);
        if (!is_array($data)) $data = [];

        $seed = $data['seed'] ?? random_int(1000, 999999);
        $map = generateMap((int)$seed);
        $statePath = __DIR__ . '/../var/last_state.json';

        $state = [
            "player" => ["x" => 500, "y" => 500, "hp" => 10],
            "map" => $map,
            "seed" => (int)$seed,
            "state_version" => 1,
            "log" => ["Novo jogo iniciado! Seed: $seed"],
            "enemies" => [],
            "powerups" => [],
            "in_combat" => false
        ];
        file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT));

        // visão inicial
        $viewW = 15; $viewH = 15;
        $px = 500; $py = 500;
        $mapRows = explode("\n", $map);
        $view = [];
        for ($y = $py - 7; $y <= $py + 7; $y++) {
            $row = "";
            for ($x = $px - 7; $x <= $px + 7; $x++) {
                $row .= $mapRows[$y][$x] ?? "#";
            }
            $view[] = $row;
        }

        echo json_encode([
            "ok" => true,
            "save_id" => uniqid("save_", true),
            "full_state" => [
                "player" => ["x" => 7, "y" => 7, "hp" => 10],
                "map" => implode("\n", $view),
                "seed" => $seed,
                "state_version" => 1,
                "log" => ["Novo jogo iniciado! Seed: $seed"]
            ]
        ]);
        break;

    // ===== TURNO =====
    case '/api/turn':
        $raw = file_get_contents("php://input");
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            echo json_encode(["ok" => false, "error" => "invalid_json"]);
            break;
        }

        $actions = $data["actions"] ?? [];
        $statePath = __DIR__ . '/../var/last_state.json';
        if (!file_exists($statePath)) {
            echo json_encode(["ok" => false, "error" => "no_saved_state"]);
            break;
        }

        $state = json_decode(file_get_contents($statePath), true);
        $mapRows = explode("\n", $state["map"]);
        $px = $state["player"]["x"];
        $py = $state["player"]["y"];
        $viewW = 15; $viewH = 15;
        $halfW = intdiv($viewW, 2); $halfH = intdiv($viewH, 2);

        // combate em andamento?
        if (!empty($state["in_combat"])) goto combat_phase;

        // ======== AÇÕES DO JOGADOR ========
        foreach ($actions as $a) {
            if ($a["type"] === "MOVE") {
                $nx = $px + $a["dx"];
                $ny = $py + $a["dy"];
                if (isset($mapRows[$ny][$nx]) && $mapRows[$ny][$nx] !== "#") {
                    $px = $nx; $py = $ny;
                    $state["player"]["x"] = $px;
                    $state["player"]["y"] = $py;
                    $state["log"][] = "Você se moveu.";
                } else $state["log"][] = "Bateu na parede!";
            } elseif ($a["type"] === "WAIT") {
                $state["log"][] = "Você esperou um turno.";
            }
        }

        // ======== SPAWN DE INIMIGOS E POWERUPS ========
        if (mt_rand(1, 100) <= 3) {
            for ($i = 0; $i < 20; $i++) {
                $x = $px + mt_rand(-$halfW, $halfW);
                $y = $py + mt_rand(-$halfH, $halfH);
                if (isset($mapRows[$y][$x]) && $mapRows[$y][$x] === ".") {
                    $state["enemies"][] = ["x" => $x, "y" => $y];
                    $state["log"][] = "👾 Um inimigo surgiu nas bordas!";
                    break;
                }
            }
        }
        if (mt_rand(1, 100) <= 2) {
            for ($i = 0; $i < 20; $i++) {
                $x = $px + mt_rand(-$halfW, $halfW);
                $y = $py + mt_rand(-$halfH, $halfH);
                if (isset($mapRows[$y][$x]) && $mapRows[$y][$x] === ".") {
                    $state["powerups"][] = ["x" => $x, "y" => $y];
                    $state["log"][] = "💎 Um brilho dourado aparece...";
                    break;
                }
            }
        }

        // ======== MOVIMENTO INIMIGOS ========
        $newEnemies = [];
        foreach ($state["enemies"] as $idx => $e) {
            $dx = $px <=> $e["x"];
            $dy = $py <=> $e["y"];
            $nx = $e["x"] + $dx;
            $ny = $e["y"] + $dy;
            if (isset($mapRows[$ny][$nx]) && $mapRows[$ny][$nx] !== "#") {
                $e["x"] = $nx; $e["y"] = $ny;
            }
            if ($e["x"] === $px && $e["y"] === $py) {
                $state["in_combat"] = true;
                $state["combat"] = [
                    "enemy_hp" => 20,
                    "player_hp" => $state["player"]["hp"],
                    "turn" => 1,
                    "log" => ["👾 Um inimigo te desafia! ⚔️"]
                ];
                $state["log"][] = "⚔️ Entrando em combate!";
            } else $newEnemies[] = $e;
        }
        $state["enemies"] = $newEnemies;
        if (!empty($state["in_combat"])) goto combat_phase;

        // ======== COLETA POWERUPS ========
        $newPowerups = [];
        foreach ($state["powerups"] as $p) {
            if ($p["x"] === $px && $p["y"] === $py) {
                $state["log"][] = "💥 Você absorveu o poder dourado!";
                $state["enemies"] = array_filter($state["enemies"], fn($e) =>
                    abs($e["x"] - $px) > 7 || abs($e["y"] - $py) > 7
                );
            } else $newPowerups[] = $p;
        }
        $state["powerups"] = $newPowerups;

        // ======== COMBATE ========
        combat_phase:
        if (!empty($state["in_combat"]) && isset($state["combat"])) {
            $combat = &$state["combat"];
            $player_action = null;
            foreach ($actions as $a)
                if ($a["type"] === "COMBAT") $player_action = $a["action"];

            $luck = mt_rand(1, 10);
            $combat["luck"] = $luck;

            // sem ação = apenas render
            if (!$player_action) {
                echo json_encode(["ok" => true, "full_state" => [
                    "player" => ["x" => $halfW, "y" => $halfH, "hp" => $combat["player_hp"]],
                    "map" => "",
                    "seed" => $state["seed"],
                    "state_version" => $state["state_version"],
                    "log" => $state["log"],
                    "in_combat" => true,
                    "combat" => $combat,
                    "game_over" => $state["game_over"] ?? false
                ]]);
                break;
            }

            $enemy_luck = mt_rand(1, 10);
            $enemy_action = ["attack", "attack", "defend"][array_rand(["a","a","d"])];
            $log = [];

            // ======== FUGA ========
            if ($player_action === "flee") {
                if (mt_rand(1, 100) <= $luck * 10) {
                    $state["in_combat"] = false;
                    unset($state["combat"]);
                    $log[] = "🏃 Você fugiu!";
                } else $log[] = "❌ Falhou em fugir!";
            }

            // ======== ATAQUES ========
            if (!empty($state["in_combat"])) {
                $player_damage = 0; $enemy_damage = 0;
                $crit = $luck * 5;
                $miss = (11 - $luck) * 3;
                $enemy_crit = $enemy_luck * 5;
                $enemy_miss = (11 - $enemy_luck) * 3;
                $min = 3; $max = 7;

                if ($player_action === "attack" && $enemy_action === "attack") {
                    if (mt_rand(1,100) <= $miss) $log[]="😬 Seu ataque errou!";
                    elseif (mt_rand(1,100) <= $crit) {$enemy_damage=mt_rand($min,$max)*2;$log[]="💥 Crítico!";}
                    else {$enemy_damage=mt_rand($min,$max);$log[]="⚔️ Você acertou!";}
                    if (mt_rand(1,100) <= $enemy_miss) $log[]="😎 O inimigo errou!";
                    elseif (mt_rand(1,100) <= $enemy_crit) {$player_damage=mt_rand($min,$max)*2;$log[]="🔥 Inimigo crítico!";}
                    else {$player_damage=mt_rand($min,$max);$log[]="💢 O inimigo te acertou!";}
                }
                elseif ($player_action==="attack"&&$enemy_action==="defend"){
                    if(mt_rand(1,100)>$miss){$enemy_damage=mt_rand(1,3);$log[]="🛡️ Inimigo defendeu parcialmente!";}
                    else $log[]="😬 Seu ataque falhou!";
                }
                elseif ($player_action==="defend"&&$enemy_action==="attack"){
                    if(mt_rand(1,100)<=($luck*3)){$enemy_damage=mt_rand(1,3);$log[]="🛡️ Defesa perfeita!";}
                    else{$player_damage=mt_rand(1,3);$log[]="🛡️ Você defendeu parte!";}
                }

                $combat["player_hp"] -= $player_damage;
                $combat["enemy_hp"] -= $enemy_damage;

                if ($combat["enemy_hp"] <= 0) {
                    $log[] = "🔥 Inimigo derrotado!";
                    $state["in_combat"] = false;
                    unset($state["combat"]);
                } elseif ($combat["player_hp"] <= 0) {
                    $log[] = "💀 Você foi derrotado!";
                    $state["game_over"] = true;
                    $state["reload_after"] = 2;
                } else $combat["turn"]++;
                $combat["log"] = array_merge($combat["log"], $log);
                $state["log"] = array_merge($state["log"], $log);
            }
        }

        // ======== MAPA VISÍVEL ========
        $view = [];
        for ($y = $py - $halfH; $y <= $py + $halfH; $y++) {
            $row = "";
            for ($x = $px - $halfW; $x <= $px + $halfW; $x++) {
                $row .= $mapRows[$y][$x] ?? "#";
            }
            $view[] = $row;
        }

        // desenha inimigos e powerups
        foreach ($state["enemies"] as $e) {
            $vy = $e["y"] - ($py - $halfH);
            $vx = $e["x"] - ($px - $halfW);
            if ($vy>=0 && $vy<$viewH && $vx>=0 && $vx<$viewW) {
                $chars=str_split($view[$vy]);$chars[$vx]="R";$view[$vy]=implode("",$chars);
            }
        }
        foreach ($state["powerups"] as $p) {
            $vy=$p["y"]-($py-$halfH);$vx=$p["x"]-($px-$halfW);
            if($vy>=0&&$vy<$viewH&&$vx>=0&&$vx<$viewW){
                $chars=str_split($view[$vy]);$chars[$vx]="G";$view[$vy]=implode("",$chars);
            }
        }

        $visibleMap = implode("\n", $view);
        $state["player"]["x"]=$px; $state["player"]["y"]=$py;
        $state["state_version"]++;
        file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT));

        echo json_encode(["ok"=>true,"full_state"=>[
            "player"=>["x"=>$halfW,"y"=>$halfH,"hp"=>$state["player"]["hp"]],
            "map"=>$visibleMap,
            "seed"=>$state["seed"],
            "state_version"=>$state["state_version"],
            "log"=>$state["log"],
            "in_combat"=>$state["in_combat"]??false,
            "combat"=>$state["combat"]??null,
            "game_over"=>$state["game_over"]??false
        ]]);
        break;

    // ===== DEFAULT =====
    default:
        http_response_code(404);
        echo json_encode(["ok"=>false,"error"=>"route_not_found","path"=>$path]);
        break;
}
