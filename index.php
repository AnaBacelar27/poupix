<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'session.php';
require 'conexao.php';

$idUsuario = $_SESSION['idtbUsuario'];

$idConta = $_GET['conta'] ?? null;

$sql = "SELECT * FROM tbContas WHERE tbUsuario_idtbUsuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idUsuario]);
$contas = $stmt->fetchAll();

// segurança: confirma que a conta pertence ao usuário
$sql = "SELECT * FROM tbContas WHERE idtbContas = ? AND tbUsuario_idtbUsuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idConta, $idUsuario]);
$conta = $stmt->fetch();

if (!$conta) {
    header("Location: contas.php");
    exit;
}

// busca categorias dessa conta
$sql = "SELECT * FROM tbCategorias WHERE tbContas_idtbContas = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idConta]);
$categorias = $stmt->fetchAll();

// busca lançamentos dessa conta
$sql = "SELECT t.*, c.nomeCategoria, c.tipoCategoria 
        FROM tbTransacao t
        JOIN tbCategorias c ON t.tbCategorias_idtbCategorias = c.idtbCategorias
        WHERE t.tbContas_idtbContas = ?
        ORDER BY t.dataMovimento DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idConta]);
$lancamentos = $stmt->fetchAll();

// calcula balanço
$totalReceitas = 0;
$totalDespesas = 0;
foreach ($lancamentos as $l) {
    if ($l['tipoCategoria'] === 'Receita') {
        $totalReceitas += $l['valorTransacao'];
    } else {
        $totalDespesas += $l['valorTransacao'];
    }
}
$saldo = $totalReceitas - $totalDespesas;
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>PouPix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <style>
       body {
    background-color: #00100E;
    color: #F1F7F6;
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    margin: 0;
    /* remove o display: flex de antes */
}

.app-body {
    display: flex;
}

        .navbar-top {
    background-color: #032221;
    padding: 0.75rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo-top {
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    font-size: 1.4rem;
    color: #00DF81;
    margin: 0;
}

.perfil-dropdown {
    position: relative;
}

.avatar-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #00DF81;
    color: #00100E;
    font-weight: 700;
    border: none;
    font-size: 1rem;
    cursor: pointer;
}

.menu-perfil {
    display: none;
    position: absolute;
    right: 0;
    top: 50px;
    background-color: #032221;
    border-radius: 8px;
    padding: 0.5rem;
    min-width: 160px;
    z-index: 10;
    box-shadow: 0 4px 12px rgba(0,0,0,0.4);
}

.menu-perfil.show {
    display: block;
}

.menu-nome {
    padding: 0.5rem 0.75rem;
    color: #707D7D;
    font-size: 0.85rem;
    border-bottom: 1px solid #00100E;
    margin-bottom: 0.25rem;
}

.menu-perfil a {
    display: block;
    padding: 0.5rem 0.75rem;
    color: #F1F7F6;
    text-decoration: none;
    border-radius: 6px;
    font-size: 0.9rem;
}

.menu-perfil a:hover {
    background-color: #03624C;
}

        
        .sidebar {
            width: 220px;
            background-color: #032221;
            min-height: 100vh;
            padding: 1.5rem 1rem;
        }

        .sidebar .logo {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            color: #00DF81;
            margin-bottom: 2rem;
            text-align: center;
        }

        .perfil-item {
            display: block;
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            color: #F1F7F6;
            text-decoration: none;
            transition: 0.2s;
        }

        .perfil-item:hover {
            background-color: #03624C;
            color: #F1F7F6;
        }

        .perfil-item.ativo {
            background-color: #00DF81;
            color: #00100E;
            font-weight: 600;
        }

        /* CONTEÚDO PRINCIPAL */
        .main {
            flex: 1;
            padding: 1.5rem 2rem;
            display: flex;
            gap: 1.5rem;
        }

        .conteudo {
            flex: 1;
        }

        /* CATEGORIAS (TOPO) */
        .categorias-bar {
            background-color: #032221;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .categoria-icone {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-color: #03624C;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #00DF81;
            text-decoration: none;
        }

        .categoria-icone:hover {
            background-color: #2CC295;
            color: #00100E;
        }

        .btn-add-categoria {
            margin-left: auto;
            width: 45px;
            height: 45px;
            border-radius: 8px;
            border: 2px solid #00DF81;
            background: none;
            color: #00DF81;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-add-categoria:hover {
            background-color: #00DF81;
            color: #00100E;
        }

        /* CARDS DE LANÇAMENTOS */
        .lancamentos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1rem;
        }

        .lancamento-card {
            background-color: #032221;
            border-radius: 12px;
            padding: 1.25rem;
        }

        .lancamento-card .valor {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 1.2rem;
            color: #00DF81;
        }

        .lancamento-card .descricao {
            background-color: #03624C;
            border-radius: 6px;
            padding: 0.4rem 0.75rem;
            margin-top: 0.75rem;
            font-size: 0.875rem;
        }

        .lancamento-card .data {
            color: #707D7D;
            font-size: 0.75rem;
            margin-top: 0.5rem;
        }

        /* BALANÇO (DIREITA) */
        .balanco {
            width: 280px;
            background-color: #032221;
            border-radius: 12px;
            padding: 1.5rem;
        }

        .balanco h5 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            text-align: center;
            background-color: #03624C;
            padding: 0.5rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        .balanco .secao-titulo {
            color: #707D7D;
            font-size: 0.8rem;
            text-transform: uppercase;
            margin: 1rem 0 0.5rem;
        }

        .balanco .item-linha {
            display: flex;
            justify-content: space-between;
            padding: 0.4rem 0;
            font-size: 0.9rem;
            border-bottom: 1px solid #00100E;
        }

        .balanco .saldo {
            background-color: #00DF81;
            color: #00100E;
            font-weight: 700;
            text-align: center;
            padding: 0.6rem;
            border-radius: 6px;
            margin-top: 1rem;
        }

        .vazio {
            color: #707D7D;
            text-align: center;
            padding: 2rem;
        }

        .card-acoes {
    display: flex;
    gap: 0.75rem;
    margin-top: 0.5rem;
    font-size: 0.75rem;
}

