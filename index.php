<?php
require_once __DIR__ . '/visitas.php';

// Os eventos vêm da API na Hostinger (api/eventos.php), por HTTPS: a
// InfinityFree bloqueia conexão MySQL de saída, então o site não conecta
// direto no banco. A URL da API fica no .env, na chave API_URL.
try {
    $arquivoEnv = __DIR__ . '/.env';
    $config = is_file($arquivoEnv)
        ? parse_ini_file($arquivoEnv, false, INI_SCANNER_RAW)
        : false;
    $apiUrl = is_array($config) ? trim((string) ($config['API_URL'] ?? '')) : '';

    if ($apiUrl === '') {
        throw new RuntimeException('API_URL ausente no .env.');
    }

    $contexto = stream_context_create([
        'http' => [
            'timeout' => 8,
            'ignore_errors' => true,
            'header' => "Accept: application/json\r\n",
        ],
    ]);
    $resposta = @file_get_contents($apiUrl, false, $contexto);

    if ($resposta === false) {
        throw new RuntimeException('Não foi possível buscar a programação na API.');
    }

    $linhas = json_decode($resposta, true);
    if (!is_array($linhas)) {
        throw new RuntimeException('Resposta inválida da API de eventos.');
    }

    $diasSemana = [
        'Sunday' => 'Domingo',
        'Monday' => 'Segunda',
        'Tuesday' => 'Terça',
        'Wednesday' => 'Quarta',
        'Thursday' => 'Quinta',
        'Friday' => 'Sexta',
        'Saturday' => 'Sábado',
    ];

    $eventos = [];
    foreach ($linhas as $evento) {
        if (!is_array($evento) || !isset($evento['nome'], $evento['data_evento'], $evento['hora'], $evento['bairro'], $evento['local'])) {
            throw new RuntimeException('Evento inválido na resposta da API.');
        }
        $data = new DateTimeImmutable($evento['data_evento']);
        $eventos[] = [
            'nome' => $evento['nome'],
            'dataIso' => $data->format('Y-m-d'),
            'dataFmt' => $data->format('d/m') . ' (' . $diasSemana[$data->format('l')] . ')',
            'hora' => $evento['hora'],
            'bairro' => $evento['bairro'],
            'local' => $evento['local'],
        ];
    }
} catch (Throwable $erro) {
    error_log('Erro ao carregar eventos: ' . $erro->getMessage());
    http_response_code(500);
    exit('Não foi possível carregar a programação no momento. Tente novamente mais tarde.');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Carnaval Fortaleza 2027</title>
  <style>
    :root {
      --primary: #FF6B35;
      --secondary: #F7B801;
      --tertiary: #00B4D8;
      --purple: #9D4EDD;
      --pink: #FF006E;
      --background: #FFF8E7;
      --card-bg: #ffffff;
      --text: #1A1423;
      --accent: #FFD60A;
      --gradient-start: #FF006E;
      --gradient-end: #F7B801;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background-color: var(--background);
      color: var(--text);
      padding-bottom: 30px;
      min-height: 100vh;
    }

    header {
      background: linear-gradient(135deg, var(--gradient-start), var(--primary), var(--secondary), var(--gradient-end));
      color: white;
      padding: clamp(20px, 5vw, 40px) 20px;
      text-align: center;
      box-shadow: 0 8px 20px rgba(255, 107, 53, 0.3);
      position: relative;
      overflow: hidden;
    }

    header::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: repeating-linear-gradient(45deg,
          transparent,
          transparent 10px,
          rgba(255, 255, 255, 0.05) 10px,
          rgba(255, 255, 255, 0.05) 20px);
      animation: confetti 20s linear infinite;
    }

    @keyframes confetti {
      0% {
        transform: translate(0, 0) rotate(0deg);
      }

      100% {
        transform: translate(50%, 50%) rotate(360deg);
      }
    }

    /* Adereços de Carnaval */
    .confetti {
      position: fixed;
      width: 10px;
      height: 10px;
      pointer-events: none;
      z-index: 1000;
    }

    .confetti:nth-child(1) {
      left: 10%;
      animation: fall 3s linear infinite;
      animation-delay: 0s;
    }

    .confetti:nth-child(2) {
      left: 20%;
      animation: fall 3.5s linear infinite;
      animation-delay: 0.5s;
    }

    .confetti:nth-child(3) {
      left: 30%;
      animation: fall 3.2s linear infinite;
      animation-delay: 1s;
    }

    .confetti:nth-child(4) {
      left: 40%;
      animation: fall 3.8s linear infinite;
      animation-delay: 0.3s;
    }

    .confetti:nth-child(5) {
      left: 50%;
      animation: fall 3.3s linear infinite;
      animation-delay: 0.8s;
    }

    .confetti:nth-child(6) {
      left: 60%;
      animation: fall 3.6s linear infinite;
      animation-delay: 0.2s;
    }

    .confetti:nth-child(7) {
      left: 70%;
      animation: fall 3.4s linear infinite;
      animation-delay: 0.6s;
    }

    .confetti:nth-child(8) {
      left: 80%;
      animation: fall 3.7s linear infinite;
      animation-delay: 0.4s;
    }

    .confetti:nth-child(9) {
      left: 90%;
      animation: fall 3.1s linear infinite;
      animation-delay: 0.9s;
    }

    @keyframes fall {
      0% {
        top: -10%;
        transform: translateX(0) rotate(0deg);
        opacity: 1;
      }

      100% {
        top: 110%;
        transform: translateX(100px) rotate(720deg);
        opacity: 0;
      }
    }

    .decoracao-topo {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 40px;
      pointer-events: none;
      z-index: 10;
    }

    .mascara-svg {
      position: absolute;
      opacity: 0.15;
      pointer-events: none;
    }

    .mascara-1 {
      top: 20px;
      left: 5%;
      width: 60px;
      transform: rotate(-15deg);
    }

    .mascara-2 {
      top: 40px;
      right: 8%;
      width: 50px;
      transform: rotate(20deg);
    }

    .mascara-3 {
      bottom: 30px;
      left: 10%;
      width: 55px;
      transform: rotate(10deg);
    }

    @keyframes float {

      0%,
      100% {
        transform: translateY(0) rotate(0deg);
      }

      50% {
        transform: translateY(-10px) rotate(5deg);
      }
    }

    .container .mascara-svg {
      animation: float 4s ease-in-out infinite;
    }

    header h1 {
      margin-bottom: 8px;
      font-size: clamp(1.5rem, 5vw, 2.5rem);
      line-height: 1.2;
      position: relative;
      z-index: 1;
      text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
    }

    header p {
      font-size: clamp(0.9rem, 3vw, 1.1rem);
      opacity: 0.95;
      position: relative;
      z-index: 1;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: clamp(15px, 3vw, 20px);
    }

    /* Filtros */
    .filters {
      background: white;
      padding: clamp(15px, 3vw, 20px);
      border-radius: 10px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
      margin-top: clamp(-20px, -4vw, -30px);
      display: grid;
      gap: 15px;
      grid-template-columns: 1fr;
      position: relative;
      overflow: hidden;
    }

    .filters::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 150px;
      height: 150px;
      background: radial-gradient(circle, rgba(255, 107, 53, 0.1) 0%, transparent 70%);
      border-radius: 50%;
    }

    .filters::after {
      content: '';
      position: absolute;
      bottom: -30%;
      left: -5%;
      width: 120px;
      height: 120px;
      background: radial-gradient(circle, rgba(247, 184, 1, 0.1) 0%, transparent 70%);
      border-radius: 50%;
    }

    .filter-group {
      display: flex;
      flex-direction: column;
      width: 100%;
      position: relative;
      z-index: 1;
    }

    .filter-group label {
      font-size: clamp(0.85rem, 2vw, 0.9rem);
      font-weight: bold;
      margin-bottom: 6px;
      color: var(--secondary);
    }

    select {
      padding: clamp(10px, 2vw, 12px);
      border: 2px solid var(--accent);
      border-radius: 8px;
      font-size: clamp(0.9rem, 2.5vw, 1rem);
      outline: none;
      transition: border-color 0.3s;
      background: white;
      width: 100%;
    }

    select:focus {
      border-color: var(--secondary);
    }

    .btn-reset {
      padding: clamp(10px, 2vw, 12px) clamp(20px, 4vw, 24px);
      background: linear-gradient(135deg, var(--primary), var(--pink));
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
      font-size: clamp(0.9rem, 2.5vw, 1rem);
      transition: all 0.3s;
      width: 100%;
      margin-top: 5px;
      box-shadow: 0 4px 10px rgba(255, 107, 53, 0.3);
      position: relative;
      z-index: 1;
    }

    .btn-reset:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(255, 107, 53, 0.4);
    }

    .btn-reset:active {
      transform: scale(0.98);
    }

    #results-count {
      margin-top: 20px;
      font-weight: bold;
      color: #666;
      font-size: clamp(0.9rem, 2.5vw, 1rem);
      text-align: center;
    }

    /* Grid de Cards */
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(min(100%, 240px), 1fr));
      gap: 12px;
      margin-top: 16px;
    }

    .card {
      background: var(--card-bg);
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
      transition: transform 0.2s, box-shadow 0.2s;
      border-left: 4px solid var(--primary);
      border-top: 2px solid var(--accent);
      display: flex;
      flex-direction: column;
      position: relative;
    }

    .card::before {
      content: '';
      position: absolute;
      top: 0;
      right: 0;
      width: 60px;
      height: 60px;
      background: linear-gradient(135deg, var(--secondary), var(--primary));
      opacity: 0.1;
      border-radius: 0 0 0 100%;
    }

    .card:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    .card:active {
      transform: translateY(-2px);
    }

    .card-header {
      padding: 10px 12px 4px;
    }

    .card-date {
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: var(--secondary);
      font-weight: bold;
      margin-bottom: 2px;
    }

    .card-title {
      font-size: 1.05rem;
      font-weight: bold;
      color: var(--primary);
      line-height: 1.25;
      overflow-wrap: anywhere;
    }

    /* Horário e bairro dividem a primeira linha; local ocupa a largura toda */
    .card-body {
      padding: 4px 12px 10px;
      flex-grow: 1;
      display: grid;
      grid-template-columns: minmax(0, 1fr) auto;
      gap: 6px 10px;
      align-items: center;
      align-content: start;
    }

    .card-body .info-row:nth-child(1) {
      grid-column: 1;
      grid-row: 1;
    }

    .card-body .info-row:nth-child(2) {
      grid-column: 1 / -1;
      grid-row: 2;
    }

    .info-row {
      display: flex;
      align-items: center;
      gap: 6px;
      min-width: 0;
    }

    .info-row > div {
      display: flex;
      align-items: baseline;
      flex-wrap: wrap;
      gap: 2px 5px;
      min-width: 0;
    }

    .info-icon {
      flex-shrink: 0;
      color: var(--primary);
      width: 16px;
      height: 16px;
    }

    .info-text {
      font-size: 0.9rem;
      color: #555;
      line-height: 1.3;
      overflow-wrap: anywhere;
    }

    .info-label {
      font-weight: bold;
      font-size: 0.68rem;
      letter-spacing: 0.4px;
      color: #888;
      white-space: nowrap;
    }

    .badge {
      grid-column: 2;
      grid-row: 1;
      justify-self: end;
      display: inline-block;
      padding: 3px 8px;
      background: linear-gradient(135deg, var(--tertiary), var(--purple));
      color: white;
      border-radius: 20px;
      font-size: 0.72rem;
      font-weight: bold;
      white-space: nowrap;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .card-actions {
      grid-column: 1 / -1;
      grid-row: 3;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-top: 2px;
      padding-top: 8px;
      border-top: 1px solid #eee;
    }

    .btn-action {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 7px 8px;
      min-height: 38px;
      border-radius: 6px;
      text-decoration: none;
      font-size: 0.82rem;
      font-weight: bold;
      transition: transform 0.2s, opacity 0.2s;
      gap: 6px;
    }

    .btn-action:hover {
      opacity: 0.9;
      transform: translateY(-2px);
    }

    .btn-maps {
      background-color: #34A853;
      color: white;
    }

    .btn-uber {
      background-color: #000000;
      color: white;
    }

    .empty-state {
      text-align: center;
      grid-column: 1 / -1;
      padding: clamp(30px, 8vw, 50px);
      color: #888;
    }

    .empty-state h3 {
      font-size: clamp(1rem, 3vw, 1.3rem);
      line-height: 1.4;
    }

    /* Media Queries para melhor controle */
    @media (min-width: 480px) {
      .filters {
        grid-template-columns: 1fr 1fr;
      }

      .btn-reset {
        grid-column: 1 / -1;
      }
    }

    @media (min-width: 768px) {
      .filters {
        grid-template-columns: 1fr 1fr auto;
        align-items: end;
      }

      .btn-reset {
        grid-column: auto;
        width: auto;
        min-width: 150px;
      }

      #results-count {
        text-align: left;
      }
    }

    @media (min-width: 1024px) {
      .grid {
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 14px;
      }
    }

    /* Melhorias de touch para mobile */
    @media (hover: none) and (pointer: coarse) {

      select,
      .btn-reset {
        min-height: 44px;
      }

      .card:hover {
        transform: none;
      }
    }

    /* Celular: fontes maiores pra leitura confortável (desktop intacto) */
    @media (max-width: 767px) {
      .card-header {
        padding: 12px 16px 4px;
      }

      .card-date {
        font-size: 0.85rem;
      }

      .card-title {
        font-size: 1.35rem;
      }

      .card-body {
        padding: 6px 16px 12px;
        gap: 8px 10px;
      }

      .info-icon {
        width: 20px;
        height: 20px;
      }

      .info-text {
        font-size: 1.1rem;
      }

      .info-label {
        font-size: 0.8rem;
      }

      .badge {
        padding: 5px 11px;
        font-size: 0.9rem;
      }

      .btn-action {
        min-height: 44px;
        font-size: 1rem;
      }
    }

    /* Modo escuro (opcional) */
    @media (prefers-color-scheme: dark) {
      :root {
        --background: #1a1a2e;
        --card-bg: #16213e;
        --text: #eaeaea;
      }

      body {
        background-color: var(--background);
        color: var(--text);
      }

      .filters,
      .card {
        background: var(--card-bg);
      }

      select {
        background: var(--card-bg);
        color: var(--text);
      }

      .info-text {
        color: #bbb;
      }

      .card-actions {
        border-top-color: rgba(255, 255, 255, 0.12);
      }
    }
  </style>
