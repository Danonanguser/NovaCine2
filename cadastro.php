
<?php

require_once "conexao.php";

$mensagem = "";
$tipoMensagem = "";

$nome = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $senha = $_POST["senha"] ?? "";
    $confirmarSenha = $_POST["confirmar_senha"] ?? "";

    $termos = isset($_POST["termos"]);

    if (
        $nome === "" ||
        $email === "" ||
        $senha === "" ||
        $confirmarSenha === ""
    ) {

        $mensagem = "Preencha todos os campos.";
        $tipoMensagem = "erro";

    } elseif (strlen($nome) > 100) {

        $mensagem = "O nome deve ter no máximo 100 caracteres.";
        $tipoMensagem = "erro";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $mensagem = "Informe um e-mail válido.";
        $tipoMensagem = "erro";

    } elseif (strlen($email) > 150) {

        $mensagem = "O e-mail é muito longo.";
        $tipoMensagem = "erro";

    } elseif (strlen($senha) < 8) {

        $mensagem = "A senha precisa ter pelo menos 8 caracteres.";
        $tipoMensagem = "erro";

    } elseif ($senha !== $confirmarSenha) {

        $mensagem = "As senhas não são iguais.";
        $tipoMensagem = "erro";

    } elseif (!$termos) {

        $mensagem = "É necessário aceitar os termos.";
        $tipoMensagem = "erro";

    } else {

        try {

            $verificar = $pdo->prepare(
                "SELECT id FROM usuarios WHERE email = ?"
            );

            $verificar->execute([$email]);

            if ($verificar->fetch()) {

                $mensagem = "Este e-mail já está cadastrado.";
                $tipoMensagem = "erro";

            } else {

                $senhaHash = password_hash(
                    $senha,
                    PASSWORD_DEFAULT
                );

                $inserir = $pdo->prepare("
                    INSERT INTO usuarios (nome, email, senha_hash)
                    VALUES (?, ?, ?)
                ");

                $inserir->execute([
                    $nome,
                    $email,
                    $senhaHash
                ]);

                $mensagem = "Cadastro realizado com sucesso!";
                $tipoMensagem = "sucesso";

                $nome = "";
                $email = "";

            }

        } catch (PDOException $erro) {

            error_log($erro->getMessage());

            if ($erro->getCode() === "23000") {

                $mensagem = "Este e-mail já está cadastrado.";

            } else {

                $mensagem = "Não foi possível realizar o cadastro.";

            }

            $tipoMensagem = "erro";

        }

    }

}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cadastro | NovaCine</title>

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

        <h1>Crie sua conta</h1>

        <p>Preencha os dados para realizar seu cadastro.</p>

        <?php if ($mensagem !== ""): ?>

            <p class="mensagem-acessivel <?= $tipoMensagem ?>">
                <?= htmlspecialchars($mensagem) ?>
            </p>

        <?php endif; ?>

        <form method="POST" id="form-cadastro" class="formulario">

            <label for="nome">Nome completo</label>

            <input
                type="text"
                id="nome"
                name="nome"
                maxlength="100"
                value="<?= htmlspecialchars($nome) ?>"
                required
            >

            <label for="email">E-mail</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                value="<?= htmlspecialchars($email) ?>"
                required
            >

            <label for="senha">Senha</label>

            <input
                type="password"
                id="senha"
                name="senha"
                minlength="8"
                required
            >

            <label for="confirmar-senha">Confirmar senha</label>

            <input
                type="password"
                id="confirmar-senha"
                name="confirmar_senha"
                minlength="8"
                required
            >

            <label class="termos">

                <input type="checkbox" name="termos" required>

                Aceito os termos de uso.

            </label>

            <button type="submit" class="botao">
                Cadastrar
            </button>

            <p id="status-cadastro" aria-live="polite"></p>

        </form>

    </section>

</main>

<footer class="rodape">
    <p>© <?= date("Y") ?> NovaCine.</p>
</footer>

<script src="script.js"></script>

</body>
</html>
