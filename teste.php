$email = $_POST['emailUsuario'];
$senha = $_POST['senhaUsuario'];

$sql = "SELECT * FROM tbUsuario WHERE emailUsuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);
$usuario = $stmt->fetch();

if ($usuario) {
    echo "Usuário encontrado!<br>";
    $verifica = password_verify($senha, $usuario['senhaUsuario']);
    var_dump($verifica);
} else {
    echo "Usuário NÃO encontrado";
}
exit;