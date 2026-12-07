
// ==================================================
// NOVACINE - FUNCIONALIDADES E ACESSIBILIDADE
// ==================================================


// ==================================================
// 1. COMPRA DE INGRESSOS
// ==================================================

const formularioCompra = document.querySelector("#form-compra");

if (formularioCompra) {

    const botoesAssentos = document.querySelectorAll("[data-assento]");

    const campoAssentos = document.querySelector("#assentos-escolhidos");

    const statusCompra = document.querySelector("#status-compra");

    const campoFilme = document.querySelector("#filme");

    const campoSessao = document.querySelector("#sessao");

    const camposCompra = [
        document.querySelector("#nome-cliente"),
        document.querySelector("#email-cliente"),
        campoFilme,
        campoSessao,
        document.querySelector("#tipo-ingresso"),
        document.querySelector("#pagamento")
    ];

    const assentosSelecionados = new Set();

    const chaveRascunho = "novacine-rascunho-compra";


    function anunciar(mensagem) {

        if (statusCompra) {
            statusCompra.textContent = mensagem;
        }

    }


    function atualizarAssentos() {

        if (campoAssentos) {

            campoAssentos.value = [...assentosSelecionados].join(", ");

        }

    }


    function limparAssentos() {

        assentosSelecionados.clear();

        botoesAssentos.forEach((botao) => {

            if (botao.dataset.ocupado === "true") {
                return;
            }

            botao.classList.remove("assento-selecionado");

            botao.setAttribute("aria-pressed", "false");

        });

        atualizarAssentos();

    }


    // ==================================================
    // 2. RASCUNHO
    // ==================================================

    function salvarRascunho() {

        const dados = {
            assentos: [...assentosSelecionados]
        };

        camposCompra.forEach((campo) => {

            if (campo) {
                dados[campo.id] = campo.value;
            }

        });

        try {

            sessionStorage.setItem(
                chaveRascunho,
                JSON.stringify(dados)
            );

        } catch (erro) {

            anunciar("Não foi possível salvar o rascunho.");

        }

    }


    function recuperarRascunho() {

        try {

            const dados = JSON.parse(
                sessionStorage.getItem(chaveRascunho)
            );

            if (!dados) {
                return;
            }

            camposCompra.forEach((campo) => {

                if (
                    campo &&
                    campo !== campoSessao &&
                    dados[campo.id] !== undefined
                ) {

                    campo.value = dados[campo.id];

                }

            });


            // SÓ RECUPERAR ASSENTOS DA MESMA SESSÃO

            if (
                campoSessao &&
                dados.sessao === campoSessao.value &&
                Array.isArray(dados.assentos)
            ) {

                dados.assentos.forEach((codigo) => {

                    const botao = document.querySelector(
                        `[data-assento="${codigo}"]`
                    );

                    if (
                        botao &&
                        !botao.disabled &&
                        botao.dataset.ocupado !== "true"
                    ) {

                        assentosSelecionados.add(codigo);

                        botao.classList.add("assento-selecionado");

                        botao.setAttribute("aria-pressed", "true");

                    }

                });

            }

            atualizarAssentos();

        } catch (erro) {

            sessionStorage.removeItem(chaveRascunho);

        }

    }


    const mensagemResultado = document.querySelector(
        "main > p.mensagem-acessivel"
    );

    if (
        mensagemResultado &&
        mensagemResultado.textContent.includes(
            "Reserva registrada com sucesso!"
        )
    ) {

        sessionStorage.removeItem(chaveRascunho);

    } else {

        recuperarRascunho();

    }


    camposCompra.forEach((campo) => {

        campo?.addEventListener("change", salvarRascunho);

    });


    // ==================================================
    // 3. FILTRAR SESSÕES PELO FILME
    // ==================================================

    function filtrarSessoes() {

        if (!campoFilme || !campoSessao) {
            return;
        }

        const filme = campoFilme.value;

        campoSessao.querySelectorAll("option").forEach((opcao) => {

            if (opcao.value === "") {
                return;
            }

            opcao.hidden =
                !filme ||
                opcao.dataset.filme !== filme;

        });

    }


    filtrarSessoes();


    campoFilme?.addEventListener("change", () => {

        limparAssentos();

        campoSessao.value = "";

        filtrarSessoes();

        salvarRascunho();

        anunciar("Agora escolha uma sessão para o filme.");

    });


    // ==================================================
    // 4. ALTERAÇÃO DA SESSÃO
    // ==================================================

    campoSessao?.addEventListener("change", () => {

        limparAssentos();

        salvarRascunho();

        if (campoSessao.value !== "") {

            window.location.href =
                "ingresso.php?sessao=" +
                encodeURIComponent(campoSessao.value);

        }

    });


    // ==================================================
    // 5. SELEÇÃO DE ASSENTOS
    // ==================================================

    botoesAssentos.forEach((botao) => {

        botao.addEventListener("click", () => {

            const codigo = botao.dataset.assento;

            if (
                !campoFilme?.value ||
                !campoSessao?.value
            ) {

                anunciar("Escolha primeiro um filme e uma sessão.");

                return;

            }

            if (
                botao.disabled ||
                botao.dataset.ocupado === "true"
            ) {

                anunciar(`Assento ${codigo} indisponível.`);

                return;

            }


            if (assentosSelecionados.has(codigo)) {

                assentosSelecionados.delete(codigo);

                botao.classList.remove("assento-selecionado");

                botao.setAttribute("aria-pressed", "false");

            } else {

                if (assentosSelecionados.size >= 20) {

                    anunciar("O limite é de 20 assentos por reserva.");

                    return;

                }

                assentosSelecionados.add(codigo);

                botao.classList.add("assento-selecionado");

                botao.setAttribute("aria-pressed", "true");

            }

            atualizarAssentos();

            salvarRascunho();

            anunciar(
                assentosSelecionados.has(codigo)
                    ? `Assento ${codigo} selecionado.`
                    : `Assento ${codigo} desmarcado.`
            );

        });

    });


    // ==================================================
    // 6. VALIDAR ENVIO
    // ==================================================

    formularioCompra.addEventListener("submit", (evento) => {

        if (!formularioCompra.checkValidity()) {

            evento.preventDefault();

            formularioCompra.reportValidity();

            anunciar("Confira os campos obrigatórios.");

            return;

        }


        if (assentosSelecionados.size === 0) {

            evento.preventDefault();

            anunciar("Selecione pelo menos um assento.");

            botoesAssentos[0]?.focus();

            return;

        }


        const opcaoSessao = campoSessao.options[
            campoSessao.selectedIndex
        ];

        if (
            !opcaoSessao ||
            opcaoSessao.value === "" ||
            opcaoSessao.dataset.filme !== campoFilme.value
        ) {

            evento.preventDefault();

            anunciar("Selecione uma sessão válida.");

            campoSessao.focus();

            return;

        }


        for (const codigo of assentosSelecionados) {

            const botao = document.querySelector(
                `[data-assento="${codigo}"]`
            );

            if (
                !botao ||
                botao.disabled ||
                botao.dataset.ocupado === "true"
            ) {

                evento.preventDefault();

                anunciar("Um assento não está mais disponível.");

                return;

            }

        }

        atualizarAssentos();

        salvarRascunho();

    });

}


