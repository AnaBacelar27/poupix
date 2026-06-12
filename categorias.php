<?php
require 'session.php';
require 'conexao.php';

$idUsuario = $_SESSION['idtbUsuario'];
$idConta = $_GET['conta'] ?? null;

// segurança: confirma que a conta pertence ao usuário
$sql = "SELECT * FROM tbContas WHERE idtbContas = ? AND tbUsuario_idtbUsuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idConta, $idUsuario]);
$conta = $stmt->fetch();

if (!$conta) {
    header("Location: contas.php");
    exit;
}

// EXCLUIR categoria (RF16)
if (isset($_GET['excluir'])) {
    $idExcluir = $_GET['excluir'];
    $sql = "DELETE FROM tbCategorias WHERE idtbCategorias = ? AND tbContas_idtbContas = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idExcluir, $idConta]);

    header("Location: categorias.php?conta=$idConta");
    exit;
}

// CRIAR ou EDITAR categoria (RF9, RF15)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nomeCategoria'];
    $tipo = $_POST['tipoCategoria']; // 'Receita' ou 'Despesa'
    $idEditar = $_POST['idtbCategorias'] ?? null;

    if ($idEditar) {
        // EDITAR
        $sql = "UPDATE tbCategorias SET nomeCategoria = ?, tipoCategoria = ? WHERE idtbCategorias = ? AND tbContas_idtbContas = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nome, $tipo, $idEditar, $idConta]);
    } else {
        // CRIAR - verifica limite (RF10, RF11)
        $sql = "SELECT COUNT(*) FROM tbCategorias WHERE tbContas_idtbContas = ? AND tipoCategoria = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$idConta, $tipo]);
        $quantidade = $stmt->fetchColumn();

        $limite = ($tipo === 'Receita') ? 10 : 15;

        if ($quantidade >= $limite) {
            $erro = "Limite de categorias de $tipo atingido ($limite)!";
        } else {
            $sql = "INSERT INTO tbCategorias (nomeCategoria, tipoCategoria, tbContas_idtbContas) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nome, $tipo, $idConta]);
        }
    }

    if (!isset($erro)) {
        header("Location: categorias.php?conta=$idConta");
        exit;
    }
}

// LISTAR categorias
$sql = "SELECT * FROM tbCategorias WHERE tbContas_idtbContas = ? ORDER BY tipoCategoria, nomeCategoria";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idConta]);
$categorias = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Categorias - PouPix</title>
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
            background-color: #032221;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
        }

        .logo {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 1.5rem;
            color: #00DF81;
            margin: 0;
        }

        .navbar a {
            color: #707D7D;
            text-decoration: none;
        }

        .navbar a:hover {
            color: #00DF81;
        }

        .container-categorias {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
        }

        .conta-nome {
            color: #2CC295;
            font-weight: 600;
        }

        /* FORMULÁRIO */
        .form-card {
            background-color: #032221;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        label {
            color: #707D7D;
            font-size: 0.875rem;
        }

        .form-control, .form-select {
            background-color: #00100E;
            border: 1px solid #2CC295;
            color: #F1F7F6;
        }

        .form-control:focus, .form-select:focus {
            background-color: #00100E;
            border-color: #00DF81;
            box-shadow: 0 0 0 0.25rem rgba(0, 223, 129, 0.15);
            color: #F1F7F6;
        }

        .form-select option {
            background-color: #032221;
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

        /* LISTAS */
        .lista-titulo {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            margin: 1.5rem 0 0.75rem;
            color: #00DF81;
        }

        .categoria-item {
            background-color: #032221;
            border-radius: 8px;
            padding: 0.75rem 1.25rem;
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .categoria-item .acoes a {
            color: #707D7D;
            text-decoration: none;
            margin-left: 0.75rem;
            font-size: 0.875rem;
        }

        .categoria-item .acoes a:hover {
            color: #00DF81;
        }

        .categoria-item .acoes a.excluir:hover {
            color: #dc3545;
        }

        .badge-tipo {
            font-size: 0.7rem;
            padding: 0.25rem 0.6rem;
            border-radius: 12px;
            margin-left: 0.75rem;
        }

        .badge-receita {
            background-color: #00DF81;
            color: #00100E;
        }

        .badge-despesa {
            background-color: #707D7D;
            color: #F1F7F6;
        }

        .vazio {
            color: #707D7D;
            font-size: 0.875rem;
            padding: 0.5rem 0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1 class="logo">PouPix</h1>
        <a href="index.php?conta=<?php echo $idConta; ?>">← Voltar</a>
    </nav>

    <div class="container-categorias">
        <h2>Categorias</h2>
        <p>Perfil: <span class="conta-nome"><?php echo $conta['nomeConta']; ?></span></p>

        <?php if (isset($erro)) { ?>
            <div class="alert alert-danger"><?php echo $erro; ?></div>
        <?php } ?>

        <!-- FORMULÁRIO -->
        <div class="form-card">
            <h5 style="font-family: 'Space Grotesk', sans-serif; margin-bottom: 1rem;">Nova Categoria</h5>
            <form method="POST" action="categorias.php?conta=<?php echo $idConta; ?>" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nome</label>
                    <input type="text" class="form-control" name="nomeCategoria" placeholder="Ex: Mercado, Mesada" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo</label>
                    <select class="form-select" name="tipoCategoria" required>
                        <option value="Receita">Receita</option>
                        <option value="Despesa">Despesa</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Adicionar</button>
                </div>
            </form>
        </div>

        <!-- LISTA RECEITAS -->
        <div class="lista-titulo">Receitas</div>
        <?php
        $temReceita = false;
        foreach ($categorias as $cat) {
            if ($cat['tipoCategoria'] === 'Receita') {
                $temReceita = true;
        ?>
            <div class="categoria-item">
                <div>
                    <?php echo $cat['nomeCategoria']; ?>
                    <span class="badge-tipo badge-receita">Receita</span>
                </div>
                <div class="acoes">
                    <a href="categorias.php?conta=<?php echo $idConta; ?>&excluir=<?php echo $cat['idtbCategorias']; ?>" 
                       class="excluir" onclick="return confirm('Excluir esta categoria?')">Excluir</a>
                </div>
            </div>
        <?php } } ?>
        <?php if (!$temReceita) { ?>
            <p class="vazio">Nenhuma categoria de receita ainda.</p>
        <?php } ?>

        <!-- LISTA DESPESAS -->
        <div class="lista-titulo">Despesas</div>
        <?php
        $temDespesa = false;
        foreach ($categorias as $cat) {
            if ($cat['tipoCategoria'] === 'Despesa') {
                $temDespesa = true;
        ?>
            <div class="categoria-item">
                <div>
                    <?php echo $cat['nomeCategoria']; ?>
                    <span class="badge-tipo badge-despesa">Despesa</span>
                </div>
                <div class="acoes">
                    <a href="categorias.php?conta=<?php echo $idConta; ?>&excluir=<?php echo $cat['idtbCategorias']; ?>" 
                       class="excluir" onclick="return confirm('Excluir esta categoria?')">Excluir</a>
                </div>
            </div>
        <?php } } ?>
        <?php if (!$temDespesa) { ?>
            <p class="vazio">Nenhuma categoria de despesa ainda.</p>
        <?php } ?>

    </div>
</body>
</html>