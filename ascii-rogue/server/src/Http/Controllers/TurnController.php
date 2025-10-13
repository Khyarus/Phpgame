<?php
namespace Http\Controllers;

use PDO;
use Storage\Db;
use Engine\Game;
use Storage\FileStorage;

final class TurnController
{
    public function newGame(array $body): array
    {
        $pdo = Db::get();

        // Gera identificadores
        $saveId = $body['save_id'] ?? bin2hex(random_bytes(8));
        $seed = (int)($body['seed'] ?? random_int(1, PHP_INT_MAX));

        // Usa a nova engine
        $storage = new FileStorage(sys_get_temp_dir() . "/{$saveId}.json");
        $game = new Game($storage);
        $result = $game->newGame($seed);

        // Armazena no banco
        $stmt = $pdo->prepare("
            INSERT INTO saves (id, user_id, state_version, seed, state_json, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $state = $result['full_state'];
        $stmt->execute([
            $saveId,
            'user_anon',
            $state['state_version'],
            $seed,
            json_encode($state),
            time()
        ]);

        return [
            'ok' => true,
            'save_id' => $saveId,
            'full_state' => $state
        ];
    }

    public function handle(array $body): array
    {
        $pdo = Db::get();
        $saveId = $body['save_id'] ?? null;
        if (!$saveId) return ['ok' => false, 'error' => 'missing_save_id'];

        $turnId = $body['turn_id'] ?? null;
        if (!$turnId) return ['ok' => false, 'error' => 'missing_turn_id'];

        // Idempotência: se já processou, retorna estado atual
        $check = $pdo->prepare("SELECT 1 FROM processed_turns WHERE id=?");
        $check->execute([$turnId]);
        if ($check->fetchColumn()) {
            $row = $pdo->query("SELECT state_json FROM saves WHERE id=" . $pdo->quote($saveId))->fetch(PDO::FETCH_ASSOC);
            $state = json_decode($row['state_json'], true);
            return [
                'ok' => true,
                'state_version' => $state['state_version'],
                'full_state' => $state
            ];
        }

        // Carrega save atual
        $row = $pdo->query("SELECT * FROM saves WHERE id=" . $pdo->quote($saveId))->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['ok' => false, 'error' => 'save_not_found'];

        $state = json_decode($row['state_json'], true);
        $clientVersion = (int)($body['state_version'] ?? -1);

        if ($clientVersion !== $state['state_version']) {
            return [
                'ok' => false,
                'error' => 'version_mismatch',
                'state_version' => $state['state_version'],
                'full_state' => $state
            ];
        }

        // Usa o motor novo pra processar o turno
        $storage = new FileStorage(sys_get_temp_dir() . "/{$saveId}.json");
        $storage->save($state);

        $game = new Game($storage);
        $result = $game->processTurn($body);
        $newState = $result['full_state'];

        // Persiste no banco
        $pdo->beginTransaction();
        $upd = $pdo->prepare("
            UPDATE saves SET state_version=?, state_json=?, updated_at=? WHERE id=?
        ");
        $upd->execute([
            $newState['state_version'],
            json_encode($newState),
            time(),
            $saveId
        ]);

        $ins = $pdo->prepare("
            INSERT INTO processed_turns (id, save_id, state_version_applied, created_at)
            VALUES (?, ?, ?, ?)
        ");
        $ins->execute([$turnId, $saveId, $newState['state_version'], time()]);
        $pdo->commit();

        return [
            'ok' => true,
            'state_version' => $newState['state_version'],
            'full_state' => $newState,
            'messages' => []
        ];
    }
}
