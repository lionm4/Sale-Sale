<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sale-Sale - Detalhes do Jogo</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div id="resultado"></div>
    
    <main class="detalhes-container">
        
        <?php
        // ============================================
        // 1. PEGA O ID DA URL
        // ============================================
        $gameID = isset($_GET['id']) ? trim($_GET['id']) : '';
        
        // Verifica se o ID é válido
        if (empty($gameID) || !is_numeric($gameID)) {
            echo '<div class="erro-container">';
            echo '  <h2>🔍 Jogo não encontrado</h2>';
            echo '  <p>ID inválido: ' . htmlspecialchars($gameID) . '</p>';
            echo '  <a href="index.php" class="btn-primary">← Voltar para a página inicial</a>';
            echo '</div>';
            include '../includes/footer.php';
            exit;
        }
        
        // ============================================
        // 2. BUSCA NA API
        // ============================================
        $proxyUrl = "http://localhost/sale-sale/api/proxy.php?endpoint=games&params=" . urlencode("id={$gameID}");

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $proxyUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Sale-Sale/1.0');
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            echo '<div class="erro-container">';
            echo '  <h2>❌ Erro na requisição</h2>';
            echo '  <p>Não foi possível acessar a API.</p>';
            echo '  <p style="font-size: 14px;">ID: ' . $gameID . ' | HTTP Code: ' . $httpCode . '</p>';
            echo '  <a href="index.php" class="btn-primary">← Voltar para a página inicial</a>';
            echo '</div>';
            include '../includes/footer.php';
            exit;
        }
        
        $dados = json_decode($response, true);
        
        if (!$dados || empty($dados['info'])) {
            echo '<div class="erro-container">';
            echo '  <h2>🎮 Jogo não encontrado</h2>';
            echo '  <p>O jogo com ID ' . $gameID . ' não existe ou não está disponível.</p>';
            echo '  <a href="index.php" class="btn-primary">← Voltar para a página inicial</a>';
            echo '</div>';
            include '../includes/footer.php';
            exit;
        }
        
        // ============================================
        // 3. EXTRAI OS DADOS
        // ============================================
        $info = $dados['info'];
        $deals = $dados['deals'] ?? [];
        
        $nome = $info['title'] ?? 'Nome desconhecido';
        $thumb = $info['thumb'] ?? '';
        $descricao = $info['description'] ?? 'Descrição não disponível.';
        ?>
        
        <!-- ============================================ -->
        <!-- EXIBIÇÃO DO JOGO -->
        <!-- ============================================ -->
        
        <div class="game-hero">
            <?php if ($thumb): ?>
                <img src="<?php echo $thumb; ?>" alt="<?php echo $nome; ?>" class="game-hero-img">
            <?php endif; ?>
            
            <div class="game-hero-info">
                <h1><?php echo htmlspecialchars($nome); ?></h1>
                <p><?php echo htmlspecialchars($descricao); ?></p>
                <span class="game-id">ID: <?php echo $gameID; ?></span>
            </div>
        </div>
        
        <!-- ============================================ -->
        <!-- PREÇOS NAS LOJAS -->
        <!-- ============================================ -->
        
        <h2 class="section-title">💰 Preços nas lojas</h2>
        
        <?php
        $LOJAS_PERMITIDAS = ['1', '25', '27', '29'];

        $dealsFiltrados = array_filter($deals, function($deal) use ($LOJAS_PERMITIDAS) {
            return in_array((string)$deal['storeID'], $LOJAS_PERMITIDAS);
        });

        $dealsAgrupados = [];
        foreach ($dealsFiltrados as $deal) {
            $storeID = (string)$deal['storeID'];
            $preco = floatval($deal['price']);

            if (!isset($dealsAgrupados[$storeID])) {
                $dealsAgrupados[$storeID] = $deal;
            } else {
                $precoAtual = floatval($dealsAgrupados[$storeID]['price']);
                if ($preco < $precoAtual) {
                    $dealsAgrupados[$storeID] = $deal;
                }
            }
        }

        $dealsFiltrados = array_values($dealsAgrupados);

        $menorPreco = null;
        $melhorLojaID = null;

        foreach ($dealsFiltrados as $deal) {
            $preco = floatval($deal['price']);
            if ($menorPreco === null || $preco < $menorPreco) {
                $menorPreco = $preco;
                $melhorLojaID = (string)$deal['storeID'];
            }
        }
        ?>
        <?php if (count($dealsFiltrados) === 0): ?>
            <p style="color: var(--text-secondary);">Nenhuma oferta disponível para este jogo.</p>
        <?php else: ?>
            <div class="lojas-grid">
                <?php foreach ($dealsFiltrados as $deal): ?>
                    <?php
                    $lojas = [
                        '1'  => ['nome' => 'Steam',      'icone' => 'steam_logo.png'],
                        '25' => ['nome' => 'Epic Games', 'icone' => 'epic_games.png'],
                        '27' => ['nome' => 'PlayStation','icone' => 'playstation-store.png'],
                        '29' => ['nome' => 'Xbox Store', 'icone' => 'xbox_store.png']
                    ];
                    
                    $storeID = $deal['storeID'];
                    $preco = $deal['price'] ?? 'N/A';
                    $loja = $lojas[$storeID] ?? ['nome' => 'Loja ' . $storeID, 'icone' => 'placeholder.png'];
                    $ehMelhorPreco = ($storeID === $melhorLojaID);
                    $dealID = is_string($deal['dealID'] ?? null) ? $deal['dealID'] : '';
                    $urlOferta = $dealID !== ''
                        ? 'https://www.cheapshark.com/redirect?dealID=' . $dealID
                        : '';
                    ?>
                    
                    <div class="loja-card <?php echo $ehMelhorPreco ? 'melhor-preco' : ''; ?>">
                        <?php if ($ehMelhorPreco): ?>
                                <span class="badge-melhor-preco">🏆 Melhor preço</span>
                        <?php endif; ?>
    
                        <img 
                            src="../assets/images/<?php echo $loja['icone']; ?>" 
                            alt="<?php echo $loja['nome']; ?>"
                            onerror="this.style.display='none'"
                        >
    
                        <h3><?php echo $loja['nome']; ?></h3>
    
                        <?php if ($preco !== 'N/A'): ?>
                             <p class="preco">$<?php echo number_format($preco, 2); ?></p>
                        <?php else: ?>
                              <p style="color: var(--text-muted); font-size: 16px; margin: 0;">Indisponível</p>
                        <?php endif; ?>

                        <?php if ($urlOferta !== ''): ?>
                            <a
                                class="link-oferta"
                                href="<?php echo htmlspecialchars($urlOferta, ENT_QUOTES, 'UTF-8'); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >Visitar loja</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Botão Voltar -->
        <div class="btn-voltar-wrapper">
            <a href="index.php" class="btn-voltar">
                ← Voltar para a página inicial
            </a>
        </div>
        
    </main>
    
    <?php include '../includes/footer.php'; ?>
    
<script type="module" src="../js/script.js"></script>
</body>
</html>