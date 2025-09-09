<?php
session_start();

// Verifica se o usuário está autenticado
if (!isset($_SESSION['email']) || !isset($_SESSION['user']) || !isset($_SESSION['senha']) || !isset($_SESSION['id'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$id_usuario = $_SESSION['id'];

// Configurações do banco de dados
$host = "localhost";
$porta = 3306;
$utilizador = "root";
$senha_db = ""; 
$base_dados = "reunioes_al";

$mensagem = '';
$tipo_mensagem = '';

// Processar formulário apenas se foi enviado via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Conectar ao banco de dados
    $conn = new mysqli($host, $utilizador, $senha_db, $base_dados, $porta);
    $conn->set_charset("utf8mb4");

    if ($conn->connect_error) {
        die("Erro na conexão: " . $conn->connect_error);
    }

    // Sanitizar e validar dados
 $descricao = $conn->real_escape_string(trim($_POST['descricao']));
$tema = $conn->real_escape_string($_POST['tema']);
$data = $conn->real_escape_string($_POST['data']);
$inicio = $conn->real_escape_string($_POST['inicio']);
$termino = $conn->real_escape_string($_POST['termino']);
$local = $conn->real_escape_string(trim($_POST['local']));

$tema_final = '';
$mensagem = '';
$tipo_mensagem = '';

switch ($tema) {
    case 'equipa_educativa':
        if (isset($_POST['turmas']) && is_array($_POST['turmas'])) {
            $turmas = array_map(fn($t) => $conn->real_escape_string($t), $_POST['turmas']);
            $tema_final = 'Equipa Educativa - ' . implode(', ', $turmas);
        }
        break;

    case 'diretores_de_turma':
        if (isset($_POST['ciclos']) && is_array($_POST['ciclos'])) {
            $ciclos = array_map('trim', $_POST['ciclos']);
            $tema_final = 'Diretores de Turma - ' . implode(' e ', $ciclos);
        }
        break;

    case 'departamento':
        if (!empty($_POST['departamento_escolhido'])) {
            $departamento = $conn->real_escape_string($_POST['departamento_escolhido']);
            $tema_final = 'Departamento de ' . $departamento;
        } else {
            $mensagem = "❌ Por favor, selecione o departamento!";
            $tipo_mensagem = 'erro';
        }
        break;

    case 'ptd':
    case 'led':
        if (!empty($_POST['participantes'])) {
            $participantes = $conn->real_escape_string(trim($_POST['participantes']));
            $tema_final = strtoupper($tema) . ' - ' . $participantes;
        } else {
            $mensagem = "❌ Por favor, indique os participantes!";
            $tipo_mensagem = 'erro';
        }
        break;

    case 'outra':
        $tema_outro = isset($_POST['tema_outro']) ? trim($_POST['tema_outro']) : '';
        $participantes = isset($_POST['participantes']) ? trim($_POST['participantes']) : '';

        if ($tema_outro !== '' && $participantes !== '') {
            $tema_outro = $conn->real_escape_string($tema_outro);
            $participantes = $conn->real_escape_string($participantes);
            $tema_final = $tema_outro . ' - ' . $participantes;
        } elseif ($tema_outro !== '' && $participantes === '') {
            $mensagem = "❌ Por favor, indique os participantes!";
            $tipo_mensagem = 'erro';
        } elseif ($tema_outro === '') {
            $mensagem = "❌ Por favor, preencha o campo 'Outro Tema'.";
            $tipo_mensagem = 'erro';
        }
        break;

    default:
        $tema_final = ucfirst($tema); // Conselho Pedagógico, etc.
}

    // Validações
    $erro = false;
    
    // Verificar se a data não é no passado
    if ($data < date('Y-m-d')) {
        $mensagem = "❌ Não é possível agendar reuniões para datas passadas!";
        $tipo_mensagem = 'erro';
        $erro = true;
    }
    
    // Verificar se a hora de término é posterior à de início
    if (!$erro && $inicio >= $termino) {
        $mensagem = "❌ A hora de término deve ser posterior à hora de início!";
        $tipo_mensagem = 'erro';
        $erro = true;
    }

    // Validar tema específico
    if (!$erro && $tema === 'outra' && empty(trim($_POST['tema_outro']))) {
        $mensagem = "❌ Por favor, especifique o tema personalizado!";
        $tipo_mensagem = 'erro';
        $erro = true;
    }

    if (!$erro && $tema === 'equipa_educativa' && (!isset($_POST['turmas']) || empty($_POST['turmas']))) {
        $mensagem = "❌ Por favor, selecione pelo menos uma turma!";
        $tipo_mensagem = 'erro';
        $erro = true;
    }

    // Verificar se já existe reunião no mesmo horário para o mesmo responsável
    if (!$erro) {
        $check_query = "SELECT id_reuniao FROM reunioes 
                       WHERE id_resp = '$id_usuario' 
                       AND data_reuniao = '$data' 
                       AND ((inicio <= '$inicio' AND termino > '$inicio') 
                            OR (inicio < '$termino' AND termino >= '$termino')
                            OR (inicio >= '$inicio' AND termino <= '$termino'))";
        
        $check_result = $conn->query($check_query);
        if ($check_result && $check_result->num_rows > 0) {
            $mensagem = "❌ Já existe uma reunião agendada neste horário!";
            $tipo_mensagem = 'erro';
            $erro = true;
        }
    }

    // Se não houver erros, inserir a reunião
    if (!$erro) {
       
$query = "INSERT INTO reunioes (ot, tema, data_reuniao, inicio, termino, local, id_resp, data_agendamento) 
          VALUES ('$descricao', '$tema_final', '$data', '$inicio', '$termino', '$local', '$id_usuario', NOW())";
        if ($conn->query($query)) {
            $mensagem = "✅ Reunião agendada com sucesso!";
            $tipo_mensagem = 'sucesso';
            // Limpar campos após sucesso
            $_POST = array();
        } else {
            $mensagem = "❌ Erro ao agendar reunião: " . $conn->error;
            $tipo_mensagem = 'erro';
        }
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Reunião</title>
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
            min-height: 100vh;
        }

        /* Navegação lateral */
        nav {
            width: 220px;
            background: #161515;
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            flex-shrink: 0;
            min-height: 100vh;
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
        nav ul li a.active {
            background: rgba(255,255,255,0.2);
        }

        /* Header direito */
        .header-right {
            position: fixed;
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
            justify-content: center;
            align-items: center;
            padding: 10px;
            height: 100vh;
            overflow: hidden;
        }

        .form-container {
            background: rgba(255,255,255,0.95);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 700px;
    max-height: 90vh;
    overflow-y: auto;
            margin-top: 40px;
        }

        .form-container h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.6rem;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }

        .mensagem {
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-weight: bold;
            text-align: center;
            font-size: 0.9rem;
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

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52,152,219,0.1);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        /* Campos dinâmicos */
        .campo-dinamico {
            display: none;
            margin-top: 10px;
    max-height: 300px;
    overflow-y: auto;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }

        .campo-dinamico.ativo {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .turmas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .turma-checkbox {
            display: flex;
            align-items: center;
            padding: 8px 12px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .turma-checkbox:hover {
            background: #f0f8ff;
            border-color: #3498db;
        }

        .turma-checkbox input[type="checkbox"] {
            width: auto;
            margin-right: 8px;
        }

        .turma-checkbox.selecionada {
            background: #e3f2fd;
            border-color: #2196f3;
            color: #1976d2;
        }

        /* Responsividade */
        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }
            nav {
                width: 100%;
                min-height: auto;
                flex-direction: row;
                padding: 10px;
                justify-content: space-around;
            }
            nav ul {
                display: flex;
                gap: 10px;
                width: 100%;
                justify-content: center;
            }
            .header-right {
                position: relative;
                top: auto;
                right: auto;
                margin: 10px;
            }
            main {
                min-height: auto;
                padding: 10px;
            }
            .form-container {
                margin-top: 20px;
                padding: 20px;
            }
            .form-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .form-actions {
                flex-direction: column;
            }
            .turmas-grid {
                grid-template-columns: 1fr;
            }
        }
        /* CSS Completo - Adicione estes estilos ao seu CSS existente */

/* ===== ESTILOS PARA OS GRUPOS DE TURMAS ===== */
.turmas-container {
    max-height: 400px;
    overflow-y: auto;
    padding: 10px;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    background: #fafafa;
}

.ciclo-grupo {
    margin-bottom: 25px;
    padding: 15px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    border-left: 4px solid #3498db;
}

.ciclo-titulo {
    margin-bottom: 15px;
    padding-bottom: 8px;
    border-bottom: 2px solid #f0f0f0;
}

.ciclo-titulo h4 {
    color: #2c3e50;
    font-size: 1.1rem;
    font-weight: 700;
    margin: 0 0 5px 0;
    display: flex;
    align-items: center;
}

.ciclo-titulo h4::before {
    content: "🎓";
    margin-right: 8px;
    font-size: 1.2rem;
}

.ciclo-subtitulo {
    color: #666;
    font-size: 0.85rem;
    font-style: italic;
    font-weight: 400;
}

/* ===== ESTILOS PARA OS BOTÕES DE SELEÇÃO RÁPIDA ===== */
.selecao-rapida {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    text-align: center;
}

.selecao-rapida::before {
    content: "⚡ Seleção Rápida";
    display: block;
    font-weight: 700;
    color: #495057;
    margin-bottom: 10px;
    font-size: 0.9rem;
}

.btn-selecao {
    display: inline-block;
    margin: 5px;
    padding: 8px 15px;
    background: #6c757d;
    color: white;
    border: none;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.btn-selecao:hover {
    background: #495057;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.btn-selecao:active {
    transform: translateY(0);
}

/* Cores específicas para cada botão */
.btn-selecao:nth-child(1) { background: #28a745; } /* Selecionar Todas */
.btn-selecao:nth-child(1):hover { background: #218838; }

.btn-selecao:nth-child(2) { background: #dc3545; } /* Desselecionar Todas */
.btn-selecao:nth-child(2):hover { background: #c82333; }

.btn-selecao:nth-child(3) { background: #007bff; } /* 7º Ano */
.btn-selecao:nth-child(3):hover { background: #0056b3; }

.btn-selecao:nth-child(4) { background: #17a2b8; } /* 8º Ano */
.btn-selecao:nth-child(4):hover { background: #138496; }

.btn-selecao:nth-child(5) { background: #6f42c1; } /* 9º Ano */
.btn-selecao:nth-child(5):hover { background: #5a32a3; }

/* ===== MELHORIAS NOS CHECKBOXES DE TURMAS ===== */
.turma-checkbox {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    user-select: none;
}

.turma-checkbox:hover {
    background: #f8f9fa;
    border-color: #3498db;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.turma-checkbox input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-right: 10px;
    accent-color: #3498db;
    cursor: pointer;
}

.turma-checkbox label {
    font-weight: 600;
    color: #495057;
    cursor: pointer;
    margin: 0;
    flex: 1;
    font-size: 0.9rem;
}

.turma-checkbox.selecionada {
    background: linear-gradient(135deg, #e3f2fd, #f0f8ff);
    border-color: #2196f3;
    color: #1976d2;
    box-shadow: 0 2px 8px rgba(33, 150, 243, 0.2);
}

.turma-checkbox.selecionada::after {
    content: "✓";
    position: absolute;
    right: 10px;
    color: #2196f3;
    font-weight: bold;
    font-size: 1.1rem;
}

.turma-checkbox.selecionada label {
    color: #1976d2;
    font-weight: 700;
}

/* ===== SCROLLBAR PERSONALIZADA ===== */
.turmas-container::-webkit-scrollbar,
.campo-dinamico::-webkit-scrollbar {
    width: 8px;
}

.turmas-container::-webkit-scrollbar-track,
.campo-dinamico::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.turmas-container::-webkit-scrollbar-thumb,
.campo-dinamico::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

.turmas-container::-webkit-scrollbar-thumb:hover,
.campo-dinamico::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* ===== ANIMAÇÕES APRIMORADAS ===== */
.campo-dinamico {
    animation-duration: 0.4s;
    animation-fill-mode: both;
}

.campo-dinamico.ativo {
    animation-name: slideInDown;
}

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
        max-height: 0;
    }
    to {
        opacity: 1;
        transform: translateY(0);
        max-height: 500px;
    }
}

/* ===== RESPONSIVIDADE APRIMORADA ===== */
@media (max-width: 768px) {
    .turmas-container {
        max-height: 300px;
        padding: 10px 5px;
    }
    
    .ciclo-grupo {
        margin-bottom: 20px;
        padding: 10px;
    }
    
    .ciclo-titulo h4 {
        font-size: 1rem;
    }
    
    .turma-checkbox {
        padding: 8px 12px;
        margin-bottom: 5px;
    }
    
    .turma-checkbox label {
        font-size: 0.85rem;
    }
    
    .btn-selecao {
        padding: 6px 12px;
        font-size: 0.75rem;
        margin: 3px;
    }
    
    .selecao-rapida {
        padding: 10px;
    }
}

@media (max-width: 480px) {
    .turmas-grid {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    
    .btn-selecao {
        display: block;
        width: 100%;
        margin: 5px 0;
    }
    
    .ciclo-titulo h4::before {
        font-size: 1rem;
    }
}

/* ===== ESTADOS DE FOCO E ACESSIBILIDADE ===== */
.turma-checkbox:focus-within {
    outline: 2px solid #3498db;
    outline-offset: 2px;
}

.btn-selecao:focus {
    outline: 2px solid #ffffff;
    outline-offset: 2px;
}

/* ===== LOADING STATES ===== */
.form-container.loading {
    opacity: 0.7;
    pointer-events: none;
}

.form-container.loading::after {
    content: "Carregando...";
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(0,0,0,0.8);
    color: white;
    padding: 10px 20px;
    border-radius: 4px;
    font-weight: bold;
}

/* ===== MELHORIAS GERAIS ===== */
.form-group label {
    position: relative;
}




.form-group label[for="tema_outro"]::after,
.form-group .optional::after {
    display: none;
}

/* ===== TOAST NOTIFICATIONS ===== */
.toast {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 8px;
    color: white;
    font-weight: 600;
    z-index: 9999;
    opacity: 0;
    transform: translateX(100%);
    transition: all 0.3s ease;
}

.toast.show {
    opacity: 1;
    transform: translateX(0);
}

.toast.success {
    background: #28a745;
}

.toast.error {
    background: #dc3545;
}

.toast.warning {
    background: #ffc107;
    color: #212529;
}
/* ===== ESTILOS PARA O CAMPO DE CICLOS ===== */
#campoCiclos {
    margin-top: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    display: none; /* será mostrado via JS com .ativo */
    animation: fadeIn 0.3s ease;
}

#campoCiclos.ativo {
    display: block;
}

#campoCiclos label {
    font-weight: 600;
    color: #2c3e50;
    margin-right: 25px;
    font-size: 1rem;
    cursor: pointer;
}

#campoCiclos input[type="checkbox"] {
    accent-color: #3498db;
    margin-right: 8px;
    width: 18px;
    height: 18px;
    vertical-align: middle;
    cursor: pointer;
}

#campoCiclos > div {
    margin-top: 10px;
}

#campoCiclos label[for] {
    font-weight: 500;
    color: #495057;
    font-size: 0.98rem;
}

@media (max-width: 768px) {
    #campoCiclos {
        padding: 10px;
    }
    #campoCiclos label {
        font-size: 0.95rem;
        margin-right: 15px;
    }
}
/* ===== ESTILOS PARA O CAMPO DEPARTAMENTO ===== */
#campoDepartamento {
    margin-top: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    display: none; /* será mostrado via JS com .ativo */
    animation: fadeIn 0.3s ease;
}

#campoDepartamento.ativo {
    display: block;
}

#campoDepartamento label {
    font-weight: 600;
    color: #2c3e50;
    font-size: 1rem;
    margin-bottom: 8px;
    display: block;
}

#departamento_escolhido {
    width: 100%;
    padding: 8px 12px;
    border: 2px solid #ddd;
    border-radius: 6px;
    font-size: 0.95rem;
    background: white;
    transition: border-color 0.3s, box-shadow 0.3s;
    margin-top: 8px;
}

#departamento_escolhido:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 2px rgba(52,152,219,0.1);
    outline: none;
}

@media (max-width: 768px) {
    #campoDepartamento {
        padding: 10px;
    }
    #campoDepartamento label {
        font-size: 0.95rem;
    }
    #departamento_escolhido {
        font-size: 0.92rem;
    }
}
#campoParticipantes label[for="participantes"],
#campoOutro label[for="tema_outro"] {
    font-weight: 600;
    color: #2c3e50;
    font-size: 1rem;
    margin-bottom: 8px;
    display: block;
}
#tema_outro,
#participantes {
    width: 100%;
    padding: 8px 12px;
    border: 2px solid #ddd;
    border-radius: 6px;
    font-size: 0.95rem;
    background: white;
    transition: border-color 0.3s, box-shadow 0.3s;
    margin-top: 8px;
}
#participantes:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 2px rgba(52,152,219,0.1);
    outline: none;
}
    </style>
