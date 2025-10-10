<?php
namespace Http\Controllers;

use Storage\Db;
use Game\Engine;
use PDO;

final class TurnController {
  public function newGame(array $body): array {
    $pdo = Db::get();
    $saveId = $body['save_id'] ?? bin2hex(random_bytes(8));
    $seed = (int)($body['seed'] ?? random_int(1, PHP_INT_MAX));
    $state = Engine::newGame($saveId, $seed);

    $stmt = $pdo->prepare("INSERT INTO saves (id,user_id,state_version,seed,state_json,updated_at)
                           VALUES (?,?,?,?,?,?)");
    $stmt->execute([
      $saveId, 'user_anon', $state['state_version'], $seed, json_encode($state), time()
    ]);
    return ['ok'=>true,'save_id'=>$saveId,'full_state'=>$state];
  }

  public function handle(array $body): array {
    $pdo = Db::get();
    $saveId = $body['save_id'] ?? null;
    if (!$saveId) return ['ok'=>false,'error'=>'missing_save_id'];

    // idempotência
    $turnId = $body['turn_id'] ?? null;
    if (!$turnId) return ['ok'=>false,'error'=>'missing_turn_id'];

    $check = $pdo->prepare("SELECT 1 FROM processed_turns WHERE id=?");
    $check->execute([$turnId]);
    if ($check->fetchColumn()) {
      // Já processado: retorna estado atual
      $row = $pdo->query("SELECT state_json FROM saves WHERE id=".$pdo->quote($saveId))->fetch(PDO::FETCH_ASSOC);
      $state = json_decode($row['state_json'], true);
      return ['ok'=>true,'state_version'=>$state['state_version'],'full_state'=>$state];
    }

    $row = $pdo->query("SELECT * FROM saves WHERE id=".$pdo->quote($saveId))->fetch(PDO::FETCH_ASSOC);
    if (!$row) return ['ok'=>false,'error'=>'save_not_found'];

    $state = json_decode($row['state_json'], true);
    $clientVersion = (int)($body['state_version'] ?? -1);
    if ($clientVersion !== $state['state_version']) {
      // cliente desatualizado: manda full_state autoritativo
      return ['ok'=>false,'error'=>'version_mismatch','state_version'=>$state['state_version'],'full_state'=>$state];
    }

    $actions = $body['actions'] ?? [];
    $newState = \Game\Engine::applyTurn($state, $actions);

    $pdo->beginTransaction();
    $upd = $pdo->prepare("UPDATE saves SET state_version=?, state_json=?, updated_at=? WHERE id=?");
    $upd->execute([$newState['state_version'], json_encode($newState), time(), $saveId]);

    $ins = $pdo->prepare("INSERT INTO processed_turns (id, save_id, state_version_applied, created_at) VALUES (?,?,?,?)");
    $ins->execute([$turnId, $saveId, $newState['state_version'], time()]);
    $pdo->commit();

    return ['ok'=>true,'state_version'=>$newState['state_version'],'full_state'=>$newState,'messages'=>[]];
  }
}
