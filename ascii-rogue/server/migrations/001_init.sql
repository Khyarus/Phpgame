-- ============================================================
-- 🧙 ASCII Rogue — Estrutura Inicial do Banco de Dados
-- Banco: ascii_rogue
-- Arquivo: migrations/001_init.sql
-- ============================================================

-- =========================
-- Tabela principal: saves
-- =========================
CREATE TABLE IF NOT EXISTS saves (
  id VARCHAR(64) PRIMARY KEY,                 -- ID único do save (ex: "save_6710089e9e4e2")
  seed INT NOT NULL,                          -- Seed do mapa
  state_version INT DEFAULT 1,                -- Versão incremental do estado
  player_x INT NOT NULL,
  player_y INT NOT NULL,
  player_hp INT NOT NULL,
  in_combat BOOLEAN DEFAULT 0,
  game_over BOOLEAN DEFAULT 0,
  map LONGTEXT NOT NULL,                      -- Mapa completo (por enquanto)
  log JSON,                                   -- Log de eventos em formato JSON
  last_combat_x INT NULL,
  last_combat_y INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================
-- Tabela de inimigos
-- =========================
CREATE TABLE IF NOT EXISTS enemies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  save_id VARCHAR(64) NOT NULL,
  x INT NOT NULL,
  y INT NOT NULL,
  FOREIGN KEY (save_id) REFERENCES saves(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================
-- Tabela de power-ups
-- =========================
CREATE TABLE IF NOT EXISTS powerups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  save_id VARCHAR(64) NOT NULL,
  x INT NOT NULL,
  y INT NOT NULL,
  FOREIGN KEY (save_id) REFERENCES saves(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================
-- Tabela de combates em andamento
-- =========================
CREATE TABLE IF NOT EXISTS combats (
  save_id VARCHAR(64) PRIMARY KEY,
  player_hp INT,
  enemy_hp INT,
  turn INT,
  log JSON,
  FOREIGN KEY (save_id) REFERENCES saves(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================
-- (Opcional futuro) Tabela de usuários
-- =========================
-- CREATE TABLE IF NOT EXISTS users (
--   id INT AUTO_INCREMENT PRIMARY KEY,
--   username VARCHAR(50) UNIQUE NOT NULL,
--   password_hash VARCHAR(255),
--   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- Fim do arquivo 001_init.sql
-- ============================================================