</head>
<body>
    <nav>
        <h1>MENU</h1>
        <ul>
            <li><a href="calendario.php">Calendário</a></li>
            <li><a href="marcar.php" class="active">Agendar</a></li>
            <li><a href="gerir.php">Gerir Reuniões</a></li>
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
        <div class="form-container">
            <h1>📅 Agendar Reunião</h1>
            
            <?php if ($mensagem): ?>
                <div class="mensagem <?= $tipo_mensagem ?>">
                    <?= $mensagem ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="reuniaoForm">  
              <div class="form-group">
                    <label for="tema">📋 Reunião de:</label>
         <select id="tema" name="tema" required>
    <option value="">Selecione uma Reunião</option>
    <option value="conselho_pedagogico" <?= (isset($_POST['tema']) && $_POST['tema'] == 'conselho_pedagogico') ? 'selected' : '' ?>>
        Conselho Pedagógico
    </option>
    <option value="departamento" <?= (isset($_POST['tema']) && $_POST['tema'] == 'departamento') ? 'selected' : '' ?>>
        Departamento de:
    </option>
    <option value="ptd" <?= (isset($_POST['tema']) && $_POST['tema'] == 'ptd') ? 'selected' : '' ?>>
        PTD
    </option>
    <option value="led" <?= (isset($_POST['tema']) && $_POST['tema'] == 'led') ? 'selected' : '' ?>>
        LED
    </option>
    <option value="diretores_de_turma" <?= (isset($_POST['tema']) && $_POST['tema'] == 'diretores_de_turma') ? 'selected' : '' ?>>
        Diretores de Turma
    </option>
    <option value="equipa_educativa" <?= (isset($_POST['tema']) && $_POST['tema'] == 'equipa_educativa') ? 'selected' : '' ?>>
        Equipa Educativa
    </option>
    <option value="outra" <?= (isset($_POST['tema']) && $_POST['tema'] == 'outra') ? 'selected' : '' ?>>
        Outra
    </option>
