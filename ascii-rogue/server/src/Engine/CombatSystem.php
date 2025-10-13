<?php
namespace Engine;

use Engine\GameResponse;
use Engine\StateBuilder;
use Storage\FileStorage;

class CombatSystem
{
    public static function handleCombat(array &$state, array $actions): array
    {
        $combat = &$state["combat"];
        $playerAction = self::getPlayerAction($actions);

        $combat["luck"] = Utils::luck();
        if (!$playerAction) {
            return self::response(self::currentCombatState($state, $combat));
        }

        $log = [];
        $enemyLuck = Utils::luck();
        $enemyAction = self::enemyAction();

        // ======== FUGA ========
        if ($playerAction === "flee") {
            return self::processFleeAttempt($state, $combat, $log, $combat["luck"]);
        }

        // ======== ATAQUE / DEFESA ========
        if (!empty($state["in_combat"])) {
            $result = self::resolveCombat($playerAction, $enemyAction, $combat["luck"], $enemyLuck);
            self::applyCombatTurn($state, $combat, $result, $log);
        }

        // ======== FIM OU CONTINUAÇÃO ========
        return empty($state["in_combat"])
            ? self::exitCombatState($state)
            : self::response(self::currentCombatState($state, $combat));
    }

    /* =====================================================
       🔹 SUBFUNÇÕES PEQUENAS / HELPER FUNCTIONS
       ===================================================== */

    private static function getPlayerAction(array $actions): ?string
    {
        foreach ($actions as $a) {
            if ($a["type"] === "COMBAT") return $a["action"];
        }
        return null;
    }

    private static function enemyAction(): string
    {
        return ["attack", "attack", "defend"][array_rand(["a", "a", "d"])];
    }

    private static function response(array $state): array
    {
        return GameResponse::ok()->fullState($state)->toArray();
    }

    private static function processFleeAttempt(array &$state, array &$combat, array &$log, int $luck): array
    {
        if (!Utils::canFlee($luck)) {
            $log[] = "❌ Falhou em fugir!";
            $combat["log"] = array_merge($combat["log"], $log);
            return self::response(self::currentCombatState($state, $combat));
        }

        $log[] = "🏃 Você fugiu com sucesso!";
        self::endCombat($state, $combat);
        self::updateLogs($state, $log);

        return self::exitCombatState($state);
    }

    private static function applyCombatTurn(array &$state, array &$combat, array $result, array &$log): void
    {
        $combat["player_hp"] = Utils::applyDamage($combat["player_hp"], $result["player_damage"]);
        $combat["enemy_hp"]  = Utils::applyDamage($combat["enemy_hp"], $result["enemy_damage"]);
        $log = array_merge($log, $result["log"]);

        if ($combat["enemy_hp"] <= 0) {
            self::handleEnemyDefeat($state, $combat, $log);
        } elseif ($combat["player_hp"] <= 0) {
            $log[] = "💀 Você foi derrotado!";
            $state["game_over"] = true;
        } else {
            $combat["turn"]++;
        }

        self::updateLogs($state, $log, $combat);
    }

    private static function handleEnemyDefeat(array &$state, array &$combat, array &$log): void
    {
        $log[] = "🔥 Inimigo derrotado!";
        $state["in_combat"] = false;
        unset($state["combat"]);

        // recompensa e logs
        $state["player"]["hp"] = min(10, $state["player"]["hp"] + 1);
        $state["log"][] = "💰 Você recuperou 1 HP após a luta!";

        self::markCombatPosition($state);
        self::restoreMap($state, $combat);
        self::removeDefeatedEnemy($state);
        self::saveState($state);
    }

    private static function endCombat(array &$state, array &$combat): void
    {
        $state["in_combat"] = false;
        unset($state["combat"]);

        self::markCombatPosition($state);
        self::restoreMap($state, $combat);
        self::saveState($state);
    }

    private static function exitCombatState(array &$state): array
    {
        $visibleMap = method_exists(\Engine\MapGenerator::class, "renderVisibleMap")
            ? \Engine\MapGenerator::renderVisibleMap($state)
            : $state["map"];

        return self::response([
            "player"        => $state["player"],
            "map"           => $visibleMap,
            "seed"          => $state["seed"],
            "state_version" => $state["state_version"],
            "log"           => $state["log"],
            "in_combat"     => false,
            "game_over"     => $state["game_over"] ?? false,
        ]);
    }

    /* =====================================================
       🔹 OPERAÇÕES REPETITIVAS
       ===================================================== */

    private static function updateLogs(array &$state, array $log, ?array &$combat = null): void
    {
        if ($combat) {
            $combat["log"] = array_merge($combat["log"], $log);
        }
        $state["log"] = array_merge($state["log"], $log);
    }

    private static function markCombatPosition(array &$state): void
    {
        $state["last_combat_pos"] = [
            "x" => $state["player"]["x"],
            "y" => $state["player"]["y"]
        ];
    }

