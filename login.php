<?php
session_start();
// Conexão com o banco de dados Railway
$host = "localhost";
$porta = 3306;
$utilizador = "root";
$senha_db = "";
$base_dados = "reunioes_al";
$conexao = mysqli_connect($host, $utilizador, $senha_db, $base_dados, $porta);

if (!$conexao) {
    die("Erro na conexão: " . mysqli_connect_error());
}
$erro = "";  
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conexao, $_POST['email']);
    $senha = mysqli_real_escape_string($conexao, $_POST['senha']);
    $query = "SELECT * FROM utilizadores WHERE email = '$email'";
    $resultado = mysqli_query($conexao, $query);
    if ($resultado && mysqli_num_rows($resultado) > 0) {
        $dados = mysqli_fetch_assoc($resultado);
        $id_bd = $dados['id_utilizador'];
        $senha_bd = $dados['senha'];  
        $email_bd = $dados['email']; 
        $nome_bd = $dados['nome'];
        $cargo_bd = $dados['cargo'];
        if (password_verify($senha, $senha_bd)) {
            $_SESSION['user'] = $nome_bd;
            $_SESSION['email'] = $email_bd; 
            $_SESSION['id'] = $id_bd; 
            $_SESSION['cargo'] = $cargo_bd; 
            $_SESSION['senha'] = $senha_bd; 
            header("Location: calendario.php");  
            exit();
        } else {
            $erro = "<p style='color: red; font-weight: bold;'>E-mail ou palavra-passe incorretos!</p>";
        }
    } else {
        $erro = "<p style='color: red; font-weight: bold;'>E-mail ou palavra-passe incorretos!</p>";
    }
}
mysqli_close($conexao);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Iniciar Sessão</title>
  <style>
    /* Reset e configurações base */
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
    main {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 10px;
      max-height: 100vh;
      overflow: auto;
      margin-left: 10px;
    }
    form {
      width: 100%;
      max-width: 460px;
      padding: 20px 25px;
      background: rgba(255, 255, 255, 0.95);
      border-radius: 8px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
      overflow-y: auto;
      font-weight: 600;
      text-align: center;
    }
    form h1 {
      margin-bottom: 20px;
      font-size: 2rem;
      color: #2c3e50;
    }
    .form-group {
      margin-bottom: 12px;
      text-align: left;
    }
    form label {
      display: block;
      margin-bottom: 6px;
      font-size: 14px;
      color: #2c3e50;
    }
    form input {
      width: 100%;
      padding: 8px 10px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 5px;
      font-weight: 400;
    }
    form button {
      margin-top: 10px;
      width: 100%;
      padding: 10px;
      background: #2ecc71;
      border: none;
      border-radius: 5px;
      color: white;
      font-weight: 700;
      font-size: 16px;
      cursor: pointer;
      transition: background 0.3s ease;
    }
    form button:hover {
      background: #27ae60;
    }
    p.message {
      margin-top: 12px;
      font-weight: 700;
      color: #2c3e50;
    }
    p.message a {
      font-weight: 700;
      color: #3498db;
      text-decoration: none;
      transition: color 0.3s ease;
    }
    p.message a:hover {
      color: #2980b9;
      text-decoration: underline;
    }
    /* Responsividade */
    @media (max-width: 768px) {
      body {
        flex-direction: column;
        height: auto;
        overflow: auto;
      }
      main {
        margin-left: 0;
        padding: 10px;
      }
      form {
        max-width: 100%;
        padding: 15px;
      }
    }
  </style>
</head>
<body>
  <main>
    <form method="POST">
      <h1>Iniciar Sessão</h1>

      <?php echo $erro ? '<p class="message">'.$erro.'</p>' : ''; ?>

      <div class="form-group">
        <label for="email">E-Mail</label>
        <input type="email" id="email" name="email" placeholder="E-Mail" required />
      </div>

      <div class="form-group">
        <label for="senha">Palavra-Passe</label>
        <input type="password" id="senha" name="senha" placeholder="Palavra-Passe" required />
      </div>

      <button type="submit">Entrar</button>
      <a color="red" href="calendario.php" >Entrar como Convidado</a>
    </form>
  </main>
</body>
</html>
