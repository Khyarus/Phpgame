<?php
namespace Engine;
use Engine\GameResponse;
use Engine\StateBuilder;
class CombatSystem {

    public static function handleCombat(array &$state, array $actions): array {
        $combat = &$state["combat"];
        $player_action = null;

        foreach ($actions as $a)
            if ($a["type"] === "COMBAT") $player_action = $a["action"];

        $luck = Utils::luck();
        $combat["luck"] = $luck;

        // se o jogador ainda não escolheu ação, só mostra o estado atual
        if (!$player_action) {
            return GameResponse::ok()
                ->fullState(self::currentCombatState($state, $combat))
                ->toArray();
        }

        $log = [];
        $enemy_luck = Utils::luck();
        $enemy_action = ["attack", "attack", "defend"][array_rand(["a", "a", "d"])];

        // ======== FUGA ========
        if ($player_action === "flee") {
            if (Utils::canFlee($luck)) {
                $log[] = "🏃 Você fugiu com sucesso!";
                $state["in_combat"] = false;
                unset($state["combat"]);

                // marca posição para evitar reentrar imediatamente
                $px = $state["player"]["x"];
                $py = $state["player"]["y"];
                $state["last_combat_pos"] = ["x" => $px, "y" => $py];

                // restaura o mapa anterior, se existir
                if (isset($combat["full_map"])) {
                    $state["map"] = $combat["full_map"];
                }

                // salva estado atualizado
                if (isset($state["__storage"]) && $state["__storage"] instanceof \Storage\FileStorage) {
                    $state["__storage"]->save($state);
                }

                // gera mapa visível e retorna ao jogo
                $visibleMap = method_exists(\Engine\MapGenerator::class, "renderVisibleMap")
                    ? \Engine\MapGenerator::renderVisibleMap($state)
                    : $state["map"];

                return GameResponse::ok()
                    ->fullState([
                        "player" => $state["player"],
                        "map" => $visibleMap,
                        "seed" => $state["seed"],
                        "state_version" => $state["state_version"],
                        "log" => array_merge($state["log"], $log),
                        "in_combat" => false,
                        "game_over" => $state["game_over"] ?? false,
                    ])
                    ->toArray();
            } else {
                $log[] = "❌ Falhou em fugir!";
            }
        }

        // ======== ATAQUE / DEFESA ========
        if (!empty($state["in_combat"])) {
            $result = self::resolveCombat($player_action, $enemy_action, $luck, $enemy_luck);
            $combat["player_hp"] = Utils::applyDamage($combat["player_hp"], $result["player_damage"]);
            $combat["enemy_hp"] = Utils::applyDamage($combat["enemy_hp"], $result["enemy_damage"]);

            $log = array_merge($log, $result["log"]);

            // ======== RESULTADO ========
            if ($combat["enemy_hp"] <= 0) {
                $log[] = "🔥 Inimigo derrotado!";
                $state["in_combat"] = false;
                unset($state["combat"]);

                // recompensa
                $state["player"]["hp"] = min(10, $state["player"]["hp"] + 1);
                $state["log"][] = "💰 Você recuperou 1 HP após a luta!";

                // ✅ salva posição da luta (para não reentrar)
                $px = $state["player"]["x"];
                $py = $state["player"]["y"];
                $state["last_combat_pos"] = ["x" => $px, "y" => $py];

                // ✅ restaura o mapa e remove inimigos mortos
                if (isset($combat["full_map"])) {
                    $state["map"] = $combat["full_map"];
                    foreach ($state["enemies"] as $ei => $enemy) {
                        if ($enemy["x"] === $px && $enemy["y"] === $py) {
                            unset($state["enemies"][$ei]);
                        }
                    }
                }

                // ✅ salva o estado atualizado (sem inimigo + pos marcada)
                if (isset($state["__storage"]) && $state["__storage"] instanceof \Storage\FileStorage) {
                    $state["__storage"]->save($state);
                }

                // ✅ gera mapa visível sem sobrescrever o completo
                $visibleMap = method_exists(\Engine\MapGenerator::class, "renderVisibleMap")
                    ? \Engine\MapGenerator::renderVisibleMap($state)
                    : $state["map"];

                // ✅ Retorna ao jogo normal
                return GameResponse::ok()
                    ->fullState([
                        "player" => $state["player"],
                        "map" => $visibleMap,
                        "seed" => $state["seed"],
                        "state_version" => $state["state_version"],
                        "log" => $state["log"],
                        "in_combat" => false,
                        "game_over" => $state["game_over"] ?? false,
                    ])
                    ->toArray();
            }
            elseif ($combat["player_hp"] <= 0) {
                $log[] = "💀 Você foi derrotado!";
                $state["game_over"] = true;
            } 
            else {
                $combat["turn"]++;
            }

            // 🔄 Atualiza logs
            $combat["log"] = array_merge($combat["log"], $log);
            $state["log"] = array_merge($state["log"], $log);
        }

        // ======== FIM DO COMBATE ========
        if (empty($state["in_combat"])) {
            return GameResponse::ok()
                ->fullState([
                    "player" => $state["player"],
                    "map" => $state["map"],
                    "seed" => $state["seed"],
                    "state_version" => $state["state_version"],
                    "log" => $state["log"],
                    "in_combat" => false,
                    "game_over" => $state["game_over"] ?? false,
                ])
                ->toArray();
        }

        // combate continua
        return GameResponse::ok()
            ->fullState(self::currentCombatState($state, $combat))
            ->toArray();
    }

