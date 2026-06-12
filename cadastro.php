<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') { //post pra nao vazar os dados de ngm
    $nome  = $_POST['nomeUsuario'];
    $cpf   = $_POST['cpfUsuario'];
    $nasc  = $_POST['dataNascUsuario'];
    $email = $_POST['emailUsuario'];
    $senha = $_POST['senhaUsuario'];

    // cada usuario tem que ter um email so
    $sql = "SELECT idtbUsuario FROM tbUsuario WHERE emailUsuario = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);

    // verifica email OU cpf duplicado
$sql = "SELECT idtbUsuario FROM tbUsuario WHERE emailUsuario = ? OR cpfUsuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email, $cpf]);

if ($stmt->fetch()) {
    $erro = "Email ou CPF já cadastrado!";
} else {
        // criptografa a senha
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT); //Password_default eh o algoritmo recomendado

        // insere no banco
        $sql = "INSERT INTO tbUsuario (nomeUsuario, cpfUsuario, dataNascUsuario, emailUsuario, senhaUsuario) 
                VALUES (?, ?, ?, ?, ?)"; //vai inserir nas tabelas os valores digitados
        $stmt = $pdo->prepare($sql); //prepara a variavel para mandar via pdo
        $stmt->execute([$nome, $cpf, $nasc, $email, $senhaHash]); //substitui pelos campos

        header("Location: login.php"); //redireciona para login
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro - PouPix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <style>
        
        body {
    background-color: #00100E;
    color: #F1F7F6;
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    margin: 0;
}

        nav {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            color: #F1F7F6;
            display: flex;
            justify-content: center;
            margin-top: 30px;
            margin-bottom: -20px;
        
        }
        h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            color: #00DF81;
        }

        .container-cadastro {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: calc(100vh - 70px);
}

        .card-cadastro {
            background-color: #032221;
            border: none;
            border-radius: 12px;
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
        }

        h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            margin-bottom: 1.5rem;
            align-self: center;
        }

        label {
            color: #707D7D;
            font-size: 0.875rem;
        }

        .form-control {
            background-color: #00100E;
            border: 1px solid #2CC295;
            color: #F1F7F6;
        }

        .form-control:focus {
            background-color: #00100E;
            border-color: #00DF81;
            box-shadow: 0 0 0 0.25rem rgba(0, 223, 129, 0.15);
            color: #F1F7F6;
        }

        .btn-primary {
            background-color: #00DF81;
            border: none;
            color: #00100E;
            font-weight: 500;
            width: 100%;
            margin-top: 0.5rem;
        }

        .btn-primary:hover {
            background-color: #2CC295;
            color: #00100E;
        }

        a {
            color: #2CC295;
        }
    </style>
</head>
<body>
    <nav>
        <h1>PouPix</h1>
    </nav>
    <div class="container-cadastro">
    <div class="card-cadastro">

        <h2>Cadastro</h2>

        <?php if (isset($erro)) { ?>
            <div class="alert alert-danger"><?php echo $erro; ?></div>
        <?php } ?>

        <form method="POST" action="cadastro.php">
            <div class="mb-3">
                <label class="form-label">Nome</label>
                <input type="text" class="form-control" name="nomeUsuario" required>
            </div>

            <div class="mb-3">
                <label class="form-label">CPF</label>
                <input type="text" class="form-control" name="cpfUsuario" maxlength="11" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Data de Nascimento</label>
                <input type="date" class="form-control" name="dataNascUsuario" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="emailUsuario" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Senha</label>
                <input type="password" class="form-control" name="senhaUsuario" required>
            </div>

            <button type="submit" class="btn btn-primary">Cadastrar</button>
        </form>
    </div>
    </div>
</body>
</html>