.card-acoes a {
    color: #707D7D;
    text-decoration: none;
}

.card-acoes a:hover {
    color: #00DF81;
}
    </style>
</head>
<body>

    <nav class="navbar-top">
    <h1 class="logo-top">PouPix</h1>
    <div class="perfil-dropdown">
        <button class="avatar-btn" onclick="document.getElementById('menuPerfil').classList.toggle('show')">
            <?php echo strtoupper(substr($_SESSION['nomeUsuario'], 0, 1)); ?>
        </button>
        <div class="menu-perfil" id="menuPerfil">
            <div class="menu-nome"><?php echo $_SESSION['nomeUsuario']; ?></div>
            <a href="perfil.php">Meu Perfil</a>
            <a href="logout.php">Sair</a>
        </div>
    </div>
</nav>

    <div class="app-body">
    <div class="sidebar">
        <h2 class="logo"></h2>
        <?php foreach ($contas as $c) { ?>
            <a href="index.php?conta=<?php echo $c['idtbContas']; ?>" 
               class="perfil-item <?php echo ($c['idtbContas'] == $idConta) ? 'ativo' : ''; ?>">
                <?php echo $c['nomeConta']; ?>
            </a>
        <?php } ?>
        <a href="contas.php" class="perfil-item">+ Gerenciar Perfis</a>
        <a href="logout.php" class="perfil-item">Sair</a>
    </div>

    <!-- CONTEÚDO PRINCIPAL -->
    <div class="main">
        <div class="conteudo">

            <!-- BARRA DE CATEGORIAS -->
            <div class="categorias-bar">
                <?php foreach ($categorias as $cat) { ?>
                    <a href="lancamentos.php?categoria=<?php echo $cat['idtbCategorias']; ?>" 
                       class="categoria-icone" title="<?php echo $cat['nomeCategoria']; ?>">
                        <?php echo strtoupper(substr($cat['nomeCategoria'], 0, 1)); ?>
                    </a>
                <?php } ?>
                <a href="categorias.php?conta=<?php echo $idConta; ?>" class="btn-add-categoria">+</a>
            </div>

            <!-- LANÇAMENTOS -->
            <?php if (count($lancamentos) > 0) { ?>
                <div class="lancamentos-grid">
                    <?php foreach ($lancamentos as $l) { ?>
                        <div class="lancamento-card">
                            <div class="valor">R$ <?php echo number_format($l['valorTransacao'], 2, ',', '.'); ?></div>
                            <div class="descricao"><?php echo $l['nomeMovimento']; ?></div>
                            <div class="data"><?php echo date('d/m/Y', strtotime($l['dataMovimento'])); ?></div>
                            <div class="card-acoes">
            <a href="lancamentos.php?categoria=<?php echo $l['tbCategorias_idtbCategorias']; ?>&editar=<?php echo $l['idtbMovimento']; ?>">Editar</a>
            <a href="lancamentos.php?categoria=<?php echo $l['tbCategorias_idtbCategorias']; ?>&excluir=<?php echo $l['idtbMovimento']; ?>" 
               onclick="return confirm('Excluir este lançamento?')">Excluir</a>
        </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="vazio">Nenhum lançamento ainda. Crie uma categoria e adicione lançamentos!</div>
            <?php } ?>

        </div>

        
        <div class="balanco">
            <h5><?php echo strtoupper(date('F Y')); ?></h5>

            <div class="secao-titulo">Receitas</div>
            <?php foreach ($lancamentos as $l) { if ($l['tipoCategoria'] === 'Receita') { ?>
                <div class="item-linha">
                    <span><?php echo $l['nomeMovimento']; ?></span>
                    <span>R$ <?php echo number_format($l['valorTransacao'], 2, ',', '.'); ?></span>
                </div>
            <?php } } ?>

            <div class="secao-titulo">Despesas</div>
            <?php foreach ($lancamentos as $l) { if ($l['tipoCategoria'] === 'Despesa') { ?>
                <div class="item-linha">
                    <span><?php echo $l['nomeMovimento']; ?></span>
                    <span>R$ <?php echo number_format($l['valorTransacao'], 2, ',', '.'); ?></span>
                </div>
            <?php } } ?>

            <div class="saldo">
                Saldo: R$ <?php echo number_format($saldo, 2, ',', '.'); ?>
            </div>
        </div>
    </div>
    </div>

</body>
</html>