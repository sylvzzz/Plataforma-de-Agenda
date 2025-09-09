<?php
session_start();

// Verifica se o usuário está autenticado
if (!isset($_SESSION['email'], $_SESSION['user'], $_SESSION['senha'], $_SESSION['id'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$id_utilizador = $_SESSION['id'];

// Configurações do banco de dados
$host = "localhost";
$porta = 3306;
$utilizador = "root";
$senha_db = "";
$base_dados = "reunioes_al";

// Conectar ao banco de dados
$conn = new mysqli($host, $utilizador, $senha_db, $base_dados, $porta);
$conn->set_charset("utf8mb4");
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'], $_POST['id_reuniao'])) {
    $id_reuniao = (int) $_POST['id_reuniao'];

    // ========= BLOCO APAGAR =========
    if ($_POST['acao'] === 'apagar') {
        // Verifica se a reunião pertence ao usuário
        $sql_check = "SELECT id_resp FROM reunioes WHERE id_reuniao = ? LIMIT 1";
        $stmt_check = $conn->prepare($sql_check);

        if ($stmt_check === false) {
            die("Erro na preparação da consulta de verificação: " . $conn->error);
        }
        
        $stmt_check->bind_param("i", $id_reuniao);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check && $result_check->num_rows > 0) {
            $row = $result_check->fetch_assoc();
            if ($row['id_resp'] == $id_utilizador) {
                $sql_delete = "DELETE FROM reunioes WHERE id_reuniao = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                if ($stmt_delete === false) {
                    die("Erro na preparação da consulta de exclusão: " . $conn->error);
                }
                $stmt_delete->bind_param("i", $id_reuniao);
                if ($stmt_delete->execute()) {
                    $mensagem = "Reunião apagada com sucesso!";
                    $tipo_mensagem = "sucesso";
                } else {
                    $mensagem = "Erro ao apagar reunião: " . $stmt_delete->error;
                    $tipo_mensagem = "erro";
                }
                $stmt_delete->close();
            } else {
                $mensagem = "Você não tem permissão para apagar esta reunião.";
                $tipo_mensagem = "erro";
            }
        } else {
            $mensagem = "Reunião não encontrada.";
            $tipo_mensagem = "erro";
        }
        $stmt_check->close();
    }

    // ========= BLOCO EDITAR =========
    if ($_POST['acao'] === 'editar') {
        $titulo       = trim($_POST['titulo'] ?? '');
        $descricao    = trim($_POST['descricao'] ?? '');
        $data_reuniao = $_POST['data_reuniao'] ?? '';
        $hora_inicio  = $_POST['inicio'] ?? '';
        $termino      = $_POST['termino'] ?? '';
        $local_reuniao= trim($_POST['local'] ?? '');

        if ($titulo === '' || $data_reuniao === '' || $hora_inicio === '') {
            $mensagem = "Tema, data e hora são obrigatórios.";
            $tipo_mensagem = "erro";
        } else {
            // Verifica se a reunião pertence ao usuário
            $sql_check = "SELECT id_resp FROM reunioes WHERE id_reuniao = ? LIMIT 1";
            $stmt_check = $conn->prepare($sql_check);
            if ($stmt_check === false) {
                die("Erro na preparação da consulta de verificação: " . $conn->error);
            }
            $stmt_check->bind_param("i", $id_reuniao);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();

            if ($result_check && $result_check->num_rows > 0) {
                $row = $result_check->fetch_assoc();
                if ($row['id_resp'] == $id_utilizador) {
                    $sql_update = "
                        UPDATE reunioes
                           SET tema           = ?,
                               ot             = ?,
                               data_reuniao   = ?,
                               inicio         = ?,
                               termino        = ?,
                               local          = ?,
                               data_agendamento = NOW()
                         WHERE id_reuniao = ?
                    ";
                    $stmt_update = $conn->prepare($sql_update);
                    if ($stmt_update === false) {
                        die("Erro na preparação da consulta de atualização: " . $conn->error);
                    }
                    
                    $stmt_update->bind_param(
                        "ssssssi",
                        $titulo,
                        $descricao,
                        $data_reuniao,
                        $hora_inicio,
                        $termino,
                        $local_reuniao,
                        $id_reuniao
                    );
                    
                    if ($stmt_update->execute()) {
                        $mensagem = "Reunião atualizada com sucesso!";
                        $tipo_mensagem = "sucesso";
                    } else {
                        $mensagem = "Erro ao atualizar reunião: " . $stmt_update->error;
                        $tipo_mensagem = "erro";
                    }
                    $stmt_update->close();
                } else {
                    $mensagem = "Você não tem permissão para editar esta reunião.";
                    $tipo_mensagem = "erro";
                }
            } else {
                $mensagem = "Reunião não encontrada.";
                $tipo_mensagem = "erro";
            }
            $stmt_check->close();
        }
    }
}

