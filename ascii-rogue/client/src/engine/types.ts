export type GameState = {
  seed: number;
  state_version: number;
  player: { x: number; y: number; hp: number };
  map: string;
  items?: Array<{ id: string; x: number; y: number; name: string }>;
  log: string[];

  in_combat?: boolean;
  combat?: {
    turn: number;
    enemy_hp: number;
    player_hp: number;
    enemy_id?: number;
    log: string[];
    luck?: number;
  };
  game_over?: boolean;
  reload_after?: number;
};

export type Action =
  | { type: "MOVE"; dx: number; dy: number }
  | { type: "WAIT" }
  | { type: "COMBAT"; action: "attack" | "defend" | "flee" };