</select>


                    <div id="campoDepartamento" class="campo-dinamico">
    <label for="departamento_escolhido">Escolha o departamento:</label>
    <select id="departamento_escolhido" name="departamento_escolhido">
        <option value="">Selecione o departamento</option>
        <option value="Expressões">Expressões</option>
        <option value="Ciências Experimentais">Ciências Experimentais</option>
        <option value="Ciências Sociais e Humanas">Ciências Sociais e Humanas</option>
        <option value="Línguas">Línguas</option>
        <option value="Ensino Especial">Ensino Especial</option>
    </select>
</div>
</div>

<div id="campoTurmas" class="campo-dinamico">
    <label>👥 Selecione as turmas:</label>
    <div class="turmas-container">
        
        <!-- 2º CICLO -->
        <div class="ciclo-grupo">
            <div class="ciclo-titulo">
                <h4>2º Ciclo </h4>
                <span class="ciclo-subtitulo">5º e 6º Ano do Ensino Básico</span>
            </div>
            <div class="turmas-grid">
                <?php
                $turmas_2ciclo = ['5ºA', '5ºB', '5ºC', '5ºD','5ºE','5ºF','5ºG','5ºH','5ºI','5ºJ','6ºA', '6ºB', '6ºC', '6ºD','6ºE','6ºF','6ºG','6H','6ºI','6ºJ'];
                $turmas_selecionadas = isset($_POST['turmas']) ? $_POST['turmas'] : [];
                foreach ($turmas_2ciclo as $turma):
                    $checked = in_array($turma, $turmas_selecionadas) ? 'checked' : '';
                    $classe_selecionada = $checked ? 'selecionada' : '';
                ?>
                    <div class="turma-checkbox <?= $classe_selecionada ?>">
                        <input type="checkbox" name="turmas[]" value="<?= $turma ?>" 
                               id="turma_<?= $turma ?>" <?= $checked ?>>
                        <label for="turma_<?= $turma ?>"><?= $turma ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <div class="ciclo-grupo">
            <div class="ciclo-titulo">
                <h4>3º Ciclo </h4>
                <span class="ciclo-subtitulo">5º e 6º Ano do Ensino Básico</span>
            </div>
            <div class="turmas-grid">
                <?php
                $turmas_2ciclo = ['7ºA','7ºB','7ºC','8ºD','8ºA','8ºB','8ºC','8ºD','9ºA','9ºB','9ºC','9ºD'];
                $turmas_selecionadas = isset($_POST['turmas']) ? $_POST['turmas'] : [];
                foreach ($turmas_2ciclo as $turma):
                    $checked = in_array($turma, $turmas_selecionadas) ? 'checked' : '';
                    $classe_selecionada = $checked ? 'selecionada' : '';
                ?>
                    <div class="turma-checkbox <?= $classe_selecionada ?>">
                        <input type="checkbox" name="turmas[]" value="<?= $turma ?>" 
                               id="turma_<?= $turma ?>" <?= $checked ?>>
                        <label for="turma_<?= $turma ?>"><?= $turma ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <!-- Botões de Seleção Rápida -->
        <div class="selecao-rapida">
            <button type="button" class="btn-selecao" onclick="selecionarTodas()">✅ Selecionar Todas</button>
            <button type="button" class="btn-selecao" onclick="deselecionarTodas()">❌ Desselecionar Todas</button>
            <button type="button" class="btn-selecao" onclick="selecionarAno('7')">📚 Todas do 7º Ano</button>
            <button type="button" class="btn-selecao" onclick="selecionarAno('8')">📖 Todas do 8º Ano</button>
            <button type="button" class="btn-selecao" onclick="selecionarAno('9')">🎓 Todas do 9º Ano</button>
            <button type="button" class="btn-selecao" onclick="selecionarCiclo('2')">🧮 Todas do 2º Ciclo</button>
            <button type="button" class="btn-selecao" onclick="selecionarCiclo('3')">🎓 Todas do 3º Ciclo</button>
        </div>
    </div>
