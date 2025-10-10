export type GameState = {
  seed: number;
  state_version: number;
  player: { x: number; y: number; hp: number };
  map: { width: number; height: number; tiles: string }; // lines separated by \n
  items: Array<{ id: string; x: number; y: number; name: string }>;
  log: string[];
};

export type Action =
  | { type: "MOVE"; dx: number; dy: number }
  | { type: "WAIT" };
