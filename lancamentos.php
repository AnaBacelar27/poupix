<?php
require 'session.php';
require 'conexao.php';

$idUsuario = $_SESSION['idtbUsuario'];
$idCategoria = $_GET['categoria'] ?? null;

// segurança: confirma que a categoria pertence a uma conta do usuário
$sql = "SELECT c.*, ct.idtbContas, ct.nomeConta, ct.tbUsuario_idtbUsuario 
        FROM tbCategorias c
        JOIN tbContas ct ON c.tbContas_idtbContas = ct.idtbContas
        WHERE c.idtbCategorias = ? AND ct.tbUsuario_idtbUsuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idCategoria, $idUsuario]);
$categoria = $stmt->fetch();

if (!$categoria) {
    header("Location: contas.php");
    exit;
}

$idConta = $categoria['idtbContas'];

// EXCLUIR lançamento (RF18)
if (isset($_GET['excluir'])) {
    $idExcluir = $_GET['excluir'];
    $sql = "DELETE FROM tbTransacao WHERE idtbMovimento = ? AND tbCategorias_idtbCategorias = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idExcluir, $idCategoria]);

    header("Location: lancamentos.php?categoria=$idCategoria");
    exit;
}

// CRIAR ou EDITAR lançamento (RF12, RF17)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nomeMovimento'];
    $data = $_POST['dataMovimento'];
    $hora = $_POST['horaMovimento'];
    $descricao = $_POST['descricaoMovimento'];
    $valor = $_POST['valorTransacao'];
    $idEditar = $_POST['idtbMovimento'] ?? null;

    $dataHora = $data . ' ' . $hora . ':00';

    if ($idEditar) {
        // EDITAR
        $sql = "UPDATE tbTransacao 
                SET nomeMovimento = ?, dataMovimento = ?, descricaoMovimento = ?, valorTransacao = ? 
                WHERE idtbMovimento = ? AND tbCategorias_idtbCategorias = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nome, $dataHora, $descricao, $valor, $idEditar, $idCategoria]);
    } else {
        // CRIAR
        $sql = "INSERT INTO tbTransacao (nomeMovimento, dataMovimento, descricaoMovimento, valorTransacao, tbContas_idtbContas, tbCategorias_idtbCategorias) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nome, $dataHora, $descricao, $valor, $idConta, $idCategoria]);
    }

    header("Location: lancamentos.php?categoria=$idCategoria");
    exit;
}

$idEditando = $_GET['editar'] ?? null;
$lancamentoEditando = null;

if ($idEditando) {
    $sql = "SELECT * FROM tbTransacao WHERE idtbMovimento = ? AND tbCategorias_idtbCategorias = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idEditando, $idCategoria]);
    $lancamentoEditando = $stmt->fetch();
}

// LISTAR lançamentos dessa categoria
$sql = "SELECT * FROM tbTransacao WHERE tbCategorias_idtbCategorias = ? ORDER BY dataMovimento DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idCategoria]);
$lancamentos = $stmt->fetchAll();
?>


