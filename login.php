<?php
require 'conexao.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['emailUsuario'];
    $senha = $_POST['senhaUsuario'];

    $sql = "SELECT * FROM tbUsuario WHERE emailUsuario = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($senha, $usuario['senhaUsuario'])) {
        $_SESSION['idtbUsuario'] = $usuario['idtbUsuario'];
        $_SESSION['nomeUsuario'] = $usuario['nomeUsuario'];

        header("Location: contas.php");
        exit;
    } else {
        $erro = "Email ou senha inválidos!";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - PouPix</title>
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

        .navbar {
            display: flex;
            justify-content: center;
            margin-top: 50px;
            margin-bottom: -100px;
        }

        .logo {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            
            color: #00DF81;
        }

        .container-login {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 70px);
        }

        .card-login {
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
    <nav class="navbar px-4 py-3">
        <h1 class="logo m-0">PouPix</h1>
    </nav>

    <div class="container-login">
        <div class="card-login">
            <h2>Login</h2>

            <?php if (isset($erro)) { ?>
                <div class="alert alert-danger"><?php echo $erro; ?></div>
            <?php } ?>

            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="emailUsuario" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Senha</label>
                    <input type="password" class="form-control" name="senhaUsuario" required>
                </div>

                <button type="submit" class="btn btn-primary">Entrar</button>
            </form>

            <p class="mt-3 text-center">
                Não tem conta? <a href="cadastro.php">Cadastre-se</a>
            </p>
        </div>
    </div>
</body>
</html>