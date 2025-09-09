<?php
session_start();

// Verifica se o usuário está autenticado
if (!isset($_SESSION['email']) || !isset($_SESSION['user'])) {
    $_SESSION['email']="Convidado";
    $_SESSION['user']="Convidado";

    
}

$user = $_SESSION['user'];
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

// Parâmetros do calendário
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');
$ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');
$hoje = date('Y-m-d');

$primeiroDiaMes = date('Y-m-01', strtotime("$ano-$mes-01"));
$ultimoDiaMes = date('Y-m-t', strtotime($primeiroDiaMes));
$diaSemana = date('N', strtotime($primeiroDiaMes));
$diasMes = date('t', strtotime($primeiroDiaMes));

// Consulta para buscar reuniões do usuário no período
$sql = "SELECT * 
        FROM reunioes inner join utilizadores on reunioes.id_resp=utilizadores.id_utilizador
        where reunioes.data_reuniao BETWEEN ? AND ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $primeiroDiaMes, $ultimoDiaMes);
$stmt->execute();
$resultado = $stmt->get_result();

$reunioes = [];
while ($row = $resultado->fetch_assoc()) {
    $reunioes[] = $row;
}

function formatarData($data) {
    return date('d/m/Y', strtotime($data));
}

function formatarDataHora($dataHora) {
    return date('d/m/Y H:i', strtotime($dataHora));
}

function formatarHora($hora) {
    return date('H:i', strtotime($hora));
}

$nomesMeses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