<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Lançamentos - PouPix</title>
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

        .container-lancamentos {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
        }

        .categoria-nome {
            color: #2CC295;
            font-weight: 600;
        }

        .badge-tipo {
            font-size: 0.7rem;
            padding: 0.25rem 0.6rem;
            border-radius: 12px;
            margin-left: 0.5rem;
        }

        .badge-receita {
            background-color: #00DF81;
            color: #00100E;
        }

        .badge-despesa {
            background-color: #707D7D;
            color: #F1F7F6;
        }

        /* FORMULÁRIO */
        .form-card {
            background-color: #032221;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .form-card h5 {
            font-family: 'Space Grotesk', sans-serif;
            margin-bottom: 1rem;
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
        }

        .btn-primary:hover {
            background-color: #2CC295;
            color: #00100E;
        }

        /* LISTA DE LANÇAMENTOS */
        .lancamento-item {
            background-color: #032221;
            border-radius: 8px;
            padding: 1rem 1.25rem;
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .lancamento-info .nome {
            font-weight: 600;
        }

        .lancamento-info .detalhes {
            color: #707D7D;
            font-size: 0.8rem;
            margin-top: 0.25rem;
        }

        .lancamento-valor {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            color: #00DF81;
            margin-right: 1rem;
        }

        .acoes a {
            color: #707D7D;
            text-decoration: none;
            margin-left: 0.75rem;
            font-size: 0.875rem;
        }

        .acoes a:hover {
            color: #00DF81;
        }

        .acoes a.excluir:hover {
            color: #dc3545;
        }

        .vazio {
            color: #707D7D;
            text-align: center;
            padding: 2rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1 class="logo">PouPix</h1>
        <a href="index.php?conta=<?php echo $idConta; ?>">← Voltar</a>
    </nav>

    <div class="container-lancamentos">
        <h2>Lançamentos</h2>
        <p>
            Categoria: <span class="categoria-nome"><?php echo $categoria['nomeCategoria']; ?></span>
            <span class="badge-tipo <?php echo $categoria['tipoCategoria'] === 'Receita' ? 'badge-receita' : 'badge-despesa'; ?>">
                <?php echo $categoria['tipoCategoria']; ?>
            </span>
        </p>
<div class="form-card">
    <h5><?php echo $lancamentoEditando ? 'Editar Lançamento' : 'Novo Lançamento'; ?></h5>
    <form method="POST" action="lancamentos.php?categoria=<?php echo $idCategoria; ?>" class="row g-3">
        
        <?php if ($lancamentoEditando) { ?>
            <input type="hidden" name="idtbMovimento" value="<?php echo $lancamentoEditando['idtbMovimento']; ?>">
        <?php } ?>

        <div class="col-md-6">
            <label class="form-label">Nome</label>
            <input type="text" class="form-control" name="nomeMovimento" placeholder="Ex: Compra no mercado" required
                   value="<?php echo $lancamentoEditando['nomeMovimento'] ?? ''; ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Data</label>
            <input type="date" class="form-control" name="dataMovimento" required
                   value="<?php echo $lancamentoEditando ? date('Y-m-d', strtotime($lancamentoEditando['dataMovimento'])) : ''; ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Hora</label>
            <input type="time" class="form-control" name="horaMovimento" required
                   value="<?php echo $lancamentoEditando ? date('H:i', strtotime($lancamentoEditando['dataMovimento'])) : ''; ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Valor (R$)</label>
            <input type="number" step="0.01" class="form-control" name="valorTransacao" placeholder="0.00" required
                   value="<?php echo $lancamentoEditando['valorTransacao'] ?? ''; ?>">
        </div>
        <div class="col-md-9">
            <label class="form-label">Descrição</label>
            <input type="text" class="form-control" name="descricaoMovimento" placeholder="Detalhes do lançamento"
                   value="<?php echo $lancamentoEditando['descricaoMovimento'] ?? ''; ?>">
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary">
                <?php echo $lancamentoEditando ? 'Salvar Alterações' : 'Adicionar Lançamento'; ?>
            </button>
            <?php if ($lancamentoEditando) { ?>
                <a href="lancamentos.php?categoria=<?php echo $idCategoria; ?>" class="btn btn-secondary">Cancelar</a>
            <?php } ?>
        </div>
    </form>
</div>

        <!-- LISTA DE LANÇAMENTOS -->
        <?php if (count($lancamentos) > 0) { ?>
            <?php foreach ($lancamentos as $l) { ?>
                <div class="lancamento-item">
                    <div class="lancamento-info">
                        <div class="nome"><?php echo $l['nomeMovimento']; ?></div>
                        <div class="detalhes">
                            <?php echo date('d/m/Y H:i', strtotime($l['dataMovimento'])); ?>
                            <?php if ($l['descricaoMovimento']) { ?>
                                — <?php echo $l['descricaoMovimento']; ?>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="lancamento-valor">R$ <?php echo number_format($l['valorTransacao'], 2, ',', '.'); ?></span>
                        <div class="acoes">
    <a href="lancamentos.php?categoria=<?php echo $idCategoria; ?>&editar=<?php echo $l['idtbMovimento']; ?>">Editar</a>
    <a href="lancamentos.php?categoria=<?php echo $idCategoria; ?>&excluir=<?php echo $l['idtbMovimento']; ?>" 
       class="excluir" onclick="return confirm('Excluir este lançamento?')">Excluir</a>
</div>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="vazio">Nenhum lançamento ainda.</div>
        <?php } ?>

    </div>
</body>
</html>