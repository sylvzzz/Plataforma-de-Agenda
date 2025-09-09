<?php
session_start();

if (!isset($_SESSION['email']) || !isset($_SESSION['user']) || !isset($_SESSION['senha']) || !isset($_SESSION['id'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$email = $_SESSION['email'];
$id_usuario = $_SESSION['id'];

// Configurações do banco de dados
$host = "localhost";
$porta = 3306;
$utilizador = "root";
$senha_db = ""; 
$base_dados = "reunioes_al";

// Conectar ao banco de dados
$conn = new mysqli($host, $utilizador, $senha_db, $base_dados, $porta);

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

// Definir charset para evitar problemas de codificação
$conn->set_charset("utf8");

$message = '';
$messageType = '';
$userData = null;

// Buscar dados atuais do usuário com tratamento de erro
$sql = "SELECT * FROM utilizadores WHERE id_utilizador = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Erro na preparação da consulta: " . $conn->error);
}

$stmt->bind_param("i", $id_usuario);

if (!$stmt->execute()) {
    die("Erro na execução da consulta: " . $stmt->error);
}

$result = $stmt->get_result();
$userData = $result->fetch_assoc();
$stmt->close();

// Verificar se o usuário existe
if (!$userData) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $cargo = trim($_POST['cargo'] ?? '');
    $novo_email = trim($_POST['email'] ?? '');
    $senha_atual = $_POST['senha_atual'] ?? '';
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirma_senha = $_POST['confirma_senha'] ?? '';
    
    // Validações
    if (empty($nome) || empty($cargo) || empty($novo_email)) {
        $message = "Todos os campos obrigatórios devem ser preenchidos.";
        $messageType = "error";
    } elseif (!filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
        $message = "Email inválido.";
        $messageType = "error";
    } elseif (!empty($nova_senha) && $nova_senha !== $confirma_senha) {
        $message = "A confirmação da senha não confere.";
        $messageType = "error";

    } else {
        $updateSuccess = false;
        
        // Verificar se vai alterar senha
        if (!empty($nova_senha)) {
            // Verificar senha atual
            $senhaAtualCorreta = false;
            
            // Tentar verificar com password_verify primeiro (senha com hash)
            if (password_verify($senha_atual, $userData['senha'])) {
                $senhaAtualCorreta = true;
            } 
            // Se não funcionou, tentar comparação direta (senha sem hash - compatibilidade)
            elseif ($senha_atual === $userData['senha']) {
                $senhaAtualCorreta = true;
            }
            
            if ($senhaAtualCorreta) {
                // Atualizar com nova senha
                $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $sql = "UPDATE utilizadores SET nome = ?, cargo = ?, email = ?, senha = ? WHERE id_utilizador = ?";
                $stmt = $conn->prepare($sql);
                
                if ($stmt === false) {
                    $message = "Erro na preparação da consulta de atualização: " . $conn->error;
                    $messageType = "error";
                } else {
                    $stmt->bind_param("ssssi", $nome, $cargo, $novo_email, $senha_hash, $id_usuario);
                    
                    if ($stmt->execute()) {
                        $updateSuccess = true;
                        // Atualizar sessão com nova senha
                        $_SESSION['senha'] = $senha_hash;
                    } else {
                        $message = "Erro ao executar atualização: " . $stmt->error;
                        $messageType = "error";
                    }
                    $stmt->close();
                }
            } else {
                $message = "Senha atual incorreta.";
                $messageType = "error";
            }
        } else {
            // Atualizar sem alterar senha
            $sql = "UPDATE utilizadores SET nome = ?, cargo = ?, email = ? WHERE id_utilizador = ?";
            $stmt = $conn->prepare($sql);
            
            if ($stmt === false) {
                $message = "Erro na preparação da consulta de atualização: " . $conn->error;
                $messageType = "error";
            } else {
                $stmt->bind_param("sssi", $nome, $cargo, $novo_email, $id_usuario);
                
                if ($stmt->execute()) {
                    $updateSuccess = true;
                } else {
                    $message = "Erro ao executar atualização: " . $stmt->error;
                    $messageType = "error";
                }
                $stmt->close();
            }
        }
        // Verifica se o botão delete foi clicado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    if ($conn->connect_error) {
        die("Erro na conexão: " . $conn->connect_error);
    }

    // Preparar query para deletar o usuário logado
    $sqlDelete = "DELETE FROM utilizadores WHERE id_utilizador = ?";
    $stmtDelete = $conn->prepare($sqlDelete);

    if ($stmtDelete === false) {
        die("Erro na preparação da consulta DELETE: " . $conn->error);
    }

    $stmtDelete->bind_param("i", $id_usuario);

    if ($stmtDelete->execute()) {
        session_destroy();
        header("Location: login.php"); 
        exit();
    } else {
        $message = "Erro ao excluir conta: " . $stmtDelete->error;
        $messageType = "error";
    }

    $stmtDelete->close();
    $conn->close();
}

        if ($updateSuccess) {
            // Atualizar sessão
            $_SESSION['user'] = $nome;
            $_SESSION['email'] = $novo_email;
            
            $message = "Dados atualizados com sucesso!";
            $messageType = "success";
            
            // Recarregar dados do usuário
            $userData['nome'] = $nome;
            $userData['cargo'] = $cargo;
            $userData['email'] = $novo_email;
        } elseif (empty($message)) {
            $message = "Erro ao atualizar dados.";
            $messageType = "error";
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações da Conta</title>
<Style>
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

/* ===== NAVEGAÇÃO LATERAL ===== */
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

nav ul li a:hover {
    background: rgba(255,255,255,0.1);
}

/* ===== HEADER DIREITO ===== */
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

/* ===== CONTEÚDO PRINCIPAL ===== */
main {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    background: rgba(255,255,255,0.95);
    margin: 20px;
    border-radius: 10px;
}

.page-header {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #3498db;
}

.page-header h1 {
    color: #2c3e50;
    font-size: 2rem;
    margin-left: 15px;
}

.back-btn {
    background: #95a5a6;
    color: white;
    padding: 10px 15px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    font-size: 1rem;
    transition: all 0.3s;
}

.back-btn:hover {
    background: #7f8c8d;
    transform: translateY(-2px);
}

/* ===== FORMULÁRIO ===== */
.config-form {
    max-width: 800px;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 1rem;
}

.field-container {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 10px;
}

.current-value {
    flex: 1;
    padding: 12px 15px;
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    color: #495057;
    font-size: 1rem;
}

.current-password {
    font-family: monospace;
    letter-spacing: 2px;
}

.form-input {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
    display: none;
}

.form-input:focus {
    outline: none;
    border-color: #3498db;
}

.form-input.editing {
    display: block;
}

/* ===== SEÇÃO DE PASSWORD ===== */
.password-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-top: 30px;
    border-left: 4px solid #e74c3c;
}

