<?php
/**
 * API simples da programação do Carnaval.
 *
 * Roda na Hostinger, onde está o banco (tabela `carnaval`), e entrega os
 * eventos futuros em JSON para o site carnaval.wuaze.com consumir por HTTPS
 * (a InfinityFree bloqueia conexão MySQL de saída).
 *
 * Credenciais: arquivo .env ao lado deste arquivo (ou um nível acima, fora
 * da pasta pública, se preferir), no mesmo formato do db.php:
 *   DB_HOST, DB_PORT (opcional, padrão 3306), DB_NAME, DB_USER, DB_PASS
 *
 * Resposta: lista JSON de objetos {nome, data_evento, hora, bairro, local}.
 * Sem autenticação: é programação pública. Nada além desses campos sai daqui.
 */

header('Content-Type: application/json; charset=utf-8');

try {
    $arquivoEnv = __DIR__ . '/.env';
    if (!is_file($arquivoEnv)) {
        $arquivoEnv = dirname(__DIR__) . '/.env';
    }
    if (!is_file($arquivoEnv)) {
        throw new RuntimeException('Arquivo .env não encontrado.');
    }

    $config = parse_ini_file($arquivoEnv, false, INI_SCANNER_RAW);
    if ($config === false) {
        throw new RuntimeException('Não foi possível ler o arquivo .env.');
    }

    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $chave) {
        if (!array_key_exists($chave, $config)) {
            throw new RuntimeException("Configuração ausente no .env: {$chave}");
        }
    }

    $porta = $config['DB_PORT'] ?? '3306';
    $dsn = "mysql:host={$config['DB_HOST']};port={$porta};dbname={$config['DB_NAME']};charset=utf8mb4";

    $pdo = new PDO($dsn, $config['DB_USER'], $config['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $consulta = $pdo->query(
        "SELECT nome, data_evento, hora, bairro, local
         FROM carnaval
         WHERE data_evento >= CURDATE()
         ORDER BY data_evento ASC, id ASC"
    );

    echo json_encode(
        $consulta->fetchAll(),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
} catch (Throwable $erro) {
    error_log('Erro na API de eventos: ' . $erro->getMessage());
    http_response_code(500);
    echo json_encode(['erro' => 'Não foi possível carregar a programação no momento.']);
}