</div>
<div id="campoCiclos" class="campo-dinamico">
    <label>Selecione o(s) ciclo(s):</label>
    <div>
        <label>
            <input type="checkbox" name="ciclos[]" value="2º Ciclo"
                <?= (isset($_POST['ciclos']) && in_array('2º Ciclo', $_POST['ciclos'])) ? 'checked' : '' ?>>
            2º Ciclo 
            <input style="margin-left: 20px;" type="checkbox" name="ciclos[]" value="3º Ciclo"
                <?= (isset($_POST['ciclos']) && in_array('3º Ciclo', $_POST['ciclos'])) ? 'checked' : '' ?>>
            3º Ciclo
           
        </label>
    </div>
</div>
<div id="campoOutro" class="campo-dinamico">
    <label for="tema_outro">✏️ Especifique a Reunião:</label>
    <input type="text" id="tema_outro" name="tema_outro" 
           value="<?= isset($_POST['tema_outro']) ? htmlspecialchars($_POST['tema_outro']) : '' ?>" >
</div>

<div id="campoParticipantes" class="campo-dinamico">
    <label for="participantes">👨‍💼👩‍💼Participantes:</label>
    <input type="text" id="participantes" name="participantes"
        value="<?= isset($_POST['participantes']) ? htmlspecialchars($_POST['participantes']) : '' ?>">
