
<?php

require_once "conexao.php";

session_start();

$mensagemCompra = "";
$tipoMensagem = "";


// ==================================================
// 1. PROCESSAR RESERVA
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome_cliente"] ?? "");
    $email = trim($_POST["email_cliente"] ?? "");

    $filmeId = filter_input(INPUT_POST, "filme_id", FILTER_VALIDATE_INT);
    $sessaoId = filter_input(INPUT_POST, "sessao_id", FILTER_VALIDATE_INT);
    $tipoId = filter_input(INPUT_POST, "tipo_ingresso_id", FILTER_VALIDATE_INT);

    $pagamento = $_POST["forma_pagamento"] ?? "";

    $assentosTexto = trim($_POST["assentos"] ?? "");

    $assentos = array_filter(
        array_map("trim", explode(",", $assentosTexto))
    );

    $assentos = array_values(array_unique($assentos));

    $quantidade = count($assentos);


    try {

        if (
            $nome === "" ||
            strlen($nome) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {

            throw new Exception("Informe um nome e e-mail válidos.");

        }

        if (
            !$filmeId ||
            !$sessaoId ||
            !$tipoId
        ) {

            throw new Exception("Selecione filme, sessão e ingresso.");

        }

        if (
            !in_array($pagamento, ["pix", "cartao", "dinheiro"], true)
        ) {

            throw new Exception("Forma de pagamento inválida.");

        }

        if (
            $quantidade < 1 ||
            $quantidade > 20
        ) {

            throw new Exception("Selecione entre 1 e 20 assentos.");

        }


        // VALIDAR FORMATO DOS ASSENTOS

        foreach ($assentos as $assento) {

            if (!preg_match('/^[A-D][1-5]$/', $assento)) {

                throw new Exception("Um dos assentos selecionados é inválido.");

            }

        }


        $pdo->beginTransaction();


        // VALIDAR FILME E SESSÃO

        $consultaSessao = $pdo->prepare("
            SELECT s.id, s.filme_id, s.data_hora
            FROM sessoes s
            INNER JOIN filmes f ON f.id = s.filme_id
            WHERE s.id = ?
              AND s.filme_id = ?
              AND s.status = 'ativa'
              AND f.ativo = 1
              AND s.data_hora > NOW()
            FOR UPDATE
        ");

        $consultaSessao->execute([
            $sessaoId,
            $filmeId
        ]);

        $sessao = $consultaSessao->fetch();

        if (!$sessao) {

            throw new Exception("Sessão inválida ou indisponível.");

        }


        // VALIDAR TIPO DE INGRESSO

        $consultaTipo = $pdo->prepare("
            SELECT id, preco
            FROM tipos_ingresso
            WHERE id = ?
              AND ativo = 1
        ");

        $consultaTipo->execute([$tipoId]);

        $tipo = $consultaTipo->fetch();

        if (!$tipo) {

            throw new Exception("Tipo de ingresso indisponível.");

        }


        // VERIFICAR ASSENTOS OCUPADOS

        $marcadores = implode(",", array_fill(0, count($assentos), "?"));

        $consultaOcupados = $pdo->prepare("
            SELECT codigo_assento
            FROM reserva_assentos
            WHERE sessao_id = ?
              AND codigo_assento IN ($marcadores)
        ");

        $consultaOcupados->execute(
            array_merge([$sessaoId], $assentos)
        );

        $ocupados = $consultaOcupados->fetchAll(
            PDO::FETCH_COLUMN
        );

        if ($ocupados) {

            throw new Exception(
                "Assento já reservado: " . implode(", ", $ocupados)
            );

        }


        // CALCULAR VALORES

        $valorUnitario = (float)$tipo["preco"];

        $valorTotal = $valorUnitario * $quantidade;


        // CRIAR RESERVA

        $inserirReserva = $pdo->prepare("
            INSERT INTO reservas (
                nome_cliente,
                email_cliente,
                sessao_id,
                tipo_ingresso_id,
                quantidade,
                valor_unitario,
                valor_total,
                forma_pagamento,
                status_pagamento,
                status_reserva
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendente', 'ativa')
        ");

        $inserirReserva->execute([
            $nome,
            $email,
            $sessaoId,
            $tipoId,
            $quantidade,
            $valorUnitario,
            $valorTotal,
            $pagamento
        ]);

        $reservaId = $pdo->lastInsertId();


        // REGISTRAR ASSENTOS

        $inserirAssento = $pdo->prepare("
            INSERT INTO reserva_assentos (
                reserva_id,
                sessao_id,
                codigo_assento
            ) VALUES (?, ?, ?)
        ");

        foreach ($assentos as $assento) {

            $inserirAssento->execute([
                $reservaId,
                $sessaoId,
                $assento
            ]);

        }


        $pdo->commit();

        $_SESSION["mensagem_compra"] =
            "Reserva registrada com sucesso! Número: " . $reservaId;

        $_SESSION["tipo_mensagem"] = "sucesso";

        header("Location: ingresso.php?sessao=" . $sessaoId);

        exit;


    } catch (PDOException $erro) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($erro->getMessage());

        if ($erro->getCode() === "23000") {

            $mensagemCompra =
                "Um dos assentos acabou de ser reservado. Escolha outros.";

        } else {

            $mensagemCompra =
                "Não foi possível concluir a reserva. Tente novamente.";

        }

        $tipoMensagem = "erro";


    } catch (Exception $erro) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $mensagemCompra = $erro->getMessage();

        $tipoMensagem = "erro";

    }

}


// ==================================================
// 2. RECUPERAR MENSAGEM
// ==================================================

if (isset($_SESSION["mensagem_compra"])) {

    $mensagemCompra = $_SESSION["mensagem_compra"];

    $tipoMensagem = $_SESSION["tipo_mensagem"] ?? "sucesso";

    unset($_SESSION["mensagem_compra"]);
    unset($_SESSION["tipo_mensagem"]);

}


// ==================================================
// 3. CONSULTAR FILMES
// ==================================================

$consultaFilmes = $pdo->query("
    SELECT id, titulo
    FROM filmes
    WHERE ativo = 1
    ORDER BY titulo
");

$filmes = $consultaFilmes->fetchAll();


// ==================================================
// 4. CONSULTAR SESSÕES FUTURAS
// ==================================================

$consultaSessoes = $pdo->query("
    SELECT
        s.id,
        s.filme_id,
        s.data_hora,
        sa.nome AS sala
    FROM sessoes s
    INNER JOIN salas sa ON sa.id = s.sala_id
    INNER JOIN filmes f ON f.id = s.filme_id
    WHERE s.status = 'ativa'
      AND f.ativo = 1
      AND s.data_hora > NOW()
    ORDER BY s.data_hora
");

$sessoes = $consultaSessoes->fetchAll();


// ==================================================
// 5. CONSULTAR TIPOS DE INGRESSO
// ==================================================

$consultaTipos = $pdo->query("
    SELECT id, nome, preco
    FROM tipos_ingresso
    WHERE ativo = 1
    ORDER BY preco
");

$tipos = $consultaTipos->fetchAll();


// ==================================================
// 6. IDENTIFICAR FILME E SESSÃO SELECIONADOS
// ==================================================

$filmeSelecionado = filter_input(INPUT_GET, "filme", FILTER_VALIDATE_INT);

$sessaoSelecionada = filter_input(INPUT_GET, "sessao", FILTER_VALIDATE_INT);

if (!$filmeSelecionado && $sessaoSelecionada) {

    foreach ($sessoes as $sessao) {

        if ((int)$sessao["id"] === $sessaoSelecionada) {

            $filmeSelecionado = (int)$sessao["filme_id"];

            break;

        }

    }

}


// ==================================================
// 7. CONSULTAR ASSENTOS OCUPADOS
// ==================================================

$assentosOcupados = [];

if ($sessaoSelecionada) {

    $consultaOcupados = $pdo->prepare("
        SELECT ra.codigo_assento
        FROM reserva_assentos ra
        INNER JOIN reservas r ON r.id = ra.reserva_id
        WHERE ra.sessao_id = ?
          AND r.status_reserva = 'ativa'
    ");

    $consultaOcupados->execute([$sessaoSelecionada]);

    $assentosOcupados = $consultaOcupados->fetchAll(
        PDO::FETCH_COLUMN
    );

}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ingressos | NovaCine</title>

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

<main class="pagina-formulario">

    <section class="formulario-container">

        <h1>Reserve seu ingresso</h1>

        <p>Escolha seu filme, sessão e assentos.</p>

        <?php if ($mensagemCompra !== ""): ?>

            <p class="mensagem-acessivel <?= htmlspecialchars($tipoMensagem) ?>"
               aria-live="polite">

                <?= htmlspecialchars($mensagemCompra) ?>

            </p>

        <?php endif; ?>


        <form method="POST" id="form-compra" class="formulario">

            <label for="nome-cliente">Nome completo</label>

            <input
                type="text"
                id="nome-cliente"
                name="nome_cliente"
                maxlength="100"
                required
            >


            <label for="email-cliente">E-mail</label>

            <input
                type="email"
                id="email-cliente"
                name="email_cliente"
                maxlength="150"
                required
            >


            <label for="filme">Filme</label>

            <select id="filme" name="filme_id" required>

                <option value="">Escolha um filme</option>

                <?php foreach ($filmes as $filme): ?>

                    <option
                        value="<?= (int)$filme["id"] ?>"
                        <?= $filmeSelecionado === (int)$filme["id"] ? "selected" : "" ?>
                    >

                        <?= htmlspecialchars($filme["titulo"]) ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <label for="sessao">Sessão</label>

            <select id="sessao" name="sessao_id" required>

                <option value="">Escolha uma sessão</option>

                <?php foreach ($sessoes as $sessao): ?>

                    <option
                        value="<?= (int)$sessao["id"] ?>"
                        data-filme="<?= (int)$sessao["filme_id"] ?>"
                        <?= $sessaoSelecionada === (int)$sessao["id"] ? "selected" : "" ?>
                    >

                        <?= date(
                            "d/m/Y H:i",
                            strtotime($sessao["data_hora"])
                        ) ?>

                        - <?= htmlspecialchars($sessao["sala"]) ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <h2>Escolha seus assentos</h2>

            <div class="tela-cinema">TELA DO CINEMA</div>

            <div class="mapa-assentos">

                <?php foreach (["A", "B", "C", "D"] as $letra): ?>

                    <div class="fileira-assentos">

                        <span><?= $letra ?></span>

                        <?php for ($numero = 1; $numero <= 5; $numero++): ?>

                            <?php

                            $codigo = $letra . $numero;

                            $ocupado = in_array(
                                $codigo,
                                $assentosOcupados,
                                true
                            );

                            ?>

                            <button
                                type="button"
                                class="assento <?= $ocupado ? "assento-indisponivel" : "" ?>"
                                data-assento="<?= $codigo ?>"
                                data-ocupado="<?= $ocupado ? "true" : "false" ?>"
                                aria-pressed="false"
                                aria-label="Assento <?= $codigo ?>"
                                <?= $ocupado ? "disabled" : "" ?>
                            >

                                <?= $numero ?>

                            </button>

                        <?php endfor; ?>

                    </div>

                <?php endforeach; ?>

            </div>


            <div class="legenda-assentos">

                <span>Disponível</span>
                <span>Selecionado</span>
                <span>Ocupado</span>

            </div>


            <label for="assentos-escolhidos">
                Assentos escolhidos
            </label>

            <input
                type="text"
                id="assentos-escolhidos"
                name="assentos"
                readonly
                required
            >


            <label for="tipo-ingresso">Tipo de ingresso</label>

            <select
                id="tipo-ingresso"
                name="tipo_ingresso_id"
                required
            >

                <option value="">Escolha o ingresso</option>

                <?php foreach ($tipos as $tipo): ?>

                    <option value="<?= (int)$tipo["id"] ?>">

                        <?= htmlspecialchars($tipo["nome"]) ?>

                        - R$
                        <?= number_format(
                            (float)$tipo["preco"],
                            2,
                            ",",
                            "."
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <label for="pagamento">Forma de pagamento</label>

            <select id="pagamento" name="forma_pagamento" required>

                <option value="">Escolha uma forma de pagamento</option>

                <option value="pix">Pix</option>

                <option value="cartao">Cartão</option>

                <option value="dinheiro">Dinheiro</option>

            </select>


            <p id="status-compra" aria-live="polite"></p>

            <button type="submit" class="botao">
                Confirmar reserva
            </button>

        </form>

    </section>

</main>

<footer class="rodape">
    <p>© <?= date("Y") ?> NovaCine.</p>
</footer>

<script src="script.js"></script>

</body>
</html>