</head>

<body>

  <!-- Confetes caindo -->
  <svg class="confetti" viewBox="0 0 10 10">
    <rect width="10" height="10" fill="#FF6B35" transform="rotate(45 5 5)" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <circle cx="5" cy="5" r="5" fill="#F7B801" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <polygon points="5,0 10,10 0,10" fill="#00B4D8" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <rect width="10" height="10" fill="#9D4EDD" transform="rotate(45 5 5)" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <circle cx="5" cy="5" r="5" fill="#FF006E" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <polygon points="5,0 10,10 0,10" fill="#FFD60A" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <rect width="10" height="10" fill="#00B4D8" transform="rotate(45 5 5)" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <circle cx="5" cy="5" r="5" fill="#FF6B35" />
  </svg>
  <svg class="confetti" viewBox="0 0 10 10">
    <polygon points="5,0 10,10 0,10" fill="#9D4EDD" />
  </svg>

  <header>
    <h1>🎭 CARNAVAL 2027 🎊</h1>
    <p>Encontre a folia em Fortaleza filtrando por dia e bairro.</p>
  </header>

  <div class="container">
    <!-- Máscaras decorativas -->
    <svg class="mascara-svg mascara-1" viewBox="0 0 100 50" fill="none">
      <path d="M10,25 Q20,10 35,15 Q50,5 65,15 Q80,10 90,25 Q85,35 75,35 Q65,40 50,35 Q35,40 25,35 Q15,35 10,25 Z"
        fill="#FF006E" opacity="0.8" />
      <ellipse cx="30" cy="25" rx="8" ry="10" fill="#1A1423" />
      <ellipse cx="70" cy="25" rx="8" ry="10" fill="#1A1423" />
      <path d="M25,20 Q30,18 35,20" stroke="#FFD60A" stroke-width="2" fill="none" />
      <path d="M65,20 Q70,18 75,20" stroke="#FFD60A" stroke-width="2" fill="none" />
      <circle cx="28" cy="24" r="2" fill="white" opacity="0.6" />
      <circle cx="68" cy="24" r="2" fill="white" opacity="0.6" />
    </svg>

    <svg class="mascara-svg mascara-2" viewBox="0 0 100 50" fill="none">
      <path d="M10,25 Q20,10 35,15 Q50,5 65,15 Q80,10 90,25 Q85,35 75,35 Q65,40 50,35 Q35,40 25,35 Q15,35 10,25 Z"
        fill="#9D4EDD" opacity="0.8" />
      <ellipse cx="30" cy="25" rx="8" ry="10" fill="#1A1423" />
      <ellipse cx="70" cy="25" rx="8" ry="10" fill="#1A1423" />
      <path d="M40,15 Q50,10 60,15" stroke="#F7B801" stroke-width="3" fill="none" />
      <circle cx="28" cy="24" r="2" fill="white" opacity="0.6" />
      <circle cx="68" cy="24" r="2" fill="white" opacity="0.6" />
    </svg>

    <svg class="mascara-svg mascara-3" viewBox="0 0 100 50" fill="none">
      <path d="M10,25 Q20,10 35,15 Q50,5 65,15 Q80,10 90,25 Q85,35 75,35 Q65,40 50,35 Q35,40 25,35 Q15,35 10,25 Z"
        fill="#00B4D8" opacity="0.8" />
      <ellipse cx="30" cy="25" rx="8" ry="10" fill="#1A1423" />
      <ellipse cx="70" cy="25" rx="8" ry="10" fill="#1A1423" />
      <path d="M20,30 Q30,28 40,30" stroke="#FFD60A" stroke-width="2" fill="none" />
      <path d="M60,30 Q70,28 80,30" stroke="#FFD60A" stroke-width="2" fill="none" />
      <circle cx="28" cy="24" r="2" fill="white" opacity="0.6" />
      <circle cx="68" cy="24" r="2" fill="white" opacity="0.6" />
    </svg>

    <div class="filters">
      <div class="filter-group">
        <label for="filter-date">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            style="display: inline-block; vertical-align: middle; margin-right: 4px;">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          Quando?
        </label>
        <select id="filter-date">
          <option value="">Todas as datas</option>
        </select>
      </div>
      <div class="filter-group">
        <label for="filter-bairro">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            style="display: inline-block; vertical-align: middle; margin-right: 4px;">
            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
            <circle cx="12" cy="10" r="3"></circle>
          </svg>
          Onde? (Bairro)
        </label>
        <select id="filter-bairro">
          <option value="">Todos os bairros</option>
        </select>
      </div>
      <button class="btn-reset" id="btn-reset">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          style="display: inline-block; vertical-align: middle; margin-right: 6px;">
          <polyline points="1 4 1 10 7 10"></polyline>
          <polyline points="23 20 23 14 17 14"></polyline>
          <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"></path>
        </svg>
        Limpar Filtros
      </button>
    </div>

    <div id="results-count"></div>

    <div class="grid" id="events-grid"></div>
  </div>

  <script>
    const eventos = <?php echo json_encode($eventos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]'; ?>;

    // Os eventos passados já são excluídos pela consulta SQL.

    eventos.sort((a, b) => a.dataIso.localeCompare(b.dataIso));

    const grid = document.getElementById('events-grid');
    const dateSelect = document.getElementById('filter-date');
    const bairroSelect = document.getElementById('filter-bairro');
    const countDiv = document.getElementById('results-count');

    function getUniqueDates(eventsList) {
      const datas = [...new Set(eventsList.map(e => JSON.stringify({ iso: e.dataIso, fmt: e.dataFmt })))];
      return datas.sort().map(d => JSON.parse(d));
    }

    function getUniqueBairros(eventsList) {
      return [...new Set(eventsList.map(e => e.bairro))].sort();
    }

    function updateSelectOptions(selectElement, options, currentValue, defaultText) {
      selectElement.innerHTML = '';
      const defaultOption = document.createElement('option');
      defaultOption.value = "";
      defaultOption.textContent = defaultText;
      selectElement.appendChild(defaultOption);

      options.forEach(opt => {
        const option = document.createElement('option');
        if (typeof opt === 'object') {
          option.value = opt.iso;
          option.textContent = opt.fmt;
        } else {
          option.value = opt;
          option.textContent = opt;
        }
        selectElement.appendChild(option);
      });

      if (currentValue && Array.from(selectElement.options).some(o => o.value === currentValue)) {
        selectElement.value = currentValue;
      } else {
        selectElement.value = "";
      }
    }

    function updateFilters() {
      const dateVal = dateSelect.value;
      const bairroVal = bairroSelect.value;

      const eventsForDate = bairroVal ? eventos.filter(e => e.bairro === bairroVal) : eventos;
      const uniqueDates = getUniqueDates(eventsForDate);
      updateSelectOptions(dateSelect, uniqueDates, dateVal, "Todas as datas");

      const eventsForBairro = dateVal ? eventos.filter(e => e.dataIso === dateVal) : eventos;
      const uniqueBairros = getUniqueBairros(eventsForBairro);
      updateSelectOptions(bairroSelect, uniqueBairros, bairroVal, "Todos os bairros");
    }

    function renderCards(items) {
      grid.innerHTML = '';
      if (items.length === 0) {
        grid.innerHTML = '<div class="empty-state"><h3>Nenhum bloco encontrado para os filtros selecionados. 😢</h3></div>';
        countDiv.textContent = '';
        return;
      }

      countDiv.textContent = `${items.length} eventos`;

      items.forEach(item => {
        const card = document.createElement('div');
        card.className = 'card';
        card.innerHTML = `
                <div class="card-header">
                    <div class="card-date">${item.dataFmt}</div>
                    <div class="card-title">${item.nome}</div>
                </div>
                <div class="card-body">
                    <div class="info-row">
                        <svg class="info-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <div>
                            <span class="info-label">HORÁRIO</span>
                            <span class="info-text">${item.hora}</span>
                        </div>
                    </div>
                    <div class="info-row">
                        <svg class="info-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <div>
                            <span class="info-label">LOCAL</span>
                            <span class="info-text">${item.local}</span>
                        </div>
                    </div>
                    <div class="badge">${item.bairro}</div>
                    
                    <div class="card-actions">
                        <a href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(item.local + ', ' + item.bairro + ', Fortaleza, CE')}" target="_blank" class="btn-action btn-maps">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            Maps
                        </a>
                        <a href="https://m.uber.com/ul/?action=setPickup&pickup=my_location&dropoff[formatted_address]=${encodeURIComponent(item.local + ', ' + item.bairro + ', Fortaleza, CE')}" target="_blank" class="btn-action btn-uber">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <path d="M12 2a10 10 0 0 1 10 10 10 10 0 0 1-10 10 10 10 0 0 1-10-10 10 10 0 0 1 10-10z" fill="white" stroke="none"/>
                                <path d="M9 12h6" stroke="black" stroke-width="2"/>
                            </svg>
                            Uber
                        </a>
                    </div>
                </div>
            `;
        grid.appendChild(card);
      });
    }

    function filterEvents() {
      const dateVal = dateSelect.value;
      const bairroVal = bairroSelect.value;

      const filtered = eventos.filter(e => {
        const matchDate = dateVal ? e.dataIso === dateVal : true;
        const matchBairro = bairroVal ? e.bairro === bairroVal : true;
        return matchDate && matchBairro;
      });

      renderCards(filtered);
    }

    function onFilterChange() {
      filterEvents();
      updateFilters();
    }

    function resetFilters() {
      dateSelect.value = "";
      bairroSelect.value = "";
      onFilterChange();
    }

    dateSelect.addEventListener('change', onFilterChange);
    bairroSelect.addEventListener('change', onFilterChange);
    document.getElementById('btn-reset').addEventListener('click', resetFilters);

    updateFilters();
    renderCards(eventos);
  </script>

</body>

</html>