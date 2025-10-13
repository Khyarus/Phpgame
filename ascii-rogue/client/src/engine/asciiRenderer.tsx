type Props = {
  tiles: string | string[][];
  player: { x: number; y: number };
};

export function AsciiView({ tiles, player }: Props) {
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

  const text =
    typeof tiles === "string" ? tiles : tiles.map(r => r.join("")).join("\n");
  const rows = text.split("\n");
  const centerY = Math.floor(rows.length / 2);
  const centerX = Math.floor(rows[0].length / 2);

  return (
    <pre
      className="ascii-text"
      style={{
        display: "inline-block",
        backgroundColor: "black",
        color: "#ccc",
        fontFamily: "Courier New, monospace",
        fontSize: 24,
        lineHeight: "22px",
        margin: 0,
        padding: 12,
        userSelect: "none",
        textAlign: "center",
        border: "1px solid #0f0",
        boxShadow: "0 0 25px #0f05",
      }}
    >
      {rows.map((row, y) => (
        <div key={y}>
          {row.split("").map((ch, x) => {
            // o jogador sempre no centro do mapa visível
            if (y === centerY && x === centerX)
              return (
                <span key={x} style={{ color: "#0f0", fontWeight: "bold" }}>
                  @
                </span>
              );

            if (ch === "R")
              return (
                <span key={x} style={{ color: "#f00", fontWeight: "bold" }}>
                  R
                </span>
              );

            if (ch === "G")
              return (
                <span key={x} style={{ color: "#ff0", fontWeight: "bold" }}>
                  G
                </span>
              );

            return <span key={x}>{ch}</span>;
          })}
        </div>
      ))}
    </pre>
  );
}