// ==================================================
// 7. CADASTRO
// ==================================================

const formularioCadastro = document.querySelector("#form-cadastro");

if (formularioCadastro) {

    const senha = document.querySelector("#senha");

    const confirmarSenha = document.querySelector("#confirmar-senha");

    const statusCadastro = document.querySelector("#status-cadastro");

    formularioCadastro.addEventListener("submit", (evento) => {

        if (
            senha &&
            confirmarSenha &&
            senha.value !== confirmarSenha.value
        ) {

            evento.preventDefault();

            if (statusCadastro) {
                statusCadastro.textContent = "As senhas não são iguais.";
            }

            confirmarSenha.setAttribute("aria-invalid", "true");

            confirmarSenha.focus();

        }

    });

    confirmarSenha?.addEventListener("input", () => {

        confirmarSenha.removeAttribute("aria-invalid");

        if (statusCadastro) {
            statusCadastro.textContent = "";
        }

    });

}


// ==================================================
// 8. CARROSSEL
// ==================================================

const carrossel = document.querySelector(".filmes-carousel");

if (carrossel) {

    carrossel.addEventListener("keydown", (evento) => {

        if (evento.key === "ArrowRight") {

            evento.preventDefault();

            carrossel.scrollBy({
                left: 280,
                behavior: "smooth"
            });

        }

        if (evento.key === "ArrowLeft") {

            evento.preventDefault();

            carrossel.scrollBy({
                left: -280,
                behavior: "smooth"
            });

        }

    });

}
