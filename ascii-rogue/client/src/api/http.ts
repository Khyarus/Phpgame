export async function post<T>(url: string, body: any): Promise<T | null> {
  const res = await fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
  });

  // tenta ler como texto primeiro
  const text = await res.text();

  if (!text) {
    console.warn(`⚠️ Resposta vazia de ${url}`);
    return null;
  }

  try {
    const json = JSON.parse(text);
    return json as T;
  } catch (err) {
    console.error(`❌ Erro ao parsear JSON de ${url}:`, err, text);
    return null;
  }
}
