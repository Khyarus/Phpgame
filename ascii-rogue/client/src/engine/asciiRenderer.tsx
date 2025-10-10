import React from "react";
type Props = { tiles: string | string[][]; player: { x: number; y: number } };

export function AsciiView({ tiles, player }: Props) {
  // fallback durante carregamento
  if (!tiles || !player) {
    return (
      <pre
        style={{
          fontFamily: "Courier New, monospace",
          fontSize: 20,
          lineHeight: "20px",
          margin: 0,
          userSelect: "none",
          color: "#0f0",
          textAlign: "center",
        }}
      >
        Carregando mapa…
      </pre>
    );
  }

  // converte matriz em string, se necessário
  const text =
    typeof tiles === "string"
      ? tiles
      : tiles.map(r => r.join("")).join("\n");

  // insere o @ do jogador
  const rows = text.split("\n");
  const rendered = rows
    .map((row, y) => {
      const chars = row.split("");
      if (y === player.y) {
        const idx = player.x;
        if (idx >= 0 && idx < chars.length) chars[idx] = "%";
      }
      return chars.join("");
    })
    .join("\n");

  // substitui o marcador % por um span estilizado
  const html = rendered.replace(
    /%/g,
    '<span class="player">@</span>'
  );

  return (
    <pre
      className="ascii-text"
      style={{
        fontFamily: "Courier New, monospace",
        fontSize: 24,
        lineHeight: "22px",
        margin: 0,
        color: "#fff",
        textAlign: "center",
        userSelect: "none",
      }}
      dangerouslySetInnerHTML={{ __html: html }}
    />
  );
}