    private static function resolveCombat(string $pa, string $ea, int $luck, int $eluck): array {
        $log = [];
        $player_damage = 0;
        $enemy_damage = 0;

        $playerMin = 1;
        $playerMax = 4;
        $enemyMin = 1;
        $enemyMax = 3;

        // === Jogador e inimigo atacam ===
        if ($pa === "attack" && $ea === "attack") {
            [$enemy_damage, $plog] = Utils::performAttack("Você", $luck, $playerMin, $playerMax);
            [$player_damage, $elog] = Utils::performAttack("Inimigo", $eluck, $enemyMin, $enemyMax);
            $log = array_merge($log, $plog, $elog);
        }

        // === Jogador ataca e inimigo defende ===
        elseif ($pa === "attack" && $ea === "defend") {
            if ($luck >= 7) {
                // sorte alta: ataque penetra defesa
                $enemy_damage = Utils::rollDamage(2, 4);
                $log[] = "💪 Seu ataque foi forte demais! Penetrou a defesa inimiga!";
            } elseif ($luck <= 3) {
                $log[] = "🛡️ O inimigo leu seu ataque e bloqueou tudo!";
            } else {
                $enemy_damage = Utils::rollDamage(1, 2);
                $log[] = "⚔️ Você acertou um golpe leve na defesa.";
            }
        }

        // === Jogador defende e inimigo ataca ===
        elseif ($pa === "defend" && $ea === "attack") {
            if ($luck <= 4) {
                // sorte baixa → defesa mais eficaz
                if (Utils::roll(70)) {
                    $log[] = "🛡️ Você defendeu perfeitamente e contra-atacou!";
                    $enemy_damage = Utils::rollDamage(1, 3);
                }
            } else {
                // sorte alta → defesa inútil
                $log[] = "💢 Você tentou defender, mas o golpe foi rápido demais!";
                $player_damage = Utils::rollDamage(1, 3);
            }
        }

        // === Ambos defendem ===
        elseif ($pa === "defend" && $ea === "defend") {
            $log[] = "🤨 Ambos se estudam e ninguém ataca.";
        }

        return [
            "player_damage" => $player_damage,
            "enemy_damage" => $enemy_damage,
            "log" => $log
        ];
    }

    private static function currentCombatState(array $state, array $combat): array {
        return StateBuilder::from($state)
            ->player(7, 7, $combat["player_hp"])
            ->map("")
            ->version($state["state_version"])
            ->log($state["log"])
            ->meta([
                "in_combat" => true,
                "combat" => $combat,
                "game_over" => $state["game_over"] ?? false,
            ])
            ->build();
    }

    public static function checkEngagement(array $state): array
    {
        $px = $state['player']['x'];
        $py = $state['player']['y'];

        // 🚫 Evita reentrar em combate imediatamente após sair de um
        if (isset($state["last_combat_pos"])) {
            $lx = $state["last_combat_pos"]["x"];
            $ly = $state["last_combat_pos"]["y"];
            if ($lx === $px && $ly === $py) {
                return $state; // ainda na mesma célula da luta anterior → ignora
            }
        }

        // ✅ Verifica colisão com inimigos
        foreach ($state['enemies'] as $i => $enemy) {
            if ($enemy['x'] === $px && $enemy['y'] === $py) {
                $state['in_combat'] = true;
                $state['combat'] = [
                    'enemy_hp' => 8,
                    'player_hp' => $state['player']['hp'],
                    'turn' => 1,
                    'log' => ['⚔️ Um inimigo se aproxima! Prepare-se!'],
                    'full_map' => $state['map'],
                ];
                $state['log'][] = "👾 Você entrou em combate!";
                // remove o inimigo da lista pra não repetir
                unset($state['enemies'][$i]);
                return $state;
            }
        }

        // ✅ Verifica colisão com power-ups
        foreach ($state['powerups'] as $i => $p) {
            if ($p['x'] === $px && $p['y'] === $py) {
                $state['player']['hp'] = min(10, $state['player']['hp'] + 3);
                $state['log'][] = "💎 Você coletou um power-up! +3 HP";
                unset($state['powerups'][$i]);
                break;
            }
        }

        return $state;
    }

    public static function moveEnemies(array $state): array{
        foreach ($state['enemies'] as &$enemy) {
            if (mt_rand(1, 100) <= 50) {
                $dx = mt_rand(-1, 1);
                $dy = mt_rand(-1, 1);
                $enemy['x'] += $dx;
                $enemy['y'] += $dy;
            }
        }
        return $state;
    }
}