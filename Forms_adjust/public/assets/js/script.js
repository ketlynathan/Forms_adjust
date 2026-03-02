document.addEventListener("DOMContentLoaded", () => {

    // ================= ESTADO =================
    let empresaSelecionada = null;
    let vendedores = [];
    let servicos = [];
    const cepCache = {};

    // ================= ELEMENTOS =================
    const form = document.getElementById("formulario");
    const btnSubmit = document.querySelector(".btn-submit");

    const cepInput = document.getElementById("cep");
    const btnBuscarCep = document.getElementById("btnBuscarCep");
    const loaderCep = document.getElementById("loaderCep");

    const ruaInput = document.getElementById("rua");
    const bairroInput = document.getElementById("bairro");
    const cidadeInput = document.getElementById("cidade");
    const ufInput = document.getElementById("uf");
    const cepDisplay = document.getElementById("cepDisplay");

    const selecao = document.getElementById("selecaoEmpresa");
    const formContainer = document.getElementById("formContainer");
    const btnContinuar = document.getElementById("btnContinuar");
    const cards = document.querySelectorAll(".card");

    const selectPlano = document.getElementById("planos");
    const selectVendedor = document.getElementById("vendedor");

    const containerVoltar = document.getElementById("containerVoltar");
    const btnVoltar = document.querySelector(".btn-voltar");

    // ================= UTIL =================

    function aplicarTema(empresa) {

        const temas = {
            amazonet: {
                logo: "assets/img/amazonet-logo.png",
                left: "assets/img/bg_amazonet_left.png",
                right: "assets/img/bg_amazonet_right.png",
                primaria: "#052654",
                botao: "#05853a"
            },
            mania: {
                logo: "assets/img/mania_semfundo.png",
                left: "assets/img/bg_mania_left.png",
                right: "assets/img/bg_mania_right.png",
                primaria: "#155ee4",
                botao: "#19d6a1"
            }
        };

        const tema = temas[empresa];
        if (!tema) return;

        // 🔥 PEGAR ELEMENTOS AQUI DENTRO
        const logo = document.getElementById("logoEmpresa");
        const mascoteEsquerda = document.getElementById("mascoteEsquerda");
        const mascoteDireita = document.getElementById("mascoteDireita");

        if (logo) logo.src = tema.logo;
        if (mascoteEsquerda) mascoteEsquerda.src = tema.left;
        if (mascoteDireita) mascoteDireita.src = tema.right;

        document.documentElement.style.setProperty("--cor-primaria", tema.primaria);
        document.documentElement.style.setProperty("--cor-botao", tema.botao);
    }
    // ================= POPULAR UF =================
    const ufRgSelect = document.getElementById("uf_rg");

    const estados = [
        "AC", "AL", "AP", "AM", "BA", "CE", "DF", "ES", "GO", "MA",
        "MT", "MS", "MG", "PA", "PB", "PR", "PE", "PI", "RJ", "RN",
        "RS", "RO", "RR", "SC", "SP", "SE", "TO"
    ];

    if (ufRgSelect) {
        ufRgSelect.innerHTML = "";

        const defaultOption = document.createElement("option");
        defaultOption.value = "";
        defaultOption.textContent = "Selecione";
        ufRgSelect.appendChild(defaultOption);

        estados.forEach(uf => {
            const option = document.createElement("option");
            option.value = uf;
            option.textContent = uf;
            ufRgSelect.appendChild(option);
        });
    }

    // ================= MÁSCARA CPF =================
    const cpfInput = document.getElementById("cpf");
    cpfInput.addEventListener("input", () => {
        let value = cpfInput.value.replace(/\D/g, "").slice(0, 11);
        value = value.replace(/(\d{3})(\d)/, "$1.$2")
            .replace(/(\d{3})(\d)/, "$1.$2")
            .replace(/(\d{3})(\d{1,2})$/, "$1-$2");
        cpfInput.value = value;
    });

    // ================= MÁSCARA TELEFONE =================
    const tel1 = document.getElementById("tel1");
    const tel2 = document.getElementById("tel2");

    function aplicarMascaraTelefone(input) {
        if (!input) return;
        input.addEventListener("input", () => {
            let value = input.value.replace(/\D/g, "").slice(0, 11);
            if (value.length > 10) value = value.replace(/(\d{2})(\d{5})(\d{1,4})/, "($1) $2-$3");
            else value = value.replace(/(\d{2})(\d{4})(\d{1,4})/, "($1) $2-$3");
            input.value = value;
        });
    }
    aplicarMascaraTelefone(tel1);
    aplicarMascaraTelefone(tel2);

    // ================= MÁSCARA RG =================
    const rgInput = document.getElementById("rg");
    rgInput.addEventListener("input", () => {
        rgInput.value = rgInput.value.replace(/\D/g, "").slice(0, 9);
    });

    async function apiFetch(url, options = {}) {
        const response = await fetch(url, options);

        if (!response.ok) {
            throw new Error(`Erro HTTP ${response.status}`);
        }

        const json = await response.json();

        if (!json.success) {
            throw new Error(json.error || "Erro na requisição.");
        }

        return json.data;
    }

    function showToast(message, type = "success") {
        const toast = document.getElementById("toast");

        toast.className = `toast ${type}`;
        toast.innerText = message;
        toast.classList.remove("hidden");

        setTimeout(() => toast.classList.add("show"), 50);
        setTimeout(() => {
            toast.classList.remove("show");
            setTimeout(() => toast.classList.add("hidden"), 400);
        }, 4000);
    }

    function irParaStep(id) {
        document.querySelectorAll(".step").forEach(s => s.classList.add("hidden"));
        document.getElementById(id).classList.remove("hidden");
    }

    // ================= EMPRESA =================

    cards.forEach(card => {
        card.addEventListener("click", async () => {

            cards.forEach(c => c.classList.remove("ativo"));
            card.classList.add("ativo");

            empresaSelecionada = card.dataset.empresa.toLowerCase().trim();

            aplicarTema(empresaSelecionada); // 🔥 ADICIONE ISSO AQUI

            btnContinuar.disabled = false;

            try {
                const data = await apiFetch(
                    `api.php?acao=vendedores&empresa=${empresaSelecionada}`
                );

                vendedores = data.vendedores || data; // 🔥 CORREÇÃO IMPORTANTE (você não estava usando o retorno!)


                vendedores = vendedores.filter(v => {
                    if (!v.name) return false;

                    const nome = v.name.trim().toUpperCase();

                    return nome.includes("_TEC_") || nome.includes("_AUTO_");
                });

                popularVendedores(vendedores);

            } catch (err) {
                console.error(err);
                showToast("Erro ao carregar vendedores.", "error");
            }
        });
    });

    btnContinuar.addEventListener("click", () => {
        if (!empresaSelecionada) return;
        selecao.classList.add("hidden");
        formContainer.classList.remove("hidden");
        irParaStep("stepCep");
    });

    function popularVendedores(lista) {
        selectVendedor.innerHTML = '<option value="">Selecione o vendedor</option>';
        lista.forEach(v => {
            const opt = document.createElement("option");
            opt.value = v.id;
            opt.textContent = v.name;
            selectVendedor.appendChild(opt);
        });
    }

    function popularPlanos(lista) {
        selectPlano.innerHTML = '<option value="">Selecione o plano</option>';
        lista.forEach(s => {
            const opt = document.createElement("option");
            opt.value = s.id_servico;
            opt.dataset.valor = s.valor;
            opt.textContent = `${s.descricao} - R$ ${s.valor}`;
            selectPlano.appendChild(opt);
        });
    }

    // ================= CEP =================

    cepInput.addEventListener("input", () => {
        let v = cepInput.value.replace(/\D/g, "");
        if (v.length > 5) v = v.slice(0, 5) + "-" + v.slice(5, 8);
        cepInput.value = v;
    });

    btnBuscarCep.addEventListener("click", async () => {

        let cep = cepInput.value.replace(/\D/g, "");

        if (cep.length !== 8) {
            showToast("Digite um CEP válido.", "warning");
            return;
        }

        loaderCep.classList.remove("hidden");

        try {

            let data;

            if (cepCache[cep]) {
                data = cepCache[cep];
            } else {
                const res = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
                if (!res.ok) throw new Error();
                data = await res.json();
                cepCache[cep] = data;
            }

            if (data.erro) {
                showToast("CEP não encontrado.", "error");
                return;
            }

            preencherEndereco(data);

            const servData = await apiFetch(
                `api.php?acao=servicos&empresa=${empresaSelecionada}&cep=${cep}`
            );

            servicos = servData.servicos || [];

            if (servicos.length === 0) {
                selectPlano.innerHTML = '<option>Nenhum plano disponível</option>';
                selectPlano.disabled = true;
                containerVoltar.classList.remove("hidden");
                showToast("Sem cobertura nesse CEP.", "warning");
                return;
            }

            popularPlanos(servicos);
            selectPlano.disabled = false;
            containerVoltar.classList.add("hidden");

            irParaStep("stepForm");
            showToast("CEP encontrado!", "success");

        } catch (err) {
            console.error(err);
            showToast("Erro ao consultar CEP.", "error");
        } finally {
            loaderCep.classList.add("hidden");
        }
    });

    function preencherEndereco(data) {
        ruaInput.value = data.logradouro || "";
        bairroInput.value = data.bairro || "";
        cidadeInput.value = data.localidade || "";
        ufInput.value = data.uf || "";
        cepDisplay.value = data.cep || "";
    }

    // ================= SUBMIT =================

    // ================= FUNÇÃO PARA CRIAR PROSPECTO =================
    if (!form) {
        console.error("Formulário não encontrado!");
        return;
    }

    form.addEventListener("submit", async function (e) {
        e.preventDefault();
        e.stopPropagation();

        if (!empresaSelecionada) {
            showToast("Selecione uma empresa antes de enviar.", "warning");
            return;
        }

        if (!selectPlano.value) {
            showToast("Selecione um plano antes de enviar.", "warning");
            return;
        }


        const bloqueio = localStorage.getItem("bloqueioProspecto");
        if (bloqueio && Date.now() < parseInt(bloqueio)) {
            showToast("Aguarde alguns minutos antes de enviar novo cadastro.", "warning");
            return;
        }




        const dados = {
            nome_razaosocial: form.nome.value,
            cpf_cnpj: form.cpf.value.replace(/\D/g, ""),
            data_nascimento: form.data_nascimento.value,
            email: form.email.value,
            rg: document.getElementById("rg").value,
            rg_emissor: document.getElementById("orgao").value,
            rg_uf: document.getElementById("uf_rg").value,

            telefone: tel1.value.replace(/\D/g, ""),
            telefone_secundario: tel2?.value.replace(/\D/g, "") || "",

            // 🔥 ENDEREÇO
            cep: cepDisplay.value.replace(/\D/g, ""),
            endereco: ruaInput.value,
            numero: form.numero.value,
            bairro: bairroInput.value,
            cidade: cidadeInput.value,
            estado: ufInput.value,

            // 🔥 PLANO
            servico: {
                id_servico: Number(selectPlano.value),
                valor: Number(selectPlano.selectedOptions[0]?.dataset.valor)
            },

            // 🔥 VENDEDOR
            id_vendedor: parseInt(selectVendedor.value),

            observacao: form.observacoes.value,

            tipo_pessoa: "F",
            nacionalidade: "brasileiro"
        };

        try {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerText = "Enviando...";
            }

            const formData = new FormData(form);


            const response = await fetch(
                `api.php?acao=createProspect&empresa=${empresaSelecionada}`,
                {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(dados)
                }
            );
            console.log("JSON ENVIADO:", JSON.stringify(dados));

            const result = await response.json();

            if (result.success) {
                showToast("Enviado com sucesso!", "success");
                form.reset();
            } else {
                showToast(result.error || "Erro ao enviar.", "error");
            }

        } catch (error) {
            console.error(error);
            showToast("Erro ao conectar com servidor.", "error");
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.innerText = "ENVIAR FORMULÁRIO";
            }
        }
    });

    // ================= VOLTAR =================

    if (btnVoltar) {
        btnVoltar.addEventListener("click", () => {
            empresaSelecionada = null;
            cards.forEach(c => c.classList.remove("ativo"));
            form.reset();
            selectPlano.innerHTML = '<option>Selecione o plano</option>';
            selectPlano.disabled = true;
            formContainer.classList.add("hidden");
            selecao.classList.remove("hidden");
            showToast("Escolha uma empresa.", "success");
        });
    }

});