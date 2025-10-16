<?php
namespace Storage;
use PDO;

final class DbStorage {
    private PDO $pdo;
    private string $saveId;

    public function __construct(PDO $pdo, string $saveId) {
        $this->pdo = $pdo;
        $this->saveId = $saveId;
    }

    /** 🔹 Salva ou atualiza o estado do jogo */
    public function save(array $state): void {
        $stmt = $this->pdo->prepare("
            INSERT INTO saves (id, user_id, state_version, seed, state_json, updated_at)
            VALUES (:id, :user_id, :state_version, :seed, :state_json, :updated_at)
            ON CONFLICT(id) DO UPDATE SET
                state_version = excluded.state_version,
                state_json = excluded.state_json,
                updated_at = excluded.updated_at
        ");

        $stmt->execute([
            ':id' => $this->saveId,
            ':user_id' => 'user_anon',
            ':state_version' => $state['state_version'] ?? 1,
            ':seed' => $state['seed'] ?? 0,
            ':state_json' => json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ':updated_at' => time(),
        ]);
    }

    /** 🔹 Carrega o estado salvo */
    public function load(): ?array {
        $stmt = $this->pdo->prepare("SELECT state_json FROM saves WHERE id = ?");
        $stmt->execute([$this->saveId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !$row['state_json']) {
            return null;
        }

        return json_decode($row['state_json'], true);
    }
}