</div>
   <div class="form-group">
    <label for="descricao">Ordem de trabalhos: </label>
    <textarea id="descricao" name="descricao" rows="3" required><?= isset($_POST['descricao']) ? htmlspecialchars($_POST['descricao']) : '' ?></textarea>
</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="data">📅 Data:</label>
                        <input type="date" id="data" name="data" 
                               value="<?= isset($_POST['data']) ? $_POST['data'] : '' ?>" 
                               min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="inicio">🕐 Início:</label>
                        <input type="time" id="inicio" name="inicio" 
                               value="<?= isset($_POST['inicio']) ? $_POST['inicio'] : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="termino">🕑 Término:</label>
                        <input type="time" id="termino" name="termino" 
                               value="<?= isset($_POST['termino']) ? $_POST['termino'] : '' ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="local">📍 Local:</label>
                    <input type="text" id="local" name="local" 
                           value="<?= isset($_POST['local']) ? htmlspecialchars($_POST['local']) : '' ?>" 
                           placeholder="Ex: Sala de Reuniões A" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">✅ Agendar Reunião</button>
                    <a href="calendario.php" class="btn btn-secondary">📅 Ver Calendário</a>
                </div>
            </form>
        </div>
    </main>

    <script>
        function selecionarCiclo(ciclo) {
    let anos = [];
    if (ciclo === '2') anos = ['5', '6'];
    if (ciclo === '3') anos = ['7', '8', '9'];
    const checkboxes = document.querySelectorAll('input[name="turmas[]"]');
    let contador = 0;
    checkboxes.forEach((checkbox) => {
        if (anos.some(ano => checkbox.value.startsWith(ano))) {
            checkbox.checked = true;
            contador++;
            const container = checkbox.closest('.turma-checkbox');
            if (container) container.classList.add('selecionada');
        }
    });
    mostrarToast(`📚 ${contador} turmas do ${ciclo}º ciclo selecionadas!`, 'success');
}
function destacarPorAno() {
    const turmas5 = document.querySelectorAll('input[value^="5"]');
    const turmas6 = document.querySelectorAll('input[value^="6"]');
    const turmas7 = document.querySelectorAll('input[value^="7"]');
    const turmas8 = document.querySelectorAll('input[value^="8"]');
    const turmas9 = document.querySelectorAll('input[value^="9"]');
    turmas5.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#28a745'; // verde
    });
    turmas6.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#ffc107'; // amarelo
    });
    turmas7.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#007bff';
    });
    turmas8.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#17a2b8';
    });
    turmas9.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#6f42c1';
    });
}
     document.addEventListener('DOMContentLoaded', () => {
    var temaSelect = document.getElementById('tema');
    const campoTurmas = document.getElementById('campoTurmas');
    const campoOutro = document.getElementById('campoOutro');
    const campoCiclos = document.getElementById('campoCiclos');
    const campoDepartamento = document.getElementById('campoDepartamento');
    const campoParticipantes = document.getElementById('campoParticipantes');

    function atualizarCamposDinamicos() {
        
        var temaSelecionado = temaSelect.value;
        campoTurmas.classList.remove('ativo');
        campoOutro.classList.remove('ativo');
        campoCiclos.classList.remove('ativo');
        campoDepartamento.classList.remove('ativo');
        campoParticipantes.classList.remove('ativo');

        if (temaSelecionado === 'equipa_educativa') {
            campoTurmas.classList.add('ativo');
        }
        if (temaSelecionado === 'outra') {
            campoOutro.classList.add('ativo'); // Só mostra para 'outra'
        }
        if (
            temaSelecionado === 'outra' ||
            temaSelecionado === 'ptd' ||
            temaSelecionado === 'led'
        ) {
            campoParticipantes.classList.add('ativo'); 
        }
        if (temaSelecionado === 'diretores_de_turma') {
            campoCiclos.classList.add('ativo');
        }
        if (temaSelecionado === 'departamento') {
            campoDepartamento.classList.add('ativo');
        }
    }

    temaSelect.addEventListener('change', atualizarCamposDinamicos);
    atualizarCamposDinamicos();


            // Event listener para mudança do tema
            temaSelect.addEventListener('change', atualizarCamposDinamicos);

            // Inicializar campos dinâmicos se já houver seleção
            atualizarCamposDinamicos();

            // Gerenciar seleção de turmas
            const turmaCheckboxes = document.querySelectorAll('.turma-checkbox');
            turmaCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('click', function(e) {
                    if (e.target.type !== 'checkbox') {
                        const input = this.querySelector('input[type="checkbox"]');
                        input.checked = !input.checked;
                    }
                    
                    const input = this.querySelector('input[type="checkbox"]');
                    if (input.checked) {
                        this.classList.add('selecionada');
                    } else {
                        this.classList.remove('selecionada');
                    }
                });
            });

            // Validação em tempo real
            function validarHorarios() {
                const inicio = inicioInput.value;
                const termino = terminoInput.value;
                
                if (inicio && termino && inicio >= termino) {
                    terminoInput.setCustomValidity('A hora de término deve ser posterior à hora de início');
                } else {
                    terminoInput.setCustomValidity('');
                }
            }

            inicioInput.addEventListener('change', validarHorarios);
            terminoInput.addEventListener('change', validarHorarios);

            // Definir data mínima como hoje
            dataInput.min = new Date().toISOString().split('T')[0];

            // Validação final do formulário
            form.addEventListener('submit', (e) => {
                const inicio = inicioInput.value;
                const termino = terminoInput.value;
                const data = dataInput.value;
                const hoje = new Date().toISOString().split('T')[0];
                const tema = temaSelect.value;
                
                if (data < hoje) {
                    e.preventDefault();
                    alert('❌ Não é possível agendar reuniões para datas passadas!');
                    return;
                }
                
                if (inicio && termino && inicio >= termino) {
                    e.preventDefault();
                    alert('❌ A hora de término deve ser posterior à hora de início!');
                    return;
                }

                if (tema === 'equipa_educativa') {
                    const turmasSelecionadas = document.querySelectorAll('input[name="turmas[]"]:checked');
                    if (turmasSelecionadas.length === 0) {
                        e.preventDefault();
                        alert('❌ Por favor, selecione pelo menos uma turma!');
                        return;
                    }
                }

                if (tema === 'outra') {
                    const temaOutro = document.getElementById('tema_outro').value.trim();
                    if (!temaOutro) {
                        e.preventDefault();
                        alert('❌ Por favor, especifique o tema personalizado!');
                        return;
                    }
                }

                // Confirmar agendamento
                if (!confirm('🤔 Tem certeza que deseja agendar esta reunião?')) {
                    e.preventDefault();
                }
            });

            // Auto-hide mensagens de sucesso após 5 segundos
            const mensagem = document.querySelector('.mensagem.sucesso');
            if (mensagem) {
                setTimeout(() => {
                    mensagem.style.opacity = '0';
                    setTimeout(() => {
                        mensagem.style.display = 'none';
                    }, 300);
                }, 5000);
            }
        });
        // Funções JavaScript para o sistema de seleção de turmas
