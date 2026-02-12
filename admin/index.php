<?php
session_start();
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: login.php");
    exit;
}
require_once '../auth.php';

$allUsers = getUsers();
$users = getUsers(); // Show all users, don't filter out those without KYC yet
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Admin - Transprocred</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --red: #ff0000;
            --dark-red: #8b0000;
            --bg: #0a0a0a;
            --card-bg: #151515;
            --border: #252525;
            --text: #e0e0e0;
        }

        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Outfit', sans-serif;
            margin: 0;
            padding: 0;
        }

        .sidebar {
            width: 260px;
            background: #000;
            height: 100vh;
            position: fixed;
            border-right: 1px solid var(--border);
            padding: 30px 20px;
            box-sizing: border-box;
        }

        .main-content {
            margin-left: 260px;
            padding: 40px;
        }

        h1 {
            color: var(--red);
            font-size: 1.2rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 40px;
            border-left: 4px solid var(--red);
            padding-left: 15px;
        }

        .section-title {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        /* Tabela de Usuários */
        .user-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .user-table th {
            text-align: left;
            padding: 15px 20px;
            background: #1a1a1a;
            color: var(--red);
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        .user-table td {
            padding: 15px 20px;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .user-table tr:hover {
            background: #1e1e1e;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .status-complete { background: #004d00; color: #00ff00; }

        .btn-action {
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }

        .btn-view { background: var(--red); color: #fff; }
        .btn-delete { background: #331111; color: #ff5555; }
        .btn-delete:hover { background: #ff0000; color: #fff; }
        .btn-download { background: #111; color: #00ff00; border: 1px solid #004d00; }

        /* Modal Detalhado */
        #detail-modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            overflow-y: auto;
        }

        .modal-content {
            background: #111;
            max-width: 900px;
            margin: 50px auto;
            border-radius: 16px;
            border: 1px solid var(--red);
            padding: 40px;
            position: relative;
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 25px;
            font-size: 30px;
            color: var(--red);
            cursor: pointer;
        }

        .modal-header {
            border-bottom: 1px solid var(--border);
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .modal-header h2 { margin: 0; color: var(--red); }

        .data-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .data-item {
            background: #1a1a1a;
            padding: 15px;
            border-radius: 8px;
            border-left: 2px solid var(--red);
        }

        .data-label { color: #666; font-size: 0.7rem; text-transform: uppercase; display: block; margin-bottom: 5px; }
        .data-value { font-weight: 600; font-size: 1rem; color: #fff; }

        .kyc-section h3 { color: var(--red); margin-bottom: 20px; }
        
        .kyc-photos {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .photo-box {
            background: #000;
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            aspect-ratio: 4/3;
            position: relative;
        }

        .photo-box img { width: 100%; height: 100%; object-fit: contain; }
        
        .download-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            padding: 8px;
            text-align: center;
            transition: opacity 0.3s;
        }
        
        .photo-title { text-align: center; font-size: 0.7rem; color: #666; margin-top: 10px; }

        .logout-link {
            display: block;
            margin-top: 50px;
            color: #444;
            text-decoration: none;
            font-size: 0.8rem;
            transition: color 0.3s;
        }
        .logout-link:hover { color: var(--red); }
    </style>
</head>
<body>

    <div class="sidebar">
        <h1>Transprocred</h1>
        <div class="section-title">Navegação</div>
        <div style="color: var(--red); font-weight:700; margin-bottom: 20px;"><i class="fas fa-shield-halved"></i> Dashboard</div>
        <div style="color: #444;"><i class="fas fa-cog"></i> Configurações</div>
        <a href="login.php?logout=1" class="logout-link"><i class="fas fa-lock"></i> Sair do Sistema</a>
    </div>

    <div class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
            <h2 style="margin:0">Usuários KYC Concluídos</h2>
            <div style="background: #111; padding: 10px 20px; border-radius: 8px; border: 1px solid var(--border);">
                <span style="color: #666; font-size: 0.8rem;">CONCLUÍDOS:</span>
                <span style="color: var(--red); font-weight: 700; margin-left: 10px;"><?php echo count($users); ?></span>
            </div>
        </header>

        <table class="user-table">
            <thead>
                <tr>
                    <th>Nome Completo</th>
                    <th>CPF / Login</th>
                    <th>Data</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach(array_reverse($users) as $u): ?>
                <tr id="row-<?php echo $u['username']; ?>">
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($u['fullname'] ?? 'N/A'); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo date('d/m/H:i', strtotime($u['created_at'])); ?></td>
                    <td>
                        <span class="status-badge" style="background: <?php 
                            echo ($u['status'] ?? 'Pendente') === 'Aprovado' ? '#00ff8822' : '#ff444422'; 
                        ?>; color: <?php 
                            echo ($u['status'] ?? 'Pendente') === 'Aprovado' ? '#00ff88' : '#ff4444'; 
                        ?>">
                            <?php echo htmlspecialchars($u['status'] ?? 'Pendente'); ?>
                        </span>
                    </td>
                    <td style="display: flex; gap: 8px;">
                        <button class="btn-action btn-view" onclick='viewDetails(<?php echo json_encode($u); ?>)' title="Ver Detalhes">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn-action btn-delete" onclick='deleteUser("<?php echo $u['username']; ?>")' title="Deletar Usuário">
                            <i class="fas fa-trash-can"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal de Detalhes -->
    <div id="detail-modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <div class="modal-header">
                <h2 id="modal-name">Nome do Usuário</h2>
                <p style="color: #666; margin: 5px 0 0;">Relatório de Biometria e Documentação</p>
            </div>

            <div class="data-grid">
                <div class="data-item">
                    <span class="data-label">CPF</span>
                    <span id="modal-cpf" class="data-value">---</span>
                </div>
                <div class="data-item" style="grid-column: span 2; border: 1px solid var(--border); padding: 15px; border-radius: 12px; background: #222;">
                    <span class="data-label" style="display: block; margin-bottom: 10px;">GERENCIAR STATUS DO USUÁRIO</span>
                    <select id="status-selector" style="width: 100%; background: #000; color: #fff; border: 1px solid var(--red); padding: 10px; border-radius: 8px; font-weight: 700;">
                        <option value="Pendente">Pendente (Aguardando Entrada)</option>
                        <option value="Pré-aprovado">Pré-aprovado</option>
                        <option value="Aprovado">Aprovado (Saldo Liberado)</option>
                        <option value="Em Análise">Documentos em Análise</option>
                        <option value="Recusado">Proposta Recusada</option>
                    </select>
                    <button onclick="saveStatus()" style="width: 100%; margin-top: 10px; background: var(--red); color: #fff; border: none; padding: 12px; border-radius: 8px; cursor: pointer; font-weight: 800;">ATUALIZAR STATUS AGORA</button>
                </div>
                <div class="data-item">
                    <span class="data-label">Status Atual</span>
                    <span id="modal-status" class="data-value" style="color: var(--red); font-weight: 800;">---</span>
                </div>
                <div class="data-item">
                    <span class="data-label">Renda Mensal</span>
                    <span id="modal-renda" class="data-value">---</span>
                </div>
                <div class="data-item">
                    <span class="data-label">Veículo Desejado</span>
                    <span id="modal-veiculo" class="data-value">---</span>
                </div>
                <div class="data-item">
                    <span class="data-label">Valor Desejado</span>
                    <span id="modal-valor-auto" class="data-value">---</span>
                </div>
                <div class="data-item">
                    <span class="data-label">Entrada / Prazo</span>
                    <span id="modal-termos" class="data-value">---</span>
                </div>
                <div class="data-item">
                    <span class="data-label">Nome Completo (Capturado)</span>
                    <span id="modal-full" class="data-value">---</span>
                </div>
                <div class="data-item">
                    <span class="data-label">Data de Cadastro</span>
                    <span id="modal-date" class="data-value">---</span>
                </div>
            </div>

            <div class="kyc-section">
                <h3>Documentos <small style="color: #666; font-size: 0.7rem;">(Clique para baixar)</small></h3>
                <div class="kyc-photos">
                    <div>
                        <a id="link-selfie" download="selfie.jpg">
                            <div class="photo-box">
                                <img id="pic-selfie" src="">
                                <div class="download-overlay"><i class="fas fa-download"></i> Baixar</div>
                            </div>
                        </a>
                        <div class="photo-title">SELFIE</div>
                    </div>
                    <div>
                        <a id="link-front" download="documento_frente.jpg">
                            <div class="photo-box">
                                <img id="pic-front" src="">
                                <div class="download-overlay"><i class="fas fa-download"></i> Baixar</div>
                            </div>
                        </a>
                        <div class="photo-title">FRENTE</div>
                    </div>
                    <div>
                        <a id="link-back" download="documento_verso.jpg">
                            <div class="photo-box">
                                <img id="pic-back" src="">
                                <div class="download-overlay"><i class="fas fa-download"></i> Baixar</div>
                            </div>
                        </a>
                        <div class="photo-title">VERSO</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentViewingUser = null;

        function viewDetails(user) {
            currentViewingUser = user;
            document.getElementById('modal-name').textContent = user.fullname || user.username;
            document.getElementById('modal-cpf').textContent = user.username;
            document.getElementById('modal-full').textContent = user.fullname || 'Não informado';
            document.getElementById('modal-date').textContent = user.created_at || '---';
            
            const status = user.status || 'Pendente';
            document.getElementById('modal-status').textContent = status.toUpperCase();
            document.getElementById('status-selector').value = status;

            // Financial Info
            const fin = user.financial || {};
            document.getElementById('modal-renda').textContent = fin.renda || 'N/A';
            document.getElementById('modal-veiculo').textContent = fin.veiculo_tipo || 'N/A';
            document.getElementById('modal-valor-auto').textContent = fin.veiculo_valor || 'N/A';
            document.getElementById('modal-termos').textContent = (fin.entrada || 'N/A') + ' em ' + (fin.prazo || '?') + 'x';

            // Photos & Links
            const photos = ['selfie', 'front', 'back'];
            photos.forEach(p => {
                let src = user.kyc ? user.kyc[p] : '';
                // Prepend ../ if the src is a local path (not base64 and not empty)
                if (src && !src.startsWith('data:')) {
                    src = '../' + src;
                }
                document.getElementById(`pic-${p}`).src = src;
                document.getElementById(`link-${p}`).href = src;
            });

            document.getElementById('detail-modal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        async function saveStatus() {
            if (!currentViewingUser) return;
            const newStatus = document.getElementById('status-selector').value;
            
            try {
                const response = await fetch('../auth.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=update_status&username=${currentViewingUser.username}&status=${encodeURIComponent(newStatus)}`
                });
                const result = await response.json();
                if (result.success) {
                    alert('Status atualizado com sucesso!');
                    location.reload();
                } else {
                    alert(result.message);
                }
            } catch (err) {
                alert('Erro ao conectar com o servidor.');
            }
        }

        async function deleteUser(username) {
            if (!confirm(`Tem certeza que deseja deletar permanentemente o usuário ${username}?`)) return;

            try {
                const response = await fetch('../auth.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=delete_user&username=${username}`
                });
                const result = await response.json();
                if (result.success) {
                    const row = document.getElementById(`row-${username}`);
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 500);
                } else {
                    alert(result.message);
                }
            } catch (e) {
                alert("Erro ao deletar usuário.");
            }
        }

        function closeModal() {
            document.getElementById('detail-modal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('detail-modal')) closeModal();
        }
    </script>
</body>
</html>
