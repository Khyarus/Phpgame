import type { GameState, Action } from "../engine/types";
import { post } from "../api/http";
import { XorShift32 } from "../engine/rng";

export class GameClient {
  state: GameState | null = null;
  pending: Action[] = [];
  saveId: string | null = null;
  rng: XorShift32 | null = null;
  baseUrl = "http://localhost:8000";

  async newGame(seed?: number) {
    const res = await post<{ok:boolean; save_id:string; full_state: GameState}>(`${this.baseUrl}/api/new-game`, { seed });
    this.saveId = res.save_id;
    this.state = res.full_state;
    this.rng = new XorShift32(this.state.seed);
    return this.state;
  }

  queue(a: Action) {
    this.pending.push(a);
    // pequena simulação otimista local: só aplica MOVE visualmente
    if (!this.state) return;
    const s = this.state;
    for (const act of [a]) {
      if (act.type === "MOVE") {
        const nx = s.player.x + act.dx;
        const ny = s.player.y + act.dy;
        // validações leves, servidor manda a verdade depois
        s.player.x = nx; s.player.y = ny;
      }
    }
  }

  async flush(): Promise<GameState> {
    // segurança: evita crash se o jogo ainda não iniciou
    if (!this.state || !this.saveId) {
      console.warn("flush() chamado sem state válido, ignorando.");
      return this.state ?? ({} as GameState);
    }

    const turnId = crypto.randomUUID();

    try {
      const res = await post<any>(`${this.baseUrl}/api/turn`, {
        save_id: this.saveId,
        turn_id: turnId,
        state_version: this.state.state_version,
        actions: this.pending,
      });

      if (!res) {
        console.warn("Resposta vazia do servidor no flush().");
        return this.state;
      }

      // caso o servidor informe descompasso de versão
      if (!res.ok && res.error === "version_mismatch") {
        console.warn("Versão de estado divergente, recarregando full_state.");
        this.state = res.full_state ?? this.state;
        this.pending = [];
        return this.state;
      }

      // erro genérico no back-end
      if (!res.ok) {
        console.error("Erro no flush:", res.error || "turn_failed");
        return this.state;
      }

      // sucesso
      if (res.full_state) {
        this.state = res.full_state;
      } else {
        console.warn("flush() bem-sucedido mas sem full_state; mantendo estado local.");
      }

      this.pending = [];
      return this.state;
    } catch (err) {
      console.error("Erro de rede ou exceção no flush():", err);
      return this.state ?? ({} as GameState);
    }
  }
}
