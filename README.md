# 🧙 ASCII Rogue — Mini Jogo Procedural em PHP + React

Um pequeno jogo de exploração em estilo *roguelike ASCII*, rodando direto no navegador.  
O **frontend** é feito em **React + TypeScript**, e o **backend** em **PHP 8.2** com **XAMPP**.  
O mapa é **gerado proceduralmente** e o jogador (`@`) pode se mover com as teclas **WASD / setas**.

---

## 🧩 Estrutura do Projeto

```
ascii-rogue/
├── client/                # Frontend React + TypeScript
│   ├── src/
│   │   ├── App.tsx
│   │   ├── app/GameClient.ts
│   │   ├── engine/asciiRenderer.tsx
│   │   └── ...
│   ├── index.html
│   ├── package.json
│   └── vite.config.ts
│
├── server/                # Backend em PHP
│   ├── public/index.php   # API principal
│   └── var/last_state.json (gerado automaticamente)
│
├── .gitignore
└── README.md
```

---

## 💡 Ideia do Projeto

Este é um jogo **ASCII procedural** estilo *roguelike*.  
O mapa é gerado pelo servidor em PHP a partir de uma *seed aleatória*.  
Cada movimento do jogador é enviado ao backend, que atualiza o estado e devolve apenas o trecho visível do mapa (janela 15x15).  

### ✨ Características
- Geração procedural de mapas **1000×1000 blocos**  
- Posição persistida localmente em `var/last_state.json`  
- Jogador representado por **@** (verde neon)  
- Interface estilo **terminal retrô** (verde fosforescente)  
- Comunicação **cliente-servidor via JSON**

---

## ⚙️ Requisitos

### 🔧 Backend (PHP)
- **XAMPP** instalado (PHP 8.2 ou superior)  
- Servidor Apache ativo  
- Projeto clonado dentro da pasta:
  ```
  C:\xampp\htdocs\
  ```
  ou  
  ```
  /opt/lampp/htdocs/  # no Linux
  ```
- A API será acessada via:
  ```
  http://localhost/ascii-rogue/server/public/
  ```
  *(ou use `php -S localhost:8000` para rodar via CLI)*

### 💻 Frontend (Node.js)
- **Node.js 18+**
- **npm** ou **yarn**
- Rodando com **Vite** (modo desenvolvimento)

---

## 🚀 Como Rodar Localmente

### 🖥️ 1. Clonar o repositório

Clone o projeto **dentro da pasta do XAMPP**:

```bash
cd C:\xampp\htdocs
git clone https://github.com/seuusuario/ascii-rogue.git
cd ascii-rogue
```

---

### ⚙️ 2. Iniciar o Servidor PHP (Backend)

#### ✅ Opção 1 — via XAMPP

1. Abra o **XAMPP Control Panel**
2. Inicie o módulo **Apache**
3. Acesse no navegador:
   ```
   http://localhost/ascii-rogue/server/public/api/status
   ```
   Se tudo estiver certo, verá:
   ```json
   { "ok": true, "message": "API online", "db": "missing" }
   ```

#### 🧑‍💻 Opção 2 — via terminal (modo dev PHP)

```bash
cd server/public
php -S localhost:8000
```

---

### 🧩 3. Rodar o Frontend (React)

1. Abra outro terminal e vá até o cliente:
   ```bash
   cd client
   ```

2. Instale as dependências:
   ```bash
   npm install
   ```

3. Inicie o modo de desenvolvimento:
   ```bash
   npm run dev
   ```

4. O terminal mostrará algo como:
   ```
   ➜  Local:   http://localhost:5173/
   ```

5. Abra o link no navegador — o jogo já vai se conectar com a API PHP automaticamente.

---

## 🎮 Controles do Jogo

| Tecla | Ação |
|:------|:------|
| ↑ / W | Move para cima |
| ↓ / S | Move para baixo |
| ← / A | Move para esquerda |
| → / D | Move para direita |
| `.` ou Espaço | Espera um turno |

---

## 🧱 Estrutura Técnica

### Frontend
- **React + TypeScript + Vite**
- `AsciiView` desenha o mapa com caracteres monoespaçados
- Interface **verde neon** com aparência de terminal antigo

### Backend
- **PHP puro (sem frameworks)**
- Endpoints principais:
  - `/api/new-game` → cria novo jogo
  - `/api/turn` → processa movimentos
  - `/api/status` → verifica status do servidor
- Estado salvo localmente em `server/var/last_state.json`

---

## 🧮 Próximos Passos

- [x] Adicionar *inimigos* (letras coloridas)
- [x] Objetivos besta só pra ter oque fazer
- [x] Implementar sistema de *turno e HP* funcional
- [ ] Organização do código em funções separadas
- [ ] Geração de biomas por *seed* / mudança do algoritmo de geração
- [ ] Persistência via **SQLite**
- [ ] Efeitos de som e interface CRT
- [ ] Aceito sugestões

---

## 🧠 Créditos

Desenvolvido com 🧠 + ☕ eu tenho algum tipo de insanidade mental, mas eu to me divertindo muito