function isConvidado() {
    return (isset($_SESSION['email']) && isset($_SESSION['user']) && 
            $_SESSION['email'] === "Convidado" && $_SESSION['user'] === "Convidado");
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendário de Reuniões</title>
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
        nav ul li a:hover {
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

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 30px;
            border-bottom: 2px solid #3498db;
            flex-shrink: 0;
        }

        .calendar-header h1 {
            color: #2c3e50;
            font-size: 2rem;
        }

        .debug-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 10px;
            margin: 10px 30px;
            border-radius: 5px;
            font-size: 0.9rem;
        }

        .calendar-container {
            flex: 1;
            overflow-y: auto;
            padding: 0 30px;
        }

        .calendar-table {
            width: 100%;
            border-collapse: collapse;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .calendar-table th,
        .calendar-table td {
            border: 1px solid #ddd;
            padding: 8px;
            vertical-align: top;
            height: 100px;
            width: 14.28%;
        }

        .calendar-table th {
            background: #3498db;
            color: white;
            font-weight: bold;
            text-align: center;
            height: 35px;
        }

        .calendar-table td {
            position: relative;
        }

        .day-number {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .hoje {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
        }

        .eventos-container {
            display: flex;
            flex-direction: column;
            gap: 2px;
            height: calc(100% - 25px);
            overflow-y: auto;
        }

        .evento {
            background-color: #d4edda;
            border: 1px solid #28a745;
            border-radius: 3px;
            padding: 2px 4px;
            cursor: pointer;
            font-size: 0.75rem;
            line-height: 1.2;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .evento:hover {
            background-color: #c3e6cb;
            transform: scale(1.02);
        }

        .calendar-nav {
            padding: 20px 30px;
            display: flex;
            gap: 10px;
            justify-content: center;
            align-items: center;
            border-top: 1px solid #ddd;
            flex-shrink: 0;
        }

        .calendar-nav a {
            padding: 10px 15px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .calendar-nav a:hover {
            background: #2980b9;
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

        .modal p {
            margin-bottom: 12px;
            line-height: 1.6;
            display: flex;
            align-items: flex-start;
        }

        .modal strong {
            color: #3498db;
            min-width: 140px;
            flex-shrink: 0;
        }

        .modal .info-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #3498db;
        }

        .modal .info-section h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .modal button {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 20px;
            transition: background 0.3s;
            font-size: 1rem;
            width: 100%;
        }

        .modal button:hover {
            background: #c0392b;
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
            .calendar-header {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }
            .calendar-container {
                padding: 0 15px;
            }
            .calendar-nav {
                padding: 15px;
            }
            .calendar-table th,
            .calendar-table td {
                height: 80px;
                padding: 5px;
            }
            .modal {
                width: 95%;
                max-width: none;
                margin: 10px;
            }
            .modal p {
                flex-direction: column;
                align-items: flex-start;
            }
            .modal strong {
                min-width: auto;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <nav>
        <h1>MENU</h1>
        <ul>
            <li><a href="calendario.php" >Calendário</a></li>
            <li><a href="marcar.php" <?php if (isConvidado()): ?> onclick="alertarSemSessao('marcar.php'); return false;" <?php endif; ?>>Agendar</a></li>
            <li><a href="gerir.php"  <?php if (isConvidado()): ?> onclick="alertarSemSessao('gerir.php'); return false;" <?php endif; ?>>Gerir Reuniões</a></li>
    <?php if (isConvidado()): ?>
        <li><a href='gerir.php'>Iniciar Sessão</a></li>
    <?php endif; ?>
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
        <div class="calendar-header">
            <h1><?= $nomesMeses[$mes] . ' ' . $ano ?></h1>
        </div>

        <div class="calendar-container">
            <?php if (empty($reunioes)): ?>
                <div class="empty-state">
                    <h3>Nenhuma reunião agendada para este mês</h3>
                    <p>Não há reuniões marcadas para <?= $nomesMeses[$mes] . ' ' . $ano ?>.</p>
                    <p><a href="marcar.php">Clique aqui para agendar uma nova reunião</a></p>
                </div>
            <?php else: ?>
                <table class="calendar-table">
                    <tr>
                        <th>Segunda</th>
                        <th>Terça</th>
                        <th>Quarta</th>
                        <th>Quinta</th>
                        <th>Sexta</th>
                        <th>Sábado</th>
                        <th>Domingo</th>
                    </tr>
                    <tr>
                    <?php
                    $dia = 1;
                    
                    // Preenche células vazias no início
                    for ($i = 1; $i < $diaSemana; $i++) {
                        echo "<td></td>";
                    }

                    while ($dia <= $diasMes) {
                        $dataAtual = date('Y-m-d', strtotime("$ano-$mes-$dia"));
                        $diaFormatado = str_pad($dia, 2, '0', STR_PAD_LEFT);
                        $classe = ($dataAtual == $hoje) ? 'hoje' : '';

                        echo "<td class='$classe'>";
                        echo "<div class='day-number'>$diaFormatado</div>";
                        echo "<div class='eventos-container'>";

                        // Mostra eventos do dia
                        foreach ($reunioes as $indice => $reuniao) {
                            if ($reuniao['data_reuniao'] == $dataAtual) {
                                echo "<div class='evento' onclick='mostrarDetalhes($indice)'>";
                                echo htmlspecialchars($reuniao['tema'] ?? $reuniao['ot'] ?? 'Reunião');
                                echo "</div>";
                            }
                        }

                        echo "</div>";
                        echo "</td>";

                        // Nova linha a cada 7 dias
                        if (($dia + $diaSemana - 1) % 7 == 0 && $dia != $diasMes) {
                            echo "</tr><tr>";
                        }
                        $dia++;
                    }

                    // Preenche células vazias no final
                    while (($dia + $diaSemana - 1) % 7 != 1) {
                        echo "<td></td>";
                        $dia++;
                    }
                    ?>
                    </tr>
                </table>
            <?php endif; ?>
        </div>

        <div class="calendar-nav">
            <a href="?mes=<?= $mes == 1 ? 12 : $mes - 1 ?>&ano=<?= $mes == 1 ? $ano - 1 : $ano ?>">← Anterior</a>
            <a href="?mes=<?= date('m') ?>&ano=<?= date('Y') ?>">Hoje</a>
            <a href="?mes=<?= $mes == 12 ? 1 : $mes + 1 ?>&ano=<?= $mes == 12 ? $ano + 1 : $ano ?>">Próximo →</a>
        </div>
    </main>

    <div class="overlay" id="overlay" onclick="fecharModal()"></div>
    <div class="modal" id="modal">
        <h3>Detalhes da Reunião</h3>
        
        <div class="info-section">
            <h4>📅 Informações da Reunião</h4>
            <p><strong>Data:</strong> <span id="modal-data"></span></p>
            <p><strong>Início:</strong> <span id="modal-inicio"></span></p>
            <p><strong>Término:</strong> <span id="modal-termino"></span></p>
            <p><strong>Local:</strong> <span id="modal-local"></span></p>
        </div>

        <div class="info-section">
            <h4>📋 Conteúdo</h4>
            <p><strong>Reunião de:</strong> <span id="modal-tema"></span></p>
            <p><strong>Descrição:</strong> <span id="modal-ot"></span></p>
        </div>

        <div class="info-section">
            <h4>👤 Responsável</h4>
            <p><strong>Nome:</strong> <span id="modal-responsavel"></span></p>
            <p><strong>Cargo:</strong> <span id="modal-cargo"></span></p>
            <p><strong>Agendado em:</strong> <span id="modal-agendamento"></span></p>
        </div>

        <button onclick="fecharModal()">Fechar</button>
    </div>

    <script>
        function alertarSemSessao(destino) {
    alert("⚠️ Precisa de iniciar sessão para aceder a esta página (Modo convidado)!");
    if (confirm("🔐 Deseja ir para a página de login agora?")) {
        window.location.href = "login.php";
    }
}
        const reunioes = <?= json_encode(array_values($reunioes)) ?>;
        
        console.log('Total de reuniões carregadas:', reunioes.length);
        console.log('Reuniões:', reunioes);

        function mostrarDetalhes(indice) {
            const reuniao = reunioes[indice];
            console.log('Mostrando detalhes da reunião:', reuniao);
            
            if (reuniao) {
                // Informações da reunião
                document.getElementById('modal-data').textContent = formatarData(reuniao.data_reuniao);
                document.getElementById('modal-inicio').textContent = reuniao.inicio || 'Não informado';
                document.getElementById('modal-termino').textContent = reuniao.termino || 'Não informado';
                document.getElementById('modal-local').textContent = reuniao.local || 'Não informado';
                
                // Conteúdo
                document.getElementById('modal-tema').textContent = reuniao.tema || 'Não informado';
                document.getElementById('modal-ot').textContent = getTemaTexto(reuniao.ot) || 'Não informado';
                
                // Informações do responsável
                document.getElementById('modal-responsavel').textContent = reuniao.nome || reuniao.user || 'Não informado';
                document.getElementById('modal-cargo').textContent = reuniao.cargo || 'Não informado';
                document.getElementById('modal-agendamento').textContent = formatarDataHora(reuniao.data_agendamento) || 'Não informado';
                
                document.getElementById('overlay').style.display = 'block';
                document.getElementById('modal').style.display = 'block';
            } else {
                console.error('Reunião não encontrada no índice:', indice);
                alert('Erro ao carregar detalhes da reunião.');
            }
        }

        function fecharModal() {
            document.getElementById('overlay').style.display = 'none';
            document.getElementById('modal').style.display = 'none';
        }

        function formatarData(data) {
            if (!data) return 'Data não informada';
            const partes = data.split('-');
            return partes[2] + '/' + partes[1] + '/' + partes[0];
        }

        function formatarDataHora(dataHora) {
            if (!dataHora) return 'Não informado';
            const data = new Date(dataHora);
            return data.toLocaleDateString('pt-BR') + ' às ' + data.toLocaleTimeString('pt-BR', {hour: '2-digit', minute: '2-digit'});
        }

        function getTemaTexto(tema) {
            if (!tema) return 'Não informado';
            switch(tema) {
                case 'conselho_pedagogico': return 'Conselho Pedagógico';
                case 'departamento_linguas': return 'Departamento de Línguas';
                case 'equipa_educativa': return 'Equipa Educativa';
                default: return tema;
            }
        }

        // Fechar modal com ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                fecharModal();
            }
        });
    </script>
</body>
</html>