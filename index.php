
<?php

require_once "conexao.php";

try {

    $consulta = $pdo->query("
        SELECT id, titulo, genero, classificacao, duracao_min, imagem
        FROM filmes
        WHERE ativo = 1
        ORDER BY id
    ");

    $filmes = $consulta->fetchAll();

} catch (PDOException $erro) {

    error_log($erro->getMessage());

    $filmes = [];

}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>NovaCine | Cinema</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="cabecalho">

    <a href="index.php" class="logo">Nova<span>Cine</span></a>

    <nav class="menu">
        <a href="index.php">Início</a>
        <a href="precos.php">Preços</a>
        <a href="ingresso.php">Ingressos</a>
        <a href="cadastro.php">Cadastro</a>
    </nav>

</header>

<main>

    <section class="apresentacao">

        <div>
            <p class="subtitulo">SUA EXPERIÊNCIA COMEÇA AQUI</p>

            <h1>O próximo capítulo da sua diversão.</h1>

            <p>
                Confira os filmes disponíveis e escolha sua próxima sessão
                no NovaCine.
            </p>

            <a href="#filmes" class="botao">Ver filmes</a>
        </div>

    </section>


    <section class="secao-filmes" id="filmes">

        <h2>Filmes em cartaz</h2>

        <p class="descricao-secao">
            Escolha seu filme e prepare-se para essa experiência.
        </p>

        <?php if (count($filmes) > 0): ?>

            <div class="filmes-carousel" tabindex="0"
                 aria-label="Carrossel de filmes">

                <?php foreach ($filmes as $filme): ?>

                    <article class="card-filme">

                        <img
                            src="<?= htmlspecialchars($filme["imagem"] ?? "") ?>"
                            alt="Cartaz de <?= htmlspecialchars($filme["titulo"]) ?>"
                            loading="lazy"
                        >

                        <div class="conteudo-filme">

                            <h3>
                                <?= htmlspecialchars($filme["titulo"]) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($filme["genero"]) ?>
                            </p>

                            <p>
                                Classificação:
                                <?= htmlspecialchars($filme["classificacao"]) ?>
                            </p>

                            <p>
                                <?= (int)$filme["duracao_min"] ?> minutos
                            </p>

                            <a
                                class="botao"
                                href="ingresso.php?filme=<?= (int)$filme["id"] ?>"
                            >
                                Reservar ingresso
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="mensagem-acessivel">
                Nenhum filme disponível no momento.
            </p>

        <?php endif; ?>

    </section>

</main>

<footer class="rodape">

    <p>© <?= date("Y") ?> NovaCine. Todos os direitos reservados.</p>

</footer>

<script src="script.js"></script>

</body>
</html>