// Adicione este código ao final do seu script existente

// Função para selecionar todas as turmas
function selecionarTodas() {
    const checkboxes = document.querySelectorAll('input[name="turmas[]"]');
    const containers = document.querySelectorAll('.turma-checkbox');
    
    checkboxes.forEach((checkbox, index) => {
        checkbox.checked = true;
        containers[index].classList.add('selecionada');
    });
    
    mostrarToast('✅ Todas as turmas foram selecionadas!', 'success');
}

// Função para desselecionar todas as turmas
function deselecionarTodas() {
    const checkboxes = document.querySelectorAll('input[name="turmas[]"]');
    const containers = document.querySelectorAll('.turma-checkbox');
    
    checkboxes.forEach((checkbox, index) => {
        checkbox.checked = false;
        containers[index].classList.remove('selecionada');
    });
    
    mostrarToast('❌ Todas as turmas foram desselecionadas!', 'warning');
}

// Função para selecionar todas as turmas de um ano específico
function selecionarAno(ano) {
    const checkboxes = document.querySelectorAll(`input[value^="${ano}"]`);
    const containers = document.querySelectorAll('.turma-checkbox');
    
    let contador = 0;
    checkboxes.forEach((checkbox) => {
        checkbox.checked = true;
        contador++;
        
        // Encontrar o container correspondente
        containers.forEach(container => {
            const input = container.querySelector('input');
            if (input && input.value === checkbox.value) {
                container.classList.add('selecionada');
            }
        });
    });
    
    mostrarToast(`📚 ${contador} turmas do ${ano}º ano selecionadas!`, 'success');
}

