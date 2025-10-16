<?php
namespace Engine;

use Storage\FileStorage;
use Storage\DbStorage;

final class Game
{
    private FileStorage|DbStorage $storage;
    private ?string $saveId = null;
    private const VIEW_SIZE = 15;   // tamanho da janela visível do mapa
    private const START_POS = 500;  // posição inicial do jogador
    private const START_HP  = 10;   // HP inicial do jogador

    public function __construct(FileStorage|DbStorage $storage, ?string $saveId = null)
    {
        $this->storage = $storage;
        $this->saveId = $saveId;
    }

    /** Cria um novo jogo e retorna o estado inicial */
    public function newGame(int $seed): array {
        $map = MapGenerator::generate($seed);
        $state = $this->createInitialState($map, $seed);

        $saveId = $this->saveId ?? uniqid("save_", true);
        $this->storage->save($state);

        $visibleMap = MapGenerator::extractView(
            $map,
            self::START_POS,
            self::START_POS,
            self::VIEW_SIZE,
            self::VIEW_SIZE
        );

        return GameResponse::ok()
            ->saveId($saveId)
            ->fullState([
                'player' => [
                    'x' => self::START_POS,
                    'y' => self::START_POS,
                    'hp' => self::START_HP
                ],
                'map' => $visibleMap,
                'seed' => $seed,
                'state_version' => 1,
                'log' => ["Novo jogo iniciado! Seed: $seed"]
            ])
            ->toArray();
    }

    /** Processa o turno do jogador */
    public function processTurn(array $data): array {
        $state = $this->storage->load();
        if (!$state) {
            return ["ok" => false, "error" => "no_saved_state"];
        }

        // 🔧 Garante integridade mínima do estado (importante para saves antigos)
        $state["player"]   = $state["player"]   ?? ["x" => self::START_POS, "y" => self::START_POS, "hp" => self::START_HP];
        $state["map"]      = $state["map"]      ?? MapGenerator::generate($state["seed"] ?? random_int(1, 999999));
        $state["log"]      = $state["log"]      ?? [];
        $state["enemies"]  = $state["enemies"]  ?? [];
        $state["powerups"] = $state["powerups"] ?? [];
        $state["seed"]     = $state["seed"]     ?? random_int(1, 999999);
        $state["state_version"] = $state["state_version"] ?? 1;
        $state["in_combat"] = $state["in_combat"] ?? false;

        $state["__storage"] = $this->storage;
        $actions = $data["actions"] ?? [];

        // 👊 Se estiver em combate, encaminha pro sistema de combate
        if ($state["in_combat"]) {
            return CombatSystem::handleCombat($state, $actions);
        }

        // 🚶 Movimentação e eventos normais
        $state = $this->applyPlayerActions($state, $actions);
        $state = MapGenerator::spawnEntities($state);
        $state = CombatSystem::moveEnemies($state);
        $state = CombatSystem::checkEngagement($state);

        // 🔁 Atualiza versão e salva
        $state["state_version"]++;
        $visibleMap = MapGenerator::renderVisibleMap($state);
        $this->storage->save($state);

        return [
            "ok" => true,
            "full_state" => [
                "player" => [
                    "x" => $state["player"]["x"],
                    "y" => $state["player"]["y"],
                    "hp" => $state["player"]["hp"],
                ],
                "map" => $visibleMap,
                "seed" => $state["seed"],
                "state_version" => $state["state_version"],
                "log" => $state["log"],
                "in_combat" => $state["in_combat"] ?? false,
                "combat" => $state["combat"] ?? null,
                "game_over" => $state["game_over"] ?? false,
            ],
        ];
    }

    /** ==================== HELPERS PRIVADOS ==================== */

    private function createInitialState(string $map, int $seed): array
    {
        return [
            "player" => ["x" => self::START_POS, "y" => self::START_POS, "hp" => self::START_HP],
            "map" => $map,
            "seed" => $seed,
            "state_version" => 1,
            "log" => ["Novo jogo iniciado! Seed: $seed"],
            "enemies" => [],
            "powerups" => [],
            "in_combat" => false,
        ];
    }

    private function applyPlayerActions(array $state, array $actions): array
    {
        $mapRows = explode("\n", $state["map"]);
        $px = $state["player"]["x"];
        $py = $state["player"]["y"];

        foreach ($actions as $action) {
            match ($action["type"]) {
                "MOVE" => $state = $this->handleMove($state, $mapRows, $action, $px, $py),
                "WAIT" => $state["log"][] = "Você esperou um turno.",
                default => null,
            };
        }

        return $state;
    }

    private function handleMove(array $state, array $mapRows, array $action, int &$px, int &$py): array
    {
        $nx = $px + $action["dx"];
        $ny = $py + $action["dy"];

        if (($mapRows[$ny][$nx] ?? "#") !== "#") {
            $px = $nx;
            $py = $ny;
            $state["player"]["x"] = $px;
            $state["player"]["y"] = $py;
            $state["log"][] = "🚶 Você se moveu.";
        } else {
            $state["log"][] = "🧱 Bateu na parede!";
        }

        return $state;
    }
}