// Buscar reuniões do usuário para exibição
$sql = "
    SELECT r.*, u.*
      FROM reunioes r
INNER JOIN utilizadores u ON r.id_resp = u.id_utilizador
     WHERE r.id_resp = ?
";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Erro na preparação da consulta principal: " . $conn->error);
}
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$resultado = $stmt->get_result();

$reunioes = [];
while ($row = $resultado->fetch_assoc()) {
    $reunioes[] = $row;
}
$stmt->close();

function formatarData($data) {
    return $data ? date('d/m/Y', strtotime($data)) : 'Não definida';
}
function formatarDataHora($dataHora) {
    return $dataHora ? date('d/m/Y H:i', strtotime($dataHora)) : 'Não definida';
}
function formatarHora($hora) {
    return $hora ? date('H:i', strtotime($hora)) : 'Não definida';
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minhas Reuniões</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #2c3e50, #3498db);
            display: flex;
            flex-direction: row;
            height: 100vh;
            overflow: hidden;
        }

        /* Navegação lateral */
        nav {
            width: 220px;
            background: #161515;
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            flex-shrink: 0;
        }
        nav h1 {
            color: white;
            font-size: 1.5rem;
            margin-bottom: 30px;
            text-align: center;
            text-transform: uppercase;
        }
        nav ul {
            list-style: none;
            padding: 0 15px;
            flex: 1;
            overflow-y: auto;
        }
        nav ul li {
            margin-bottom: 6px;
        }
        nav ul li a {
            display: block;
            font-weight: bolder;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: background .2s;
        }
        nav ul li a:hover, nav ul li a.active {
            background: rgba(255,255,255,0.1);
        }

        /* Header direito */
        .header-right {
            position: absolute;
            top: 20px;
            right: 30px;
            display: flex;
            align-items: center;
            gap: 20px;
            z-index: 1000;
        }
        .user-menu {
            position: relative;
            padding: 10px 14px;
            border-radius: 10px;
            background: white;
            color: black;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
        }
        .user-menu:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.2);
        }
        .user-name {
            font-weight: 700;
            font-size: 1rem;
        }
        .user-email {
            font-size: 0.85rem;
            color: #666;
        }
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1001;
            margin-top: 5px;
        }
        .user-menu:hover .user-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .user-dropdown a {
            display: block;
            padding: 12px 16px;
            color: #333;
            text-decoration: none;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
        }
        .user-dropdown a:hover {
            background: #f8f9fa;
            color: #3498db;
        }
        .user-dropdown a:last-child {
            border-bottom: none;
            color: #e74c3c;
        }
        .user-dropdown a:last-child:hover {
            background: #fee;
            color: #c0392b;
        }
        .user-dropdown::before {
            content: '';
            position: absolute;
            top: -5px;
            right: 20px;
            width: 10px;
            height: 10px;
            background: white;
            transform: rotate(45deg);
            box-shadow: -2px -2px 5px rgba(0,0,0,0.1);
        }

        /* Main content */
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 0;
            overflow: hidden;
            background: rgba(255,255,255,0.95);
            margin: 20px;
            border-radius: 10px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 30px;
            border-bottom: 2px solid #3498db;
            flex-shrink: 0;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 2rem;
        }

        .content {
            flex: 1;
            overflow-y: auto;
            padding: 30px;
        }

        .mensagem {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: bold;
        }

        .mensagem.sucesso {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .mensagem.erro {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .reunioes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 20px;
        }

        .reuniao-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid #3498db;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .reuniao-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }

        .reuniao-card.status-agendada {
            border-left-color: #17a2b8;
        }

        .reuniao-card.status-em_andamento {
            border-left-color: #ffc107;
        }

        .reuniao-card.status-concluida {
            border-left-color: #28a745;
        }

        .reuniao-card.status-cancelada {
            border-left-color: #dc3545;
        }

        .reuniao-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .reuniao-titulo {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2c3e50;
            margin: 0;
            flex: 1;
            margin-right: 10px;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-agendada {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-em_andamento {
            background: #fff3cd;
            color: #856404;
        }

        .status-concluida {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelada {
            background: #f8d7da;
            color: #721c24;
        }

        .reuniao-descricao {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .reuniao-info {
            font-size: 0.95rem;
            color: #666;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .reuniao-info div {
            display: flex;
            flex-direction: column;
        }

        .reuniao-info strong {
            color: #2c3e50;
            margin-bottom: 3px;
        }

        .reuniao-acoes {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-editar {
            background: #17a2b8;
            color: white;
        }

        .btn-editar:hover {
            background: #138496;
        }

        .btn-apagar {
            background: #dc3545;
            color: white;
        }

        .btn-apagar:hover {
            background: #c82333;
        }

        .empty-state {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 50px;
        }

        .empty-state a {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
        }

        .empty-state a:hover {
            text-decoration: underline;
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            z-index: 1001;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.5rem;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group textarea {
            height: 100px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-salvar {
            background: #28a745;
            color: white;
        }

        .btn-salvar:hover {
            background: #218838;
        }

        .btn-cancelar {
            background: #6c757d;
            color: white;
        }

        .btn-cancelar:hover {
            background: #5a6268;
        }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        /* Responsividade */
        @media (max-width: 768px) {
            body {
                flex-direction: column;
                height: auto;
                overflow: auto;
            }
            nav {
                width: 100%;
                flex-direction: row;
                padding: 10px;
                justify-content: space-around;
            }
            main {
                margin: 10px;
                padding: 0;
            }
            .header {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }
            .content {
                padding: 15px;
            }
            .reunioes-grid {
                grid-template-columns: 1fr;
            }
            .modal {
                width: 95%;
                max-width: none;
                margin: 10px;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
            .reuniao-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav>
        <h1>MENU</h1>
        <ul>
            <li><a href="calendario.php">Calendário</a></li>
            <li><a href="marcar.php">Agendar</a></li>
            <li><a href="gerir.php" class="active">Gerir Reuniões</a></li>
        </ul>
    </nav>

    <div class="header-right">
        <div class="user-menu">
            <div class="user-name"><?= htmlspecialchars($user) ?></div>
            <div class="user-email"><?= htmlspecialchars($_SESSION['email']) ?></div>
            <div class="user-dropdown">
                <a href="configuracoes.php">⚙️ Configurações</a>
                <a href="logout.php">🚪 Sair</a>
            </div>
        </div>
    </div>

    <main>
        <div class="header">
            <h1>Gerir Reuniões</h1>
        </div>
        
        <div class="content">
            <?php if ($mensagem): ?>
                <div class="mensagem <?= $tipo_mensagem ?>">
                    <?= htmlspecialchars($mensagem) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($reunioes)): ?>
                <div class="empty-state">
                    <h3>Nenhuma reunião encontrada</h3>
                    <p>Você ainda não criou nenhuma reunião.</p>
                    <p><a href="marcar.php">Clique aqui para agendar sua primeira reunião</a></p>
                </div>
            <?php else: ?>
                <div class="reunioes-grid">
                    <?php foreach ($reunioes as $reuniao): ?>
                        <div class="reuniao-card">
                            <div class="reuniao-header">
                                <h3 class="reuniao-titulo"><?= htmlspecialchars($reuniao['tema']) ?></h3>
                            </div>

                            <?php if ($reuniao['ot']): ?>
                                <div class="reuniao-descricao">
                                    <?= nl2br(htmlspecialchars($reuniao['ot'])) ?>
                                </div>
                            <?php endif; ?>

                            <div class="reuniao-info">
                                <div>
                                    <strong>📅 Data:</strong>
                                    <span><?= formatarData($reuniao['data_reuniao']) ?></span>
                                </div>
                                <div>
                                    <strong>🕐 Hora de Início:</strong>
                                    <span><?= formatarHora($reuniao['inicio']) ?></span>
                                </div>
                                <div>
                                    <strong>⏰ Hora de Término:</strong>
                                    <span><?= $reuniao['termino'] ? formatarHora($reuniao['termino']) : 'Não definida' ?></span>
                                </div>
                                <div>
                                    <strong>📍 Local:</strong>
                                    <span><?= $reuniao['local'] ? htmlspecialchars($reuniao['local']) : 'Não definido' ?></span>
                                </div>
                                <div>
                                    <strong>📝 Criada em:</strong>
                                    <span><?= formatarDataHora($reuniao['data_agendamento']) ?></span>
                                </div>
                            </div>

                            <div class="reuniao-acoes">
                                <button class="btn btn-editar" onclick="editarReuniao(<?= $reuniao['id_reuniao'] ?>)">
                                    ✏️ Editar
                                </button>
                                <button class="btn btn-apagar" onclick="confirmarApagar(<?= $reuniao['id_reuniao'] ?>, '<?= htmlspecialchars($reuniao['tema'], ENT_QUOTES) ?>')">
                                    🗑️ Apagar
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Overlay -->
    <div class="overlay" id="overlay"></div>

    <!-- Modal de Edição -->
    <div class="modal" id="modalEdicao">
        <h3>Editar Reunião</h3>
        <form id="formEdicao" method="POST">
            <input type="hidden" name="acao" value="editar">
            <input type="hidden" name="id_reuniao" id="edit_id_reuniao">

            <div class="form-group">
                <label for="edit_titulo">Tema da Reunião *</label>
                <input type="text" id="edit_titulo" name="titulo" required>
            </div>

            <div class="form-group">
                <label for="edit_descricao">Descrição</label>
                <textarea id="edit_descricao" name="descricao" placeholder="Ordem de trabalhos, objetivos, etc."></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_data_reuniao">Data da Reunião *</label>
                    <input type="date" id="edit_data_reuniao" name="data_reuniao" required>
                </div>
                <div class="form-group">
                    <label for="edit_local">Local</label>
                    <input type="text" id="edit_local" name="local" placeholder="Sala de reuniões, endereço, etc.">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_inicio">Hora de Início *</label>
                    <input type="time" id="edit_inicio" name="inicio" required>
                </div>
                <div class="form-group">
                    <label for="edit_termino">Hora de Término</label>
                    <input type="time" id="edit_termino" name="termino">
                </div>
            </div>

            <div class="modal-actions">
                <button type="submit" class="btn btn-salvar">💾 Salvar Alterações</button>
                <button type="button" class="btn btn-cancelar" onclick="fecharModal()">❌ Cancelar</button>
            </div>
        </form>
    </div>

    <!-- Modal de Confirmação -->
    <div class="modal" id="modalConfirmacao">
        <h3>Confirmar Exclusão</h3>
        <p>Tem certeza que deseja apagar a reunião "<span id="tituloReuniao"></span>"?</p>
        <p><strong>Esta ação não pode ser desfeita.</strong></p>
        
        <form id="formApagar" method="POST">
            <input type="hidden" name="acao" value="apagar">
            <input type="hidden" name="id_reuniao" id="delete_id_reuniao">
            <div class="modal-actions">
                <button type="submit" class="btn btn-apagar">🗑️ Apagar</button>
                <button type="button" class="btn btn-cancelar" onclick="fecharModal()">❌ Cancelar</button>
            </div>
        </form>
    </div>

    <script>
        // Dados das reuniões em JS
        const reunioes = <?= json_encode($reunioes, JSON_HEX_TAG) ?>;

        const overlay = document.getElementById('overlay');
        const modalEdicao = document.getElementById('modalEdicao');
        const modalConfirmacao = document.getElementById('modalConfirmacao');

        function editarReuniao(id) {
            const reuniao = reunioes.find(r => r.id_reuniao == id);
            if (!reuniao) return;
            
            document.getElementById('edit_id_reuniao').value = reuniao.id_reuniao;
            document.getElementById('edit_titulo').value = reuniao.tema || '';
            document.getElementById('edit_descricao').value = reuniao.ot || '';
            document.getElementById('edit_data_reuniao').value = reuniao.data_reuniao || '';
            document.getElementById('edit_inicio').value = reuniao.inicio || '';
            document.getElementById('edit_termino').value = reuniao.termino || '';
            document.getElementById('edit_local').value = reuniao.local || '';
            
            overlay.style.display = 'block';
            modalEdicao.style.display = 'block';
        }

        function confirmarApagar(id, titulo) {
            document.getElementById('delete_id_reuniao').value = id;
            document.getElementById('tituloReuniao').textContent = titulo;
            overlay.style.display = 'block';
            modalConfirmacao.style.display = 'block';
        }

        function fecharModal() {
            overlay.style.display = 'none';
            modalEdicao.style.display = 'none';
            modalConfirmacao.style.display = 'none';
        }

        // Fecha modais ao clicar fora
        overlay.addEventListener('click', fecharModal);

        // Fecha modais com ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                fecharModal();
            }
        });
    </script>
</body>
</html>