// Função para mostrar notificações toast
function mostrarToast(mensagem, tipo = 'success') {
    // Remover toast existente
    const toastExistente = document.querySelector('.toast');
    if (toastExistente) {
        toastExistente.remove();
    }
    
    // Criar novo toast
    const toast = document.createElement('div');
    toast.className = `toast ${tipo}`;
    toast.textContent = mensagem;
    
    document.body.appendChild(toast);
    
    // Mostrar toast
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);
    
    // Remover toast após 3 segundos
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 300);
    }, 3000);
}
const inicioInput = document.getElementById('inicio');
  const terminoInput = document.getElementById('termino');
  const dataInput = document.getElementById('data');
  const form = document.getElementById('reuniaoForm');
// Função melhorada para gerenciar os checkboxes
function configurarCheckboxes() {
    const turmaCheckboxes = document.querySelectorAll('.turma-checkbox');
    
    turmaCheckboxes.forEach(checkbox => {
        // Remover event listeners existentes para evitar duplicação
        checkbox.replaceWith(checkbox.cloneNode(true));
    });
    
    // Reobter referências após clonagem
    const novosCheckboxes = document.querySelectorAll('.turma-checkbox');
    
    novosCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('click', function(e) {
            if (e.target.type !== 'checkbox') {
                const input = this.querySelector('input[type="checkbox"]');
                input.checked = !input.checked;
            }
            
            const input = this.querySelector('input[type="checkbox"]');
            if (input.checked) {
                this.classList.add('selecionada');
            } else {
                this.classList.remove('selecionada');
            }
            
        });
        
        // Configurar estado inicial
        const input = checkbox.querySelector('input[type="checkbox"]');
        if (input && input.checked) {
            checkbox.classList.add('selecionada');
        }
    });
    
    
}

