<?php
require 'session.php';
require 'conexao.php';

$idUsuario = $_SESSION['idtbUsuario'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomeConta = $_POST['nomeConta'];

    $sql = "INSERT INTO tbContas (nomeConta, saldoConta, tbUsuario_idtbUsuario) VALUES (?, 0, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nomeConta, $idUsuario]);

    header("Location: contas.php");
    exit;
}

$sql = "SELECT * FROM tbContas WHERE tbUsuario_idtbUsuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idUsuario]);
$contas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Contas - PouPix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link href="css/estilo.css" rel="stylesheet">
    <style>
    body {
        background-color: #00100E;
        color: #F1F7F6;
        font-family: 'Inter', sans-serif;
        min-height: 100vh;
        margin: 0;
    }

    .navbar {
        background-color: #032221;
        display: flex;
        justify-content: center;
    }

    .logo {
        font-family: 'Space Grotesk', sans-serif;
        font-weight: 700;
        font-size: 1.5rem;
        color: #00DF81;
    }

    h2, h4 {
        font-family: 'Space Grotesk', sans-serif;
        font-weight: 700;
    }

    .perfil-card {
        background-color: #032221;
        border-radius: 12px;
        padding: 1.5rem;
        transition: 0.2s;
    }

    .perfil-card:hover {
        background-color: #03624C;
    }

    .perfil-card h5 {
        font-family: 'Space Grotesk', sans-serif;
        margin-bottom: 0.5rem;
    }

    .perfil-card p {
        color: #00DF81;
        font-weight: 600;
        margin-bottom: 1rem;
    }

    .form-control {
        background-color: #032221;
        border: 1px solid #2CC295;
        color: #F1F7F6;
    }

    .form-control:focus {
        background-color: #032221;
        border-color: #00DF81;
        box-shadow: 0 0 0 0.25rem rgba(0, 223, 129, 0.15);
        color: #F1F7F6;
    }

    .form-control::placeholder {
        color: #707D7D;
    }

    .btn-primary {
        background-color: #00DF81;
        border: none;
        color: #00100E;
        font-weight: 500;
    }

    .btn-primary:hover {
        background-color: #2CC295;
        color: #00100E;
    }
</style>
</head>
<body>
    <nav class="navbar px-4 py-3">
        <h1 class="logo m-0">PouPix</h1>
    </nav>

    <div class="container mt-5">
        <h2>Meus Perfis</h2>

        <div class="row mb-4">
            <?php foreach ($contas as $conta) { ?>
                <div class="col-md-3 mb-3">
                    <div class="perfil-card text-center">
                        <h5><?php echo $conta['nomeConta']; ?></h5>
                        <p>R$ <?php echo number_format($conta['saldoConta'], 2, ',', '.'); ?></p>
                        <a href="index.php?conta=<?php echo $conta['idtbContas']; ?>" class="btn btn-sm btn-primary">Acessar</a>
                    </div>
                </div>
            <?php } ?>
        </div>

        <h4>Criar novo perfil</h4>
        <form method="POST" action="contas.php" class="row g-2">
            <div class="col-auto">
                <input type="text" class="form-control" name="nomeConta" placeholder="Nome (ex: Pai, Mãe, Filho)" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Criar Perfil</button>
            </div>
        </form>
    </div>
</body>
</html>