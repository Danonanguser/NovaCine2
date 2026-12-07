
<?php

require_once "conexao.php";

try {

    $consulta = $pdo->query("
        SELECT id, codigo, nome, preco
        FROM tipos_ingresso
        WHERE ativo = 1
        ORDER BY id
    ");

    $ingressos = $consulta->fetchAll();

} catch (PDOException $erro) {

    error_log($erro->getMessage());

    $ingressos = [];

}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Preços | NovaCine</title>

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

<main class="pagina-precos">

    <section class="cabecalho-pagina">

        <h1>Nossos preços</h1>

        <p>Confira as opções de ingresso disponíveis.</p>

    </section>

    <section class="lista-precos">

        <?php if ($ingressos): ?>

            <?php foreach ($ingressos as $ingresso): ?>

                <article class="item-preco">

                    <h2>
                        <?= htmlspecialchars($ingresso["nome"]) ?>
                    </h2>

                    <p class="valor-ingresso">
                        R$
                        <?= number_format(
                            (float)$ingresso["preco"],
                            2,
                            ",",
                            "."
                        ) ?>
                    </p>

                    <a href="ingresso.php" class="botao">
                        Escolher ingresso
                    </a>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Nenhum ingresso disponível.</p>

        <?php endif; ?>

    </section>


    <section class="secao-pagamentos">

        <h2>Formas de pagamento</h2>

        <div class="lista-pagamentos">

            <article class="item-pagamento">
                <h3>Pix</h3>
                <p>Pagamento selecionável durante a reserva.</p>
            </article>

            <article class="item-pagamento">
                <h3>Cartão</h3>
                <p>Pagamento selecionável durante a reserva.</p>
            </article>

            <article class="item-pagamento">
                <h3>Dinheiro</h3>
                <p>Pagamento selecionável durante a reserva.</p>
            </article>

        </div>

    </section>


    <section class="faq-container">

        <h2>Perguntas frequentes</h2>

        <details>
            <summary>Como reservar meu ingresso?</summary>
            <p>
                Acesse a página de ingressos, escolha o filme,
                a sessão, o tipo de ingresso e os assentos.
            </p>
        </details>

        <details>
            <summary>Posso escolher meu assento?</summary>
            <p>
                Sim. A seleção é feita na página de reservas,
                de acordo com a disponibilidade.
            </p>
        </details>

        <details>
            <summary>O pagamento é confirmado automaticamente?</summary>
            <p>
                Não. Nesta versão, a reserva é registrada como
                pendente. A integração com um serviço de pagamento
                ainda precisa ser implementada.
            </p>
        </details>

    </section>

</main>

<footer class="rodape">
    <p>© <?= date("Y") ?> NovaCine.</p>
</footer>

<script src="script.js"></script>

</body>
</html>