// Função para validar seleção de turmas
function validarSelecaoTurmas() {
    const tema = document.getElementById('tema').value;
    
    if (tema === 'equipa_educativa') {
        const turmasSelecionadas = document.querySelectorAll('input[name="turmas[]"]:checked');
        
        if (turmasSelecionadas.length === 0) {
            mostrarToast('❌ Por favor, selecione pelo menos uma turma!', 'error');
            return false;
        }
        
        if (turmasSelecionadas.length > 8) {
            if (!confirm(`⚠️ Você selecionou ${turmasSelecionadas.length} turmas. Isso pode tornar a reunião muito longa. Deseja continuar?`)) {
                return false;
            }
        }
    }
    
    return true;
}

// Função para salvar seleção no localStorage (para restaurar em caso de erro)
function salvarSelecaoTemporaria() {
    const turmasSelecionadas = Array.from(document.querySelectorAll('input[name="turmas[]"]:checked'))
        .map(input => input.value);
    
    const dadosFormulario = {
        tema: document.getElementById('tema').value,
        turmas: turmasSelecionadas,
        tema_outro: document.getElementById('tema_outro').value,
        descricao: document.getElementById('descricao').value,
        data: document.getElementById('data').value,
        inicio: document.getElementById('inicio').value,
        termino: document.getElementById('termino').value,
        local: document.getElementById('local').value
    };
    
    // Como não podemos usar localStorage no Claude.ai, armazenamos temporariamente
    window.tempFormData = dadosFormulario;
}

// Função para restaurar seleção salva
function restaurarSelecaoTemporaria() {
    if (window.tempFormData) {
        const dados = window.tempFormData;
        
        // Restaurar campos básicos
        document.getElementById('tema').value = dados.tema || '';
        document.getElementById('tema_outro').value = dados.tema_outro || '';
        document.getElementById('descricao').value = dados.descricao || '';
        document.getElementById('data').value = dados.data || '';
        document.getElementById('inicio').value = dados.inicio || '';
        document.getElementById('termino').value = dados.termino || '';
        document.getElementById('local').value = dados.local || '';
        
        // Restaurar turmas selecionadas
        if (dados.turmas && dados.turmas.length > 0) {
            dados.turmas.forEach(turma => {
                const checkbox = document.querySelector(`input[value="${turma}"]`);
                if (checkbox) {
                    checkbox.checked = true;
                    const container = checkbox.closest('.turma-checkbox');
                    if (container) {
                        container.classList.add('selecionada');
                    }
                }
            });
        }
        
    }
}

// Inicialização melhorada
document.addEventListener('DOMContentLoaded', () => {
  const campoCiclos = document.getElementById('campoCiclos');
    // Adicionar as novas funcionalidades
    configurarCheckboxes();
    
    // Salvar dados periodicamente
    setInterval(salvarSelecaoTemporaria, 30000); // A cada 30 segundos
    
    // Adicionar validação ao formulário
    const form = document.getElementById('reuniaoForm');
    form.addEventListener('submit', (e) => {
        if (!validarSelecaoTurmas()) {
            e.preventDefault();
            return false;
        }
        
        // Suas validações existentes...
    });
    
    // Configurar mudanças no tema
    const temaSelect = document.getElementById('tema');
    temaSelect.addEventListener('change', () => {
        
        // Reconfigurar checkboxes quando o campo de turmas aparecer
        setTimeout(() => {
            if (document.getElementById('campoTurmas').classList.contains('ativo')) {
                configurarCheckboxes();
            }
        }, 100);
    });
});

// Função adicional para destacar turmas por ano com cores diferentes
function destacarPorAno() {
    const turmas7 = document.querySelectorAll('input[value^="7"]');
    const turmas8 = document.querySelectorAll('input[value^="8"]');
    const turmas9 = document.querySelectorAll('input[value^="9"]');
    
    turmas7.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#007bff';
    });
    
    turmas8.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#17a2b8';
    });
    
    turmas9.forEach(input => {
        const container = input.closest('.turma-checkbox');
        if (container) container.style.borderLeftColor = '#6f42c1';
    });
}

// Executar destaque após carregamento
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(destacarPorAno, 500);
});
    </script>
</body>
</html>