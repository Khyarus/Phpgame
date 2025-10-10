CREATE TABLE users (
  id TEXT PRIMARY KEY,
  created_at INTEGER NOT NULL
);

CREATE TABLE saves (
  id TEXT PRIMARY KEY,
  user_id TEXT NOT NULL,
  state_version INTEGER NOT NULL DEFAULT 0,
  seed INTEGER NOT NULL,
  state_json TEXT NOT NULL,
  updated_at INTEGER NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE processed_turns (
  id TEXT PRIMARY KEY,
  save_id TEXT NOT NULL,
  state_version_applied INTEGER NOT NULL,
  created_at INTEGER NOT NULL,
  FOREIGN KEY (save_id) REFERENCES saves(id)
);