    private static function restoreMap(array &$state, array $combat): void
    {
        if (isset($combat["full_map"])) {
            $state["map"] = $combat["full_map"];
        }
    }

    private static function removeDefeatedEnemy(array &$state): void
    {
        $px = $state["player"]["x"];
        $py = $state["player"]["y"];
        foreach ($state["enemies"] as $i => $enemy) {
            if ($enemy["x"] === $px && $enemy["y"] === $py) {
                unset($state["enemies"][$i]);
            }
        }
    }

    private static function saveState(array &$state): void
    {
        if (isset($state["__storage"]) && $state["__storage"] instanceof FileStorage) {
            $state["__storage"]->save($state);
        }
    }

    /* =====================================================
       🔹 LÓGICA DE COMBATE
       ===================================================== */

    private static function resolveCombat(string $pa, string $ea, int $luck, int $eluck): array
    {
        $log = [];
        $player_damage = 0;
        $enemy_damage = 0;

        $playerMin = 1; $playerMax = 4;
        $enemyMin  = 1; $enemyMax  = 3;

        // ambos atacam
        if ($pa === "attack" && $ea === "attack") {
            [$enemy_damage, $plog] = Utils::performAttack("Você", $luck, $playerMin, $playerMax);
            [$player_damage, $elog] = Utils::performAttack("Inimigo", $eluck, $enemyMin, $enemyMax);
            $log = array_merge($plog, $elog);
        }
        // jogador ataca / inimigo defende
        elseif ($pa === "attack" && $ea === "defend") {
            [$enemy_damage, $tmpLog] = self::attackVsDefend($luck);
            $log = array_merge($log, $tmpLog);
        }
        // jogador defende / inimigo ataca
        elseif ($pa === "defend" && $ea === "attack") {
            [$player_damage, $enemy_damage, $tmpLog] = self::defendVsAttack($luck);
            $log = array_merge($log, $tmpLog);
        }
        // ambos defendem
        else {
            $log[] = "🤨 Ambos se estudam e ninguém ataca.";
        }

        return [
            "player_damage" => $player_damage,
            "enemy_damage"  => $enemy_damage,
            "log"           => $log
        ];
    }

    private static function attackVsDefend(int $luck): array
    {
        $log = [];
        $enemy_damage = 0;

        if ($luck >= 7) {
            $enemy_damage = Utils::rollDamage(2, 4);
            $log[] = "💪 Seu ataque foi forte demais! Penetrou a defesa inimiga!";
        } elseif ($luck <= 3) {
            $log[] = "🛡️ O inimigo leu seu ataque e bloqueou tudo!";
        } else {
            $enemy_damage = Utils::rollDamage(1, 2);
            $log[] = "⚔️ Você acertou um golpe leve na defesa.";
        }

        return [$enemy_damage, $log];
    }

    private static function defendVsAttack(int $luck): array
    {
        $log = [];
        $player_damage = 0;
        $enemy_damage = 0;

        if ($luck <= 4 && Utils::roll(70)) {
            $log[] = "🛡️ Você defendeu perfeitamente e contra-atacou!";
            $enemy_damage = Utils::rollDamage(1, 3);
        } else {
            $log[] = "💢 Você tentou defender, mas o golpe foi rápido demais!";
            $player_damage = Utils::rollDamage(1, 3);
        }

        return [$player_damage, $enemy_damage, $log];
    }

    private static function currentCombatState(array $state, array $combat): array
    {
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

    /* =====================================================
       🔹 ENGAGEMENT / MOVIMENTAÇÃO DE INIMIGOS
       ===================================================== */

    public static function checkEngagement(array $state): array
    {
        $px = $state['player']['x'];
        $py = $state['player']['y'];

        // evita reentrar imediatamente
        if (isset($state["last_combat_pos"])) {
            $lp = $state["last_combat_pos"];
            if ($lp["x"] === $px && $lp["y"] === $py) return $state;
        }

        // colisão com inimigo
        foreach ($state['enemies'] as $i => $enemy) {
            if ($enemy['x'] === $px && $enemy['y'] === $py) {
                $state['in_combat'] = true;
                $state['combat'] = [
                    'enemy_hp'  => 8,
                    'player_hp' => $state['player']['hp'],
                    'turn'      => 1,
                    'log'       => ['⚔️ Um inimigo se aproxima! Prepare-se!'],
                    'full_map'  => $state['map'],
                ];
                $state['log'][] = "👾 Você entrou em combate!";
                unset($state['enemies'][$i]);
                return $state;
            }
        }

        // colisão com power-up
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

    public static function moveEnemies(array $state): array
    {
        foreach ($state['enemies'] as &$enemy) {
            if (mt_rand(1, 100) <= 50) {
                $enemy['x'] += mt_rand(-1, 1);
                $enemy['y'] += mt_rand(-1, 1);
            }
        }
        return $state;
    }
}