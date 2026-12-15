<?php
/**
 * Conexão MySQL usando as configurações do arquivo .env.
 * Não requer bibliotecas externas.
 */
function conectarBanco(): PDO
{
    $arquivoEnv = __DIR__ . '/.env';

    if (!is_file($arquivoEnv)) {
        throw new RuntimeException('Arquivo .env não encontrado. Crie-o a partir de .env.example.');
    }

    $config = parse_ini_file($arquivoEnv, false, INI_SCANNER_RAW);

    if ($config === false) {
        throw new RuntimeException('Não foi possível ler o arquivo .env.');
    }

    $obrigatorias = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'];
    foreach ($obrigatorias as $chave) {
        if (!array_key_exists($chave, $config)) {
            throw new RuntimeException("Configuração ausente no .env: {$chave}");
        }
    }

    $porta = $config['DB_PORT'] ?? '3306';
    $dsn = "mysql:host={$config['DB_HOST']};port={$porta};dbname={$config['DB_NAME']};charset=utf8mb4";

    return new PDO($dsn, $config['DB_USER'], $config['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
