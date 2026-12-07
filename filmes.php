
<?php

require_once "conexao.php";

// Consulta os filmes cadastrados
$sql = "SELECT * FROM filmes ORDER BY id";

$resultado = $pdo->query($sql);

// Guarda os filmes encontrados
$filmes = $resultado->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Filmes - NovaCine</title>
</head>
<body>

    <h1>Filmes cadastrados</h1>

    <?php if (count($filmes) > 0): ?>

        <?php foreach ($filmes as $filme): ?>

            <h2>
                <?= htmlspecialchars($filme["titulo"]) ?>
            </h2>

            <p>
                Gênero:
                <?= htmlspecialchars($filme["genero"]) ?>
            </p>

            <p>
                Classificação:
                <?= htmlspecialchars($filme["classificacao"]) ?>
            </p>

            <hr>

        <?php endforeach; ?>

    <?php else: ?>

        <p>Nenhum filme cadastrado.</p>

    <?php endif; ?>

</body>
</html>
