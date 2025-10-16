import { useEffect, useRef, useState } from "react";
import { GameClient } from "./app/GameClient";
import { AsciiView } from "./engine/asciiRenderer";
import "./styles/App.css";

const gc = new GameClient();

export default function App() {
  const [state, setState] = useState(gc.state);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [menuMode, setMenuMode] = useState<"menu" | "new" | "load" | "playing">("menu");
  const [saves, setSaves] = useState<
    { id: string; seed: number; version: number; updated_at: string }[]
  >([]);
  const flushing = useRef(false);

  // ======================
  // FUNÇÕES DE MENU
  // ======================
  async function startNewGame() {
    try {
      setMenuMode("new");
      setLoading(true);
      setError(null);

      const s = await gc.newGame();
      if (s) {
        setState({ ...s });
        setMenuMode("playing");
      } else {
        setError("⚠️ Falha ao iniciar o jogo.");
      }
    } catch (err) {
      console.error("Erro ao iniciar jogo:", err);
      setError("❌ Problema de conexão com o servidor.");
    } finally {
      setLoading(false);
    }
  }

  async function loadSaves() {
    try {
      setMenuMode("load");
      setLoading(true);
      setError(null);

      const res = await fetch("http://localhost:8000/api/list-saves");
      const json = await res.json();
      if (json.ok) {
        setSaves(json.saves || []);
      } else {
        setError("❌ Erro ao listar saves.");
      }
    } catch (err) {
      console.error(err);
      setError("❌ Erro ao buscar saves.");
    } finally {
      setLoading(false);
    }
  }

  async function loadGame(saveId: string) {
    try {
      setLoading(true);
      const res = await fetch("http://localhost:8000/api/load-game", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ save_id: saveId }),
      });
      const json = await res.json();
      if (json.ok && json.full_state) {
        gc.saveId = saveId;
        gc.state = json.full_state;
        setState(json.full_state);
        setMenuMode("playing");
      } else {
        setError("⚠️ Save não encontrado.");
      }
    } catch (err) {
      console.error(err);
      setError("❌ Falha ao carregar jogo.");
    } finally {
      setLoading(false);
    }
  }

  // ======================
  // CONTROLE DE INPUT
  // ======================
  useEffect(() => {
    const onKey = async (e: KeyboardEvent) => {
      if (menuMode !== "playing" || !state || !gc.state || !gc.saveId) return;

      if (state.in_combat && !["attack", "defend", "flee"].includes(e.key.toLowerCase())) {
        return;
      }

      let acted = false;
      const key = e.key.toLowerCase();

      if (["arrowup", "w"].includes(key)) {
        gc.queue({ type: "MOVE", dx: 0, dy: -1 });
        acted = true;
      } else if (["arrowdown", "s"].includes(key)) {
        gc.queue({ type: "MOVE", dx: 0, dy: 1 });
        acted = true;
      } else if (["arrowleft", "a"].includes(key)) {
        gc.queue({ type: "MOVE", dx: -1, dy: 0 });
        acted = true;
      } else if (["arrowright", "d"].includes(key)) {
        gc.queue({ type: "MOVE", dx: 1, dy: 0 });
        acted = true;
      } else if ([".", " "].includes(key)) {
        gc.queue({ type: "WAIT" });
        acted = true;
      }

      if (acted) {
        setState(gc.state ? { ...gc.state } : null);
        if (!flushing.current) {
          flushing.current = true;
          try {
            const s = await gc.flush();
            if (s) setState({ ...s });
          } finally {
            flushing.current = false;
          }
        }
      }
    };

    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [state, menuMode]);

  // ======================
  // AUTO RELOAD AO MORRER 💀
  // ======================
  useEffect(() => {
    if (state?.game_over) {
      const delay = (state.reload_after ?? 2) * 1000;
      console.log(`💀 Game over! Recarregando em ${delay / 1000}s...`);
      const timer = setTimeout(() => {
        window.location.reload();
      }, delay);
      return () => clearTimeout(timer);
    }
  }, [state?.game_over, state?.reload_after]);

  // ======================
  // TELAS DO MENU
  // ======================
  if (menuMode === "menu") {
    return (
      <div style={{ textAlign: "center", color: "#0f0", marginTop: "20vh" }}>
        <h1>🧙 ASCII Rogue</h1>
        <button onClick={startNewGame} style={btnStyle}>🆕 Novo Jogo</button>
        <button onClick={loadSaves} style={btnStyle}>💾 Carregar Jogo</button>
      </div>
    );
  }

  if (menuMode === "load") {
    return (
      <div style={{ textAlign: "center", color: "#0f0", marginTop: "15vh" }}>
        <h2>💾 Seus Saves</h2>
        {loading && <p>⏳ Carregando...</p>}
        {!loading && saves.length === 0 && <p>Nenhum save encontrado.</p>}
        <ul style={{ listStyle: "none", padding: 0 }}>
          {saves.map((s) => (
            <li key={s.id} style={{ margin: "10px 0" }}>
              <button
                onClick={() => loadGame(s.id)}
                style={{ ...btnStyle, width: "60%" }}
              >
                {s.id.substring(0, 12)} | Seed {s.seed} | Turno {s.version} | {s.updated_at}
              </button>
            </li>
          ))}
        </ul>
        <button onClick={() => setMenuMode("menu")} style={btnStyle}>⬅️ Voltar</button>
      </div>
    );
  }

  // ======================
  // TELAS DE ESTADO (loading / erro / game over)
  // ======================
  if (loading && menuMode !== "menu" && menuMode !== "load") {
    return (
      <div style={{ color: "#0f0", textAlign: "center", marginTop: "20vh" }}>
        ⏳ Carregando...
        {error && (
          <>
            <br />
            <br />
            <span style={{ color: "#ff5555" }}>{error}</span>
          </>
        )}
      </div>
    );
  }

  if (error) {
    return (
      <div style={{ color: "#ff5555", textAlign: "center", marginTop: "20vh" }}>
        {error}
        <br />
        <button
          onClick={() => window.location.reload()}
          style={btnStyle}
        >
          🔄 Tentar novamente
        </button>
      </div>
    );
  }

  if (state?.game_over) {
    return (
      <div
        style={{
          color: "red",
          textAlign: "center",
          fontFamily: "Courier New",
          fontSize: 24,
          marginTop: "20vh",
        }}
      >
        💀 Você foi derrotado!
        <br />
        <br />
        Reiniciando em alguns segundos...
      </div>
    );
  }

  // ======================
  // RENDER COMBATE ⚔️
  // ======================
  if (state?.in_combat && state.combat) {
    const handleCombat = async (action: "attack" | "defend" | "flee") => {
      try {
        setLoading(true);
        gc.queue({ type: "COMBAT", action });
        const s = await gc.flush();
        if (s) setState({ ...s });
      } catch {
        setError("⚠️ Falha ao processar ação de combate.");
      } finally {
        setLoading(false);
      }
    };

    const combat = state.combat;
    return (
      <div className="combat-screen">
        <pre
          style={{
            color: "#0f0",
            textAlign: "center",
            fontFamily: "Courier New",
            fontSize: 20,
          }}
        >
          ⚔️ Combate iniciado! Turno {combat.turn}
          {"\n\n"}
          Você: ❤️ {combat.player_hp} HP{"\n\n"}
          Inimigo: 💢 {combat.enemy_hp} HP{"\n\n"}
          {"Sorte do turno 🍀: "}
          <span
            style={{
              color:
                (combat.luck ?? 0) >= 8
                  ? "#00ff88"
                  : (combat.luck ?? 0) >= 5
                  ? "#ffff66"
                  : "#ff5555",
            }}
          >
            {combat.luck ?? "?"}
          </span>
          /10{"\n\n"}
          {combat.log.slice(-4).join("\n")}
        </pre>

        <div className="combat-actions">
          <button onClick={() => handleCombat("attack")}>⚔️ Atacar</button>
          <button onClick={() => handleCombat("defend")}>🛡️ Defender</button>
          <button onClick={() => handleCombat("flee")}>🏃 Fugir</button>
        </div>
      </div>
    );
  }

  // ======================
  // RENDER GAME NORMAL 🧭
  // ======================
  if (!state || !state.player || !state.map) {
    return (
      <div style={{ color: "#0f0", textAlign: "center" }}>
        Carregando… relaxa, vai funcionar.
      </div>
    );
  }

  const hp = state.player.hp ?? 0;
  const turn = state.state_version ?? 0;
  const log = Array.isArray(state.log) ? state.log.slice(-10).join("\n") : "";

  return (
    <div className="app-container">
      <div className="ascii-map">
        <AsciiView tiles={state.map} player={state.player} />
      </div>
      <div className="sidebar">
        <div>
          <strong>HP:</strong> {hp}
        </div>
        <div>
          <strong>Turn:</strong> {turn}
        </div>
        <div style={{ marginTop: 12 }}>
          <strong>Log</strong>
          <pre>{log || "Sem eventos ainda."}</pre>
        </div>
        <div className="hint">
          Setas/WASD para mover, ponto ou espaço para esperar.
        </div>
      </div>
    </div>
  );
}

// ======================
// ESTILO BASE DOS BOTÕES
// ======================
const btnStyle: React.CSSProperties = {
  background: "none",
  border: "1px solid #0f0",
  color: "#0f0",
  fontSize: "18px",
  padding: "10px 20px",
  margin: "10px",
  cursor: "pointer",
  fontFamily: "Courier New, monospace",
};