.password-section h3 {
    color: #e74c3c;
    margin-bottom: 15px;
}

.password-input-container {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: #7f8c8d;
    font-size: 1.2rem;
}

/* ===== MENSAGENS ===== */
.message {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 500;
}

.message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* ===== BOTÕES ===== */
.btn {
    padding: 15px 30px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1.1rem;
    font-weight: 600;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-block;
}

/* Botões primários */
.save-btn, .btn-primary {
    background: #27ae60;
    color: white;
}

.save-btn:hover, .btn-primary:hover {
    background: #219a52;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
}

/* Botões secundários */
.cancel-btn, .btn-secondary {
    background: #95a5a6;
    color: white;
}

.cancel-btn:hover, .btn-secondary:hover {
    background: #7f8c8d;
    transform: translateY(-2px);
}

/* Botões de perigo */
.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn-danger:hover {
    background: #c0392b;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
}

/* Botões pequenos */
.edit-btn, .show-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.3s;
    white-space: nowrap;
}

.edit-btn:hover, .show-btn:hover {
    background: #2980b9;
    transform: translateY(-1px);
}

/* Grupo de botões */
.button-group {
    display: flex;
    gap: 15px;
    align-items: center;
    margin-top: 30px;
    flex-wrap: wrap;
}

/* ===== RESPONSIVIDADE ===== */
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
        padding: 15px;
    }
    
    .config-form {
        padding: 20px;
    }
    
    .field-container {
        flex-direction: column;
        align-items: stretch;
    }
    
    .button-group {
        flex-direction: column;
        gap: 10px;
    }
    
    .btn {
        width: 100%;
        text-align: center;
    }
    
    .header-right {
        position: relative;
        top: auto;
        right: auto;
        justify-content: center;
        margin-bottom: 20px;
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
            <li><a href="gerir.php">Gerir Reuniões</a></li>
        </ul>
    </nav>

    <div class="header-right">
        <div class="user-menu">
            <div class="user-name"><?= htmlspecialchars($user)?></div>
            <div class="user-email"><?= htmlspecialchars($email) ?></div>
            <div class="user-dropdown">
                <a href="configuracoes.php">⚙️ Configurações</a>
                <a href="logout.php">🚪 Sair</a>
            </div>
        </div>
    </div>

    <main>
        <div class="page-header">
            <a href="calendario.php" class="back-btn">← Voltar</a>
            <h1>⚙️ Configurações da Conta</h1>
        </div>

        <?php if ($message): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="config-form" id="configForm">
            <div class="form-group">
                <label>Nome Completo:</label>
                <div class="field-container">
                    <div class="current-value" id="current-nome"><?= htmlspecialchars($userData['nome'] ?? $user) ?></div>
                    <button type="button" class="edit-btn" onclick="toggleEdit('nome')">✏️ Editar</button>
                </div>
                <input type="text" name="nome" class="form-input" id="input-nome" value="<?= htmlspecialchars($userData['nome'] ?? $user) ?>" required>
            </div>

            <div class="form-group">
                <label>Cargo:</label>
                <div class="field-container">
                    <div class="current-value" id="current-cargo"><?= htmlspecialchars($userData['cargo'] ?? 'Não informado') ?></div>
                    <button type="button" class="edit-btn" onclick="toggleEdit('cargo')">✏️ Editar</button>
                </div>
             <select name="cargo" class="form-input" id="input-cargo" value="<?= htmlspecialchars($userData['cargo'] ?? '') ?>" required>
              <option value="Funcionário">Funcionário</option>
              <option value="Professor">Professor</option>
            </select>
            </div>

            <div class="form-group">
                <label>Email:</label>
                <div class="field-container">
                    <div class="current-value" id="current-email"><?= htmlspecialchars($userData['email'] ?? $email) ?></div>
                    <button type="button" class="edit-btn" onclick="toggleEdit('email')">✏️ Editar</button>
                </div>
                <input type="email" name="email" class="form-input" id="input-email" value="<?= htmlspecialchars($userData['email'] ?? $email) ?>" required>
            </div>

            <div class="password-section">
                <h3>🔒 Alterar Senha</h3>
                
                <div class="form-group">
                    <label>Senha Atual:</label>
                    <div class="field-container">
                        <div class="current-value current-password" id="current-senha">••••••••••</div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Senha Atual (para confirmação):</label>
                    <div class="password-input-container">
                        <input type="password" name="senha_atual" class="form-input" id="senha-atual" placeholder="Digite sua senha atual">
                        <button type="button" class="password-toggle" onclick="toggleInputPassword('senha-atual')">👁️</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Nova Senha:</label>
                    <div class="password-input-container">
                        <input type="password" name="nova_senha" class="form-input" id="nova-senha" placeholder="Digite a nova senha (mínimo 6 caracteres)">
                        <button type="button" class="password-toggle" onclick="toggleInputPassword('nova-senha')">👁️</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirmar Nova Senha:</label>
                    <div class="password-input-container">
                        <input type="password" name="confirma_senha" class="form-input" id="confirma-senha" placeholder="Confirme a nova senha">
                        <button type="button" class="password-toggle" onclick="toggleInputPassword('confirma-senha')">👁️</button>
                    </div>
                </div>
            </div>
<div class="button-group">
    <button type="submit" class="btn btn-primary">Guardar Alterações</button>
    <button type="button" class="btn btn-secondary">Cancelar</button>
    <button type="button" class="btn btn-danger" onclick="confirmDeleteAccount()">Apagar Conta</button>
</div>
    <script>
        let originalPassword = '<?= htmlspecialchars($userData['senha'] ?? '') ?>';
   
        
        function toggleEdit(field) {
            const currentDiv = document.getElementById(`current-${field}`);
            const inputField = document.getElementById(`input-${field}`);
            
            if (inputField.classList.contains('editing')) {
                // Cancelar edição
                inputField.classList.remove('editing');
                currentDiv.style.display = 'block';
                inputField.value = inputField.getAttribute('data-original') || inputField.value;
            } else {
                // Iniciar edição
                inputField.setAttribute('data-original', inputField.value);
                inputField.classList.add('editing');
                currentDiv.style.display = 'none';
                inputField.focus();
            }
        }


function confirmDeleteAccount() {
    // Primeira confirmação
    if (confirm("Tem certeza que deseja apagar sua conta? Esta ação não pode ser desfeita!")) {
        
        // Segunda confirmação para maior segurança
        if (confirm("ATENÇÃO: Todos os seus dados serão perdidos permanentemente. Confirma mesmo assim?")) {
            
            // Habilita o campo hidden e submete o formulário
            document.getElementById('deleteAccountInput').disabled = false;
            document.getElementById('deleteAccountForm').submit();
        }
    }
}

// Alternativa mais simples com apenas uma confirmação:
function confirmDeleteAccountSimple() {
    if (confirm("Tem certeza que deseja apagar sua conta permanentemente?")) {
        document.getElementById('deleteAccountInput').disabled = false;
        document.getElementById('deleteAccountForm').submit();
    }
}

        function toggleInputPassword(inputId) {
            const input = document.getElementById(inputId);
            const button = input.nextElementSibling;
            
            if (input.type === 'password') {
                input.type = 'text';
                button.textContent = '🙈';
            } else {
                input.type = 'password';
                button.textContent = '👁️';
            }
        }

        function cancelEdit() {
            // Resetar todos os campos para valores originais
            const inputs = document.querySelectorAll('.form-input');
            inputs.forEach(input => {
                if (input.classList.contains('editing')) {
                    input.classList.remove('editing');
                    const fieldName = input.name;
                    const currentDiv = document.getElementById(`current-${fieldName}`);
                    if (currentDiv) {
                        currentDiv.style.display = 'block';
                    }
                }
                // Limpar campos de senha
                if (input.name.includes('senha')) {
                    input.value = '';
                }
            });
        }

        // Auto-mostrar inputs de senha quando começar a digitar
        document.querySelectorAll('input[name*="senha"]').forEach(input => {
            input.addEventListener('focus', function() {
                this.classList.add('editing');
            });
        });

        // Mostrar inputs de senha sempre
        document.querySelectorAll('input[name*="senha"]').forEach(input => {
            input.classList.add('editing');
        });
    </script>
</body>
</html>