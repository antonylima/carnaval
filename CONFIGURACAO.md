# Configuração — Site do Carnaval de Fortaleza

Programação do pré-carnaval/carnaval de Fortaleza, com filtro por dia e
bairro, contador de acessos e botão de Uber no card. Projeto da
Frequência Fortaleza.

## Arquitetura

O site e o banco ficam em hospedagens diferentes, ligados por uma API
simples:

```
carnaval.wuaze.com (InfinityFree)          Hostinger
┌─────────────────────────────┐            ┌──────────────────────────────┐
│ index.php                   │  HTTPS     │ api-carnaval/eventos.php     │
│  busca o JSON da API ───────┼───────────▶│  lê a tabela `carnaval`      │
│  e monta os cards           │◀───────────┤  e responde JSON             │
└─────────────────────────────┘            └──────────────┬───────────────┘
                                                          │ MySQL
                                               ┌──────────▼───────────────┐
                                               │ banco raw/pré-produção   │
                                               │ tabela `carnaval`        │
                                               └──────────▲───────────────┘
                                                          │ INSERT
                                               n8n ◀── bot do Telegram
```

**Por que a API?** A InfinityFree (onde fica o domínio
`carnaval.wuaze.com`) só libera conexões de saída nas portas 80, 443 e
587 — a porta 3306 do MySQL é bloqueada, então o site não consegue
conectar direto num banco remoto. A API roda na Hostinger, junto do
banco, e entrega os eventos por HTTPS (porta 443, liberada).

## Estrutura do repositório

```
index.php        site (cards, filtros, contador) — vai pro wuaze
visitas.php      contador de acessos — vai pro wuaze
visitas.txt      arquivo do contador — vai pro wuaze
.htaccess        protege o .env no wuaze
api/eventos.php  API que lê a tabela e entrega JSON — vai pra Hostinger
.env.example     modelo dos dois .env (site e API)
CONFIGURACAO.md  este arquivo
```

## Onde sobe cada parte

### Site — carnaval.wuaze.com (InfinityFree, pasta `htdocs`)

- `index.php`, `visitas.php`, `visitas.txt`, `.htaccess`
- `.env` ao lado do `index.php`, com uma linha só:

  ```
  API_URL="https://seudominio.com.br/api-carnaval/eventos.php"
  ```

### API — Hostinger, isolada dentro do Somnacity

Só a pasta da API, sem subdomínio novo e sem tocar nos arquivos do
Somnacity:

```
api-carnaval/
├── eventos.php   (o api/eventos.php deste repositório)
├── .env          credenciais do banco (DB_*)
└── .htaccess     protege o .env
```

`.htaccess` da pasta:

```apache
<Files ".env">
  Require all denied
</Files>
```

`.env` da API (o `eventos.php` também aceita o `.env` um nível acima
da pasta, fora da área pública):

```
DB_HOST=localhost
DB_PORT=3306
DB_NAME=nome_do_banco
DB_USER=usuario_do_banco
DB_PASS="senha_do_banco"
```

Nunca envie `.env` ao GitHub — ele está no `.gitignore`. O
`.env.example` deste repositório traz o modelo dos dois lados:
`API_URL` é só do site; `DB_*` é só da API.

## Banco de dados

Tabela `carnaval` no banco raw/pré-produção da Hostinger:

```sql
CREATE TABLE IF NOT EXISTS carnaval (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(255) NOT NULL,
    data_evento DATE NOT NULL,
    hora VARCHAR(20) NOT NULL,
    bairro VARCHAR(120) NOT NULL,
    local VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_carnaval_data_bairro (data_evento, bairro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

A API entrega só os eventos de hoje em diante
(`data_evento >= CURDATE()`), ordenados por data, nos campos
`nome`, `data_evento`, `hora`, `bairro` e `local`. É programação
pública: a API não tem autenticação e não expõe nenhum outro campo.

## Carga da programação

Quando a programação real do pré-carnaval sair, a carga entra pelo bot
do Telegram, num fluxo exclusivo do n8n que só mexe nesta tabela:

```sql
INSERT INTO carnaval (nome, data_evento, hora, bairro, local) VALUES
('Nome do bloco/atração', '2027-01-16', '18h', 'Centro', 'Praça do Ferreira');
```

Antes de carregar, conferir duplicidade (mesmo nome + data + local) e,
depois, abrir o site pra confirmar que os cards apareceram.

## Requisitos

- PHP com PDO e PDO_MySQL (lado da API).
- MySQL ou MariaDB (Hostinger).
- Apache com suporte a `.htaccess` nos dois lados.

Não é necessário Composer nem instalar bibliotecas. O deploy é manual:
subir os arquivos de cada lado conforme a seção acima.
