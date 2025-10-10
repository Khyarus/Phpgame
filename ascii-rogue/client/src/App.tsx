import React, { useEffect, useRef, useState } from "react";
import { GameClient } from "./app/GameClient";
import { AsciiView } from "./engine/asciiRenderer";
import "./styles/App.css";

const gc = new GameClient();

export default function App() {
  const [state, setState] = useState(gc.state);
  const flushing = useRef(false);

  useEffect(() => {
    (async () => {
      try {
        const s = await gc.newGame();
        if (s) setState({ ...s });
      } catch (err) {
        console.error("Erro ao iniciar jogo:", err);
      }
    })();
  }, []);

  useEffect(() => {
    const onKey = async (e: KeyboardEvent) => {
      if (!state || !gc.state || !gc.saveId) return;
      let acted = false;
      const key = e.key.toLowerCase();

      if (["arrowup", "w"].includes(key)) { gc.queue({ type: "MOVE", dx: 0, dy: -1 }); acted = true; }
      else if (["arrowdown", "s"].includes(key)) { gc.queue({ type: "MOVE", dx: 0, dy: 1 }); acted = true; }
      else if (["arrowleft", "a"].includes(key)) { gc.queue({ type: "MOVE", dx: -1, dy: 0 }); acted = true; }
      else if (["arrowright", "d"].includes(key)) { gc.queue({ type: "MOVE", dx: 1, dy: 0 }); acted = true; }
      else if ([".", " "].includes(key)) { gc.queue({ type: "WAIT" }); acted = true; }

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
  }, [state]);

  if (!state || !state.player || !state.map) {
    return <div style={{ color: "#0f0", textAlign: "center" }}>Carregando… relaxa, vai funcionar.</div>;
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
        <div><strong>HP:</strong> {hp}</div>
        <div><strong>Turn:</strong> {turn}</div>
        <div style={{ marginTop: 12 }}>
          <strong>Log</strong>
          <pre>{log || "Sem eventos ainda."}</pre>
        </div>
        <div className="hint">Setas/WASD para mover, ponto ou espaço para esperar.</div>
      </div>
    </div>
  );
}
