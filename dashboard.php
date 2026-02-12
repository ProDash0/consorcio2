<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

define('USERS_FILE', __DIR__ . '/users.json');

function getUsers() {
    if (!file_exists(USERS_FILE)) return [];
    return json_decode(file_get_contents(USERS_FILE), true) ?: [];
}

$username = $_SESSION['user'];
$users = getUsers();
$user = null;

foreach ($users as $u) {
    if ($u['username'] === $username) {
        $user = $u;
        break;
    }
}

if (!$user) {
    header("Location: auth.php?action=logout");
    exit;
}
$userStatus = $user['status'] ?? 'Pendente';
$userStatusColor = '#ff4444';
if ($userStatus === 'Aprovado') $userStatusColor = '#00d084';
if ($userStatus === 'Pré-aprovado' || $userStatus === 'Pendente') $userStatusColor = '#f59e0b';

// Helper to calculate financial values
$fin = $user['financial'] ?? [];
$renda = $fin['renda'] ?? 'R$ 0,00';
$valorVeiculoStr = $fin['veiculo_valor'] ?? 'R$ 0,00';
$entradaStr = $fin['entrada'] ?? 'R$ 0,00';
$prazo = $fin['prazo'] ?? '0';
$veiculoTipo = $fin['veiculo_tipo'] ?? '---';

// Numeric clean function
function parseCurrency($str) {
    return (float) str_replace(['R$', '.', ','], ['', '', '.'], $str);
}

$valorVeiculo = parseCurrency($valorVeiculoStr);
$entrada = parseCurrency($entradaStr);
$restante = $valorVeiculo - $entrada;

