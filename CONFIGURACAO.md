# Configuração da aplicação

## 1. Criar o banco MySQL

No phpMyAdmin da hospedagem, selecione o banco de dados criado para o site e importe o arquivo `database/schema.sql`.

O script cria a tabela `eventos` e cadastra os 83 eventos que antes estavam fixos no JavaScript da página.

## 2. Configurar a conexão

Na hospedagem, copie `.env.example` para um arquivo chamado `.env`, na mesma pasta de `index.php`, e preencha:

- `DB_HOST`: servidor MySQL informado pela hospedagem.
- `DB_PORT`: normalmente `3306`.
- `DB_NAME`: nome do banco.
- `DB_USER`: usuário do banco.
- `DB_PASS`: senha do banco.

Não envie o arquivo `.env` ao GitHub. Ele já está listado no `.gitignore`. O arquivo `.htaccess` bloqueia o acesso HTTP direto ao `.env`.

## 3. Requisitos

- PHP com as extensões PDO e PDO_MySQL habilitadas.
- MySQL ou MariaDB.
- Apache com suporte a `.htaccess`.

Não é necessário Composer nem instalar bibliotecas.