function formatCurrency($val) {
    return 'R$ ' . number_format($val, 2, ',', '.');
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Transprocred - Conta Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #007d89;
            --primary-dark: #006069;
            --primary-light: #00d084;
            --secondary: #00b4d8;
            --bg: #f0f4f8;
            --sidebar-bg: #ffffff;
            --sidebar-text: #64748b;
            --sidebar-active: #007d89;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #22c55e;
            --warning: #f59e0b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: var(--bg);
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            z-index: 100;
        }

        .logo {
            padding: 0 25px;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo svg {
            width: 35px;
            height: 35px;
            fill: var(--primary);
        }

        .logo h1 {
            font-size: 1.5rem;
            color: var(--primary);
            font-weight: 700;
            letter-spacing: -1px;
        }

        .nav-menu {
            flex: 1;
            padding: 0 15px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: var(--sidebar-text);
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 5px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .nav-item:hover {
            background: #f8fafc;
            color: var(--primary);
        }

        .nav-item.active {
            background: rgba(0, 125, 137, 0.1);
            color: var(--primary);
        }

        .nav-item i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        .logout-btn {
            margin-top: auto;
            border-top: 1px solid var(--border);
            padding: 20px 25px 0;
        }

        .logout-btn a {
            color: #ef4444;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-weight: 600;
        }

        /* Main Content */
        .main {
            margin-left: 280px;
            flex: 1;
            padding: 40px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .user-welcome h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }

        .user-welcome p {
            color: var(--text-muted);
            margin-top: 4px;
        }

        .status-badge {
            background: #fef3c7;
            color: var(--warning);
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #fde68a;
        }

        .status-badge.approved {
            background: #dcfce7;
            color: var(--success);
            border-color: #bbf7d0;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .section-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 30px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .section-header h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-muted);
            font-weight: 500;
        }

        .info-value {
            font-weight: 700;
            color: var(--text-main);
        }

        /* Credit Card Mockup */
        .card-container {
            perspective: 1000px;
            margin-bottom: 30px;
        }

        .credit-card {
            width: 100%;
            height: 220px;
            background: linear-gradient(135deg, #007d89 0%, #004d55 100%);
            border-radius: 20px;
            position: relative;
            box-shadow: 0 20px 40px rgba(0, 77, 85, 0.4);
            padding: 25px;
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            transition: transform 0.5s ease;
        }

        .credit-card:hover {
            transform: rotateY(10deg) rotateX(5deg);
        }

        /* Card Patterns */
        .credit-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -20%;
            width: 150%;
            height: 200%;
            background: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.08) 0%, transparent 60%);
            pointer-events: none;
        }

        .card-chip {
            width: 45px;
            height: 35px;
            background: linear-gradient(135deg, #ffd700 0%, #daa520 100%);
            border-radius: 6px;
            position: relative;
        }

        .card-logo {
            position: absolute;
            top: 25px;
            right: 25px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-logo span {
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: -1px;
        }

        .card-number {
            font-family: 'Courier New', Courier, monospace;
            font-size: 1.4rem;
            letter-spacing: 3px;
            margin: 20px 0;
            word-spacing: 12px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .card-holder {
            text-transform: uppercase;
        }

        .card-label {
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.8;
            margin-bottom: 4px;
        }

        .card-val {
            font-weight: 600;
            font-size: 1rem;
        }

        /* Balance & Stats */
        .balance-summary {
            background: #f8fafc;
            border-radius: 16px;
            padding: 20px;
            margin-top: 20px;
            border: 1px solid var(--border);
        }

        .balance-item {
            margin-top: 5px;
        }

        .balance-amount {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--primary);
        }

        .status-tracker {
            margin-top: 30px;
        }

        .track-item {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            position: relative;
        }

        .track-item:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 24px;
            left: 12px;
            width: 2px;
            height: 25px;
            background: var(--border);
        }

        .track-circle {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #fff;
            border: 2px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }

        .track-item.done .track-circle {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }

        .track-item.pending .track-circle {
            border-color: var(--warning);
            color: var(--warning);
        }

        .track-info h4 {
            font-size: 0.95rem;
            font-weight: 700;
        }

        .track-info p {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .action-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.85rem;
            margin-left: 5px;
        }

        .view-content {
            display: none;
        }

        .view-content.active {
            display: block;
        }

        .tab-btn {
            cursor: pointer;
        }

        @media (max-width: 1024px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .sidebar { width: 80px; padding: 20px 0; }
            .sidebar .logo h1, .sidebar span, .sidebar .logout-btn span { display: none; }
            .main { margin-left: 80px; padding: 20px; }
            .logo { justify-content: center; padding: 0; }
        }

        .dashboard-grid.three-cols {
            grid-template-columns: repeat(3, 1fr);
        }

        @media (max-width: 1400px) {
            .dashboard-grid.three-cols {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="logo">
            <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path></svg>
            <h1>Transprocred</h1>
        </div>

        <nav class="nav-menu">
            <a href="javascript:void(0)" class="nav-item tab-btn active" onclick="showView('resumo', this)">
                <i class="fas fa-home"></i>
                <span>Minha Proposta</span>
            </a>
            <a href="javascript:void(0)" class="nav-item tab-btn" onclick="showView('fila', this)">
                <i class="fas fa-users"></i>
                <span>Fila de Contemplação</span>
            </a>
            <a href="javascript:void(0)" class="nav-item tab-btn" onclick="showView('documentos', this)">
                <i class="fas fa-id-card"></i>
                <span>Verificação de Documentos</span>
            </a>
            <a href="javascript:void(0)" class="nav-item tab-btn" onclick="showView('pagamentos', this)">
                <i class="fas fa-wallet"></i>
                <span>Pagamento de Entrada</span>
            </a>
            <a href="javascript:void(0)" class="nav-item tab-btn" onclick="showView('conta', this)">
                <i class="fas fa-university"></i>
                <span>Conta Digital</span>
            </a>
            <a href="#" class="nav-item">
                <i class="fas fa-headset"></i>
                <span>Suporte Transprocred</span>
            </a>
        </nav>

        <div class="logout-btn">
            <a href="auth.php?action=logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Sair</span>
            </a>
        </div>
    </aside>

    <main class="main">
        <header>
            <div class="user-welcome">
                <h2>Olá, <?php echo ucwords($user['fullname']); ?>!</h2>
                <p>Conta Digital Transprocred | Br Agro Auto</p>
            </div>
            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 5px;">
                <div class="status-badge" style="border-color: <?php echo $userStatusColor; ?>; color: <?php echo $userStatusColor; ?>;">
                    <i class="fas fa-circle" style="font-size: 0.6rem;"></i> Status: <?php echo strtoupper($userStatus); ?>
                </div>
                <small style="color: var(--text-muted); font-size: 0.75rem;">
                    <?php 
                        if ($userStatus === 'Pendente') echo "Aguardando pagamento da entrada.";
                        elseif ($userStatus === 'Em Análise') echo "Documentos em análise técnica.";
                        elseif ($userStatus === 'Aprovado') echo "Crédito liberado em sua conta digital.";
                        else echo "Acompanhe o status da sua proposta.";
                    ?>
                </small>
            </div>
        </header>

        <div id="view-resumo" class="view-content active">
            <div class="dashboard-grid">
                
                <!-- Resumo da Proposta -->
                <div class="section-card">
                    <div class="section-header">
                        <h3>📋 Resumo da Proposta</h3>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Valor Total Solicitado</span>
                        <span class="info-value"><?php echo formatCurrency($valorVeiculo); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Valor de Entrada (10%)</span>
                        <span class="info-value"><?php echo formatCurrency($valorVeiculo * 0.1); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Valor Restante a Financiar</span>
                        <span class="info-value"><?php echo formatCurrency($valorVeiculo - ($valorVeiculo * 0.1)); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Renda Mensal Informada</span>
                        <span class="info-value"><?php echo $renda; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Tipo de Veículo</span>
                        <span class="info-value"><?php echo $veiculoTipo; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Prazo</span>
                        <span class="info-value"><?php echo $prazo; ?> meses</span>
                    </div>

                    <div class="balance-summary" style="margin-top: 25px; border-left: 4px solid var(--primary);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <div>
                                <div class="card-label">TITULAR</div>
                                <div class="info-value" style="font-size: 0.9rem;"><?php echo strtoupper($user['fullname']); ?></div>
                            </div>
                            <div style="text-align: right;">
                                <div class="card-label">SALDO PRÉ-APROVADO</div>
                                <div class="balance-amount" style="font-size: 1.4rem;"><?php echo formatCurrency($valorVeiculo); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status de Liberação -->
                <div class="section-card">
                    <div class="section-header">
                        <h3>📈 Status de Liberação</h3>
                    </div>

                    <div class="status-tracker">
                        <div class="track-item pending">
                            <div class="track-circle"><i class="fas fa-dollar-sign"></i></div>
                            <div class="track-info">
                                <h4>Pagamento da Entrada</h4>
                                <p>Aguardando pagamento de <strong><?php echo formatCurrency($valorVeiculo * 0.1); ?></strong></p>
                                <a href="javascript:void(0)" onclick="showView('pagamentos')" class="action-link" style="display: inline-block; margin-top: 5px; padding: 4px 12px; background: var(--primary); color: white; border-radius: 6px; text-decoration: none;">Pagar Agora</a>
                            </div>
                        </div>
                        <div class="track-item <?php echo empty($user['kyc']['selfie']) ? 'pending' : 'done'; ?>">
                            <div class="track-circle"><i class="fas <?php echo empty($user['kyc']['selfie']) ? 'fa-id-card' : 'fa-check'; ?>"></i></div>
                            <div class="track-info">
                                <h4>Verificação de Documentos</h4>
                                <p style="<?php echo empty($user['kyc']['selfie']) ? '' : 'color: var(--success); font-weight: 600;'; ?>">
                                    <?php echo empty($user['kyc']['selfie']) ? 'Aguardando envio.' : 'Recebido - Em Análise'; ?>
                                </p>
                            </div>
                        </div>
                        <div class="track-item">
                            <div class="track-circle"><i class="fas fa-lock"></i></div>
                            <div class="track-info">
                                <h4>Saldo Desbloqueado</h4>
                                <p>Disponível após compensação bancária.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="view-fila" class="view-content">
            <div class="section-card">
                <div class="section-header">
                    <h3>⏳ Fila de Contemplação</h3>
                </div>

                <div style="margin-bottom: 25px; border-bottom: 1px solid var(--border); padding-bottom: 15px;">
                    <h4 style="color: var(--warning); margin-bottom: 5px;">Status: Pré-aprovado</h4>
                    <p style="font-size: 0.9rem; color: var(--text-muted);">Aguardando pagamento da entrada para confirmar contemplação.</p>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                    <div style="background: rgba(0, 208, 132, 0.1); padding: 20px; border-radius: 16px; text-align: center; border: 1px solid rgba(0, 208, 132, 0.2);">
                        <div class="card-label" style="color: var(--primary); font-weight: 700;">Chance de Contemplação</div>
                        <div style="font-size: 2rem; font-weight: 800; color: var(--primary);">24%</div>
                    </div>
                    <div style="background: rgba(0, 125, 137, 0.05); padding: 20px; border-radius: 16px; text-align: center; border: 1px solid rgba(0, 125, 137, 0.1);">
                        <div class="card-label" style="color: var(--text-muted);">Tempo Médio de Espera</div>
                        <div style="font-size: 2rem; font-weight: 800; color: var(--text-main);">8 dias</div>
                    </div>
                </div>

                <div style="background: #fff9db; padding: 15px; border-radius: 12px; border-left: 4px solid #fcc419; margin-bottom: 25px;">
                    <p style="font-size: 1rem; color: #856404; line-height: 1.4;">
                        <strong>Atenção:</strong> Você está na fila de contemplação. <br>
                        Quanto maior sua entrada, maior a chance de ser contemplado!
                    </p>
                </div>

                <div class="status-tracker">
                    <h3 style="font-size: 1rem; color: var(--text-muted); margin-bottom: 20px;">Posição Atual</h3>
                    <div class="track-item pending">
                        <div class="track-circle"><i class="fas fa-users"></i></div>
                        <div class="track-info">
                            <h4>Monitoramento de Grupo</h4>
                            <p>Sua proposta está sendo processada no grupo atual de contemplação.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="view-documentos" class="view-content">
            <div class="section-card">
                <h3>📄 Verificação de Documentos</h3>
                <br>
                <?php if (empty($user['kyc']['selfie'])): ?>
                    <div style="background: #f8fafc; padding: 30px; border-radius: 16px; text-align: center;">
                        <i class="fas fa-id-card" style="font-size: 3rem; color: var(--warning); margin-bottom: 15px;"></i>
                        <h4>Verificação Pendente</h4>
                        <p>Você ainda não enviou seus documentos de identificação.</p>
                        <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 10px;">A verificação é obrigatória para a retirada de fundos da sua conta digital.</p>
                        <br>
                        <button class="btn" onclick="openKycModal()" style="display: inline-block; background: var(--primary); color: white; padding: 12px 25px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;">VERIFICAR AGORA</button>
                    </div>
                <?php else: ?>
                    <div style="background: #f8fafc; padding: 30px; border-radius: 16px; text-align: center;">
                        <i class="fas fa-file-signature" style="font-size: 3rem; color: var(--primary); margin-bottom: 15px;"></i>
                        <h4>Documentos Recebidos</h4>
                        <p>Sua selfie e fotos do documento já foram enviadas e estão em análise pelo nosso setor de segurança.</p>
                        <br>
                        <span class="status-badge" style="display: inline-flex; border-color: #f59e0b; color: #f59e0b;">AGUARDANDO ANÁLISE</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="view-pagamentos" class="view-content">
            <div class="section-card">
                <h3>💳 Pagamento de Entrada</h3>
                <br>
                <p>Para confirmar sua contemplação e liberar o saldo, realize o pagamento da entrada solicitada:</p>
                <br>
                <div style="background: var(--bg); padding: 25px; border-radius: 16px; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div class="card-label">VALOR DA ENTRADA</div>
                        <div style="font-size: 1.5rem; font-weight: 800;"><?php echo formatCurrency($valorVeiculo * 0.1); ?></div>
                    </div>
                    <button class="btn" onclick="solicitarPagamento()" style="background: var(--primary); color: white; padding: 12px 25px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;">SOLICITAR PAGAMENTO</button>
                </div>
            </div>
        </div>

        <div id="view-conta" class="view-content">
            <div class="section-card">
                <div class="section-header">
                    <h3>🏦 Conta Digital</h3>
                    <span class="status-badge approved">ATIVA</span>
                </div>

                <div class="card-container" style="max-width: 400px; margin: 0 auto;">
                    <div class="credit-card">
                        <div class="card-logo">
                            <svg viewBox="0 0 24 24" fill="#fff" width="24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path></svg>
                            <span>TRANSPROCRED</span>
                        </div>
                        <div class="card-chip"></div>
                        <div class="card-number">4532 8840 9210 <?php echo substr($user['username'], -4); ?></div>
                        <div class="card-footer">
                            <div class="card-holder"><div class="card-label">Titular do Cartão</div><div class="card-val"><?php echo strtoupper($user['fullname']); ?></div></div>
                            <div class="card-expiry"><div class="card-label">Válido até</div><div class="card-val">12/2026</div></div>
                        </div>
                    </div>
                </div>

                <div style="text-align: center; margin-top: 20px;">
                    <button class="btn" onclick="handleRetirarFundos()" style="background: var(--primary); color: white; padding: 15px 40px; border: none; border-radius: 12px; font-weight: 700; cursor: pointer; width: 100%; max-width: 400px; font-size: 1.1rem; box-shadow: 0 4px 15px rgba(0, 125, 137, 0.3);">
                        <i class="fas fa-money-bill-transfer"></i> RETIRAR FUNDOS
                    </button>
                    <p style="margin-top: 10px; font-size: 0.85rem; color: var(--text-muted);">Saldo disponível para retirada após verificação.</p>
                </div>

                <div class="info-row" style="margin-top: 30px;">
                    <span class="info-label">Número da Conta</span>
                    <span class="info-value">000<?php echo substr($user['username'], -5); ?>-<?php echo mt_rand(0, 9); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Agência</span>
                    <span class="info-value">0001</span>
                </div>
            </div>
        </div>

        <!-- KYC Modal Overlay -->
        <div id="kyc-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
            <div style="background: white; width: 100%; max-width: 450px; border-radius: 20px; padding: 30px; position: relative; overflow-y: auto; max-height: 90vh;">
                <button onclick="closeKycModal()" style="position: absolute; top: 15px; right: 15px; border: none; background: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">&times;</button>
                
                <div id="kyc-step-content text-center">
                    <h2 id="kyc-title" style="color: var(--primary); margin-bottom: 10px; text-align: center;">Verificação de Identidade</h2>
                    <p id="kyc-desc" style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 25px; text-align: center;">Para sua segurança, precisamos validar seus documentos antes de liberar a retirada de fundos.</p>
                    
                    <div id="camera-section">
                        <div id="camera-container" style="position: relative; width: 100%; border-radius: 12px; overflow: hidden; background: #000; aspect-ratio: 4/3; margin-bottom: 20px;">
                            <video id="video" autoplay playsinline style="width: 100%; height: 100%; object-fit: cover;"></video>
                            <canvas id="canvas" style="display: none;"></canvas>
                            <img id="photo-preview" style="display: none; width: 100%; height: 100%; object-fit: cover;">
                            <div id="camera-overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 2px solid var(--primary); pointer-events: none; opacity: 0.5;"></div>
                        </div>

                        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                            <button class="btn" id="btn-capture" onclick="capturePhoto()" style="flex: 2; background: var(--primary); color: white; padding: 12px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">📸 Tirar Foto</button>
                            <button class="btn" id="btn-retake" onclick="retakePhoto()" style="flex: 1; background: #f1f5f9; color: var(--text-dark); padding: 12px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; display: none;">Refazer</button>
                        </div>

                        <div id="kyc-progress" style="font-size: 0.8rem; color: #64748b; margin-bottom: 15px; text-align: center;">Etapa: 1 de 3</div>
                        <button class="btn" id="btn-kyc-next" onclick="nextKycStep()" disabled style="width: 100%; background: var(--primary); color: white; padding: 14px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; opacity: 0.5;">Próxima Foto</button>
                    </div>

                    <div id="kyc-loading" style="display: none; text-align: center; padding: 40px 0;">
                        <div style="display: inline-block; width: 40px; height: 40px; border: 4px solid rgba(0,125,137,0.1); border-radius: 50%; border-top-color: var(--primary); animation: k-spin 1s linear infinite;"></div>
                        <p style="margin-top: 15px; font-weight: 600; color: var(--primary);">Processando documentos...</p>
                    </div>
                </div>
            </div>
        </div>

        <style>
            @keyframes k-spin { to { transform: rotate(360deg); } }
        </style>

        <div id="recent-activity" class="section-card" style="margin-top: 30px;">

            <div class="section-header"><h3>🔄 Transações Recentes</h3></div>
            <div class="info-row">
                <div style="display:flex; gap:15px; align-items:center;">
                    <div style="background:#eef2ff; color:#6366f1; width:40px; height:40px; border-radius:80%; display:flex; align-items:center; justify-content:center;"><i class="fas fa-file-invoice"></i></div>
                    <div><div class="info-value">Simulação criada</div><div style="font-size:0.8rem; color:var(--text-muted);">31/10/2025</div></div>
                </div>
                <div class="info-value" style="color: var(--text-muted);">-</div>
            </div>
            <div class="info-row">
                <div style="display:flex; gap:15px; align-items:center;">
                    <div style="background:#f0fdf4; color:#22c55e; width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center;"><i class="fas fa-user-check"></i></div>
                    <div><div class="info-value">Pré-aprovação concedida</div><div style="font-size:0.8rem; color:var(--text-muted);">31/10/2025</div></div>
                </div>
                <div class="info-value" style="color:var(--success);"><?php echo formatCurrency($valorVeiculo); ?></div>
            </div>
        </div>
    </main>

    <script>
        let captureStep = 0;
        const docPhotos = { selfie: null, front: null, back: null };
        const captureTitles = ["Selfie do Rosto", "Frente do Documento", "Verso do Documento"];
        const captureDescs = [
            "Posicione seu rosto dentro do quadro e tire uma foto nítida.",
            "Posicione a FRENTE do seu documento no quadro abaixo.",
            "Posicione o VERSO do seu documento no quadro abaixo."
        ];
        let stream = null;

        const isKycComplete = <?php echo (isset($user['kyc']['selfie']) && !empty($user['kyc']['selfie'])) ? 'true' : 'false'; ?>;

        function showView(viewId, btn = null) {
            document.querySelectorAll('.view-content').forEach(v => v.classList.remove('active'));
            document.getElementById('view-' + viewId).classList.add('active');
            if (viewId === 'resumo') {
                document.getElementById('recent-activity').style.display = 'block';
            } else {
                document.getElementById('recent-activity').style.display = 'none';
            }
            if (btn) {
                document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
                btn.classList.add('active');
            }
        }

        function handleRetirarFundos() {
            if (!isKycComplete) {
                Swal.fire({
                    title: 'Verificação Necessária',
                    text: 'Para realizar retiradas, você precisa verificar sua identidade primeiro.',
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Verificar Agora',
                    cancelButtonText: 'Depois'
                }).then((result) => {
                    if (result.isConfirmed) {
                        openKycModal();
                    }
                });
            } else {
                solicitarPagamentoCartao();
            }
        }

        function solicitarPagamentoCartao() {
            Swal.fire({
                title: 'Envio do Cartão Digital',
                text: 'Para liberar a retirada de fundos, é necessário realizar o pagamento da taxa de emissão e envio do seu cartão físico.',
                icon: 'success',
                showCancelButton: true,
                confirmButtonText: '<i class="fab fa-whatsapp"></i> Falar no WhatsApp',
                confirmButtonColor: '#25D366',
                cancelButtonText: 'Fechar',
                background: '#ffffff',
                color: '#1e293b'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.open('https://wa.me/5567984287324?text=Olá, minha conta já está verificada e gostaria de solicitar o envio do meu cartão e a liberação dos fundos.', '_blank');
                }
            });
        }

        async function openKycModal() {
            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || window.innerWidth <= 768;
            
            if (!isMobile) {
                Swal.fire({
                    title: 'Acesso Mobile Necessário',
                    html: `
                        <div style="text-align: center; padding: 10px;">
                            <i class="fas fa-mobile-alt" style="font-size: 3.5rem; color: var(--primary); margin-bottom: 20px; display: block;"></i>
                            <p style="color: #64748b; line-height: 1.6; margin-bottom: 20px;">Para realizar a <b>verificação de identidade e fotos</b>, você deve obrigatoriamente utilizar um celular:</p>
                            <div style="background: #f8fafc; padding: 18px; border-radius: 12px; font-weight: 700; color: var(--primary); border: 1px solid #e2e8f0; margin-bottom: 20px; word-break: break-all; font-size: 1.1rem;">
                                ${window.location.host}
                            </div>
                            <div style="text-align: left; background: rgba(0,125,137,0.05); padding: 15px; border-radius: 10px; border-left: 4px solid var(--primary);">
                                <p style="margin: 0 0 5px 0; font-size: 0.9rem; color: var(--text-dark);"><b>Passo a passo:</b></p>
                                <ol style="margin: 0; padding-left: 20px; font-size: 0.85rem; color: #64748b;">
                                    <li>Acesse o link acima pelo celular</li>
                                    <li>Faça login na sua conta</li>
                                    <li>Vá em <b>Conta Digital</b></li>
                                    <li>Clique em <b>Retirar Fundos</b> para verificar</li>
                                </ol>
                            </div>
                        </div>
                    `,
                    confirmButtonText: 'Entendi',
                    confirmButtonColor: 'var(--primary)',
                    background: '#ffffff',
                    color: '#1e293b'
                });
                return;
            }

            document.getElementById('kyc-modal').style.display = 'flex';
            captureStep = 0;
            updateKycUI();
            await startCamera();
        }

        function closeKycModal() {
            stopCamera();
            document.getElementById('kyc-modal').style.display = 'none';
        }

        async function startCamera() {
            try {
                const constraints = { 
                    video: { 
                        facingMode: { ideal: captureStep === 0 ? "user" : "environment" },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    } 
                };
                stream = await navigator.mediaDevices.getUserMedia(constraints);
                document.getElementById('video').srcObject = stream;
            } catch (err) {
                console.error("Camera access denied (attempt 1):", err);
                try {
                    // Fallback to any available camera
                    stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    document.getElementById('video').srcObject = stream;
                } catch (err2) {
                    console.error("Camera access denied (all attempts):", err2);
                    alert("Não foi possível acessar a câmera. Certifique-se de dar as permissões necessárias.");
                }
            }
        }

        function stopCamera() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }
        }

        function capturePhoto() {
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const context = canvas.getContext('2d');
            
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
            document.getElementById('photo-preview').src = dataUrl;
            document.getElementById('photo-preview').style.display = 'block';
            video.style.display = 'none';
            document.getElementById('btn-capture').style.display = 'none';
            document.getElementById('btn-retake').style.display = 'block';
            
            const btnNext = document.getElementById('btn-kyc-next');
            btnNext.disabled = false;
            btnNext.style.opacity = '1';
            
            const keys = ['selfie', 'front', 'back'];
            docPhotos[keys[captureStep]] = dataUrl;
        }

        function retakePhoto() {
            document.getElementById('video').style.display = 'block';
            document.getElementById('photo-preview').style.display = 'none';
            document.getElementById('btn-capture').style.display = 'block';
            document.getElementById('btn-retake').style.display = 'none';
            
            const btnNext = document.getElementById('btn-kyc-next');
            btnNext.disabled = true;
            btnNext.style.opacity = '0.5';
        }

        async function nextKycStep() {
            if (captureStep < 2) {
                captureStep++;
                updateKycUI();
                retakePhoto();
                stopCamera();
                await startCamera();
            } else {
                finishKyc();
            }
        }

        function updateKycUI() {
            document.getElementById('kyc-title').textContent = captureTitles[captureStep];
            document.getElementById('kyc-desc').textContent = captureDescs[captureStep];
            document.getElementById('kyc-progress').textContent = `Etapa: ${captureStep + 1} de 3`;
            document.getElementById('btn-kyc-next').textContent = captureStep === 2 ? "Finalizar Verificação" : "Próxima Foto";
        }

        async function finishKyc() {
            document.getElementById('camera-section').style.display = 'none';
            document.getElementById('kyc-loading').style.display = 'block';

            const formData = new FormData();
            formData.append('action', 'update_kyc');
            formData.append('kyc_selfie', docPhotos.selfie);
            formData.append('kyc_front', docPhotos.front);
            formData.append('kyc_back', docPhotos.back);

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    Swal.fire({
                        title: 'Sucesso!',
                        text: 'Seus documentos foram enviados para análise. Agora você pode solicitar o seu cartão.',
                        icon: 'success'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    alert(result.message);
                    document.getElementById('camera-section').style.display = 'block';
                    document.getElementById('kyc-loading').style.display = 'none';
                }
            } catch (e) {
                console.error(e);
                alert("Erro ao enviar documentos.");
                document.getElementById('camera-section').style.display = 'block';
                document.getElementById('kyc-loading').style.display = 'none';
            }
        }

        function solicitarPagamento() {
            Swal.fire({
                title: 'Solicitação Enviada!',
                text: 'Para prosseguir com o pagamento, entre em contato com nosso suporte via WhatsApp.',
                icon: 'success',
                showCancelButton: true,
                confirmButtonText: '<i class="fab fa-whatsapp"></i> Falar no WhatsApp',
                confirmButtonColor: '#25D366',
                cancelButtonText: 'Fechar',
                background: '#ffffff',
                color: '#1e293b',
                customClass: {
                    popup: 'swal2-border-radius'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.open('https://wa.me/5567984287324?text=Olá, gostaria de solicitar o pagamento da minha entrada no Transprocred.', '_blank');
                }
            });
        }
    </script>
    </main>

</body>
</html>
