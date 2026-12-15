<div id="mapa-auth-modal" class="hidden fixed inset-0 w-screen h-screen z-[9999] bg-black/70 px-4 py-8 alignfull" style="margin: 0;">
    <div class="mx-auto max-w-xl h-full flex items-center justify-center">
        <div class="w-full bg-white rounded-2xl shadow-2xl p-5 sm:p-8 space-y-3 sm:space-y-4 text-center">
            <h3 class="text-2xl font-bold text-gray-800">Faça login para continuar</h3>
            <p class="text-gray-600">Para criar ou editar locais e atividades, faça login com sua conta. Se ainda não tiver acesso, faça seu cadastro e depois retorne para concluir.</p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center pt-1 sm:pt-2">
                <a id="mapa-login-link" href="#" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white hover:text-white hover:bg-indigo-700 font-semibold transition">Entrar</a>
                <a id="mapa-register-link" href="#" class="px-5 py-2.5 rounded-xl border border-indigo-200 text-indigo-700 font-semibold bg-indigo-50 hover:bg-indigo-100 hover:text-indigo-800 transition">Criar cadastro</a>
            </div>
        </div>
    </div>
</div>

<div id="mapa-sucesso-modal" class="hidden fixed inset-0 w-screen h-screen z-[9999] bg-black/70 px-4 py-8 alignfull" style="margin: 0;">
    <div class="mx-auto max-w-xl h-full flex items-center justify-center">
        <div class="w-full bg-white rounded-2xl shadow-2xl p-5 sm:p-8 space-y-4 text-center">
            <h3 class="text-2xl font-bold text-gray-800">Cadastro salvo com sucesso!</h3>
            <p id="mapa-sucesso-texto" class="text-gray-600">Foi salvo e já está disponível no mapa.</p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
                <button id="mapa-sucesso-novo" type="button" class="px-5 py-2.5 rounded-xl border border-indigo-200 text-indigo-700 font-semibold bg-indigo-50 hover:bg-indigo-100 hover:text-indigo-800 transition">Ver Local Cadastrado</button>
                <button id="mapa-sucesso-mapa" type="button" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white hover:text-white hover:bg-indigo-700 font-semibold transition">Ver Mapa</button>
            </div>
        </div>
    </div>
</div>

<div id="mapa-form-root" class="relative max-w-5xl mx-auto bg-white shadow-xl rounded-2xl p-4 sm:p-6 space-y-5">
    <div id="mapa-loading-edicao" class="hidden absolute inset-0 z-30 bg-white/90 backdrop-blur-[1px] rounded-2xl flex items-center justify-center px-6">
        <div class="flex flex-col items-center gap-3 text-center">
            <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin" aria-hidden="true"></div>
            <p class="text-sm font-medium text-gray-700">Carregando dados do local...</p>
        </div>
    </div>

    <div id="mapa-form-content" class="space-y-5">
    <p id="mapa-user-greeting" class="text-lg text-gray-700 font-medium hidden"></p>
    <section id="mapa-gestao-local" class="hidden rounded-2xl border border-amber-300 bg-amber-50 p-4 sm:p-6 space-y-4" aria-labelledby="mapa-gestao-local-titulo">
        <div>
            <h3 id="mapa-gestao-local-titulo" class="text-lg font-semibold text-amber-950">Gestão do local</h3>
            <p class="text-sm text-amber-900">Informações administrativas e histórico recente.</p>
        </div>
        <dl class="grid gap-2 text-sm text-gray-800 sm:grid-cols-2">
            <div><dt class="font-semibold">Criado por</dt><dd id="mapa-gestao-criador">—</dd></div>
            <div><dt class="font-semibold">Data de criação</dt><dd id="mapa-gestao-criado-em">—</dd></div>
            <div><dt class="font-semibold">Situação</dt><dd id="mapa-gestao-status">—</dd></div>
        </dl>
        <div>
            <h4 class="font-semibold text-gray-800">Últimas 5 alterações</h4>
            <ul id="mapa-gestao-historico" class="mt-2 space-y-2 text-sm text-gray-700"></ul>
        </div>
        <div class="space-y-2">
            <button type="button" id="mapa-salvar-rascunho-btn" class="rounded-xl border border-amber-700 bg-white px-4 py-2.5 font-semibold text-amber-900 hover:bg-amber-100">
                Salvar como Rascunho
            </button>
            <p id="mapa-gestao-feedback" class="hidden text-sm" role="status" aria-live="polite"></p>
        </div>
    </section>
    <div class="sticky top-8 z-20 bg-white/95 backdrop-blur-sm py-3 border-b border-gray-100 rounded-xl px-2 shadow-sm">
        <div class="space-y-2">
            <h2 class="text-2xl font-bold text-gray-800">Cadastrar</h2>
            <p class="text-gray-600 text-base">Fluxo guiado por etapas para facilitar o preenchimento.</p>
        </div>

        <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
            <div id="progresso-cadastro" class="h-full bg-indigo-600 rounded-full transition-all duration-300" style="width: 20%;"></div>
        </div>

        <div id="etapas-cadastro" class="mt-3 hidden md:grid md:grid-cols-5 gap-2 text-sm sm:text-base">
            <button type="button" data-step-nav="1" class="step-nav w-full text-left px-3 py-2 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 font-medium">1. Dados principais</button>
            <button type="button" data-step-nav="2" class="step-nav w-full text-left px-3 py-2 rounded-lg border border-gray-200 bg-white text-gray-500">2. Localização</button>
            <button type="button" data-step-nav="3" class="step-nav w-full text-left px-3 py-2 rounded-lg border border-gray-200 bg-white text-gray-500">3. Contatos</button>
            <button type="button" data-step-nav="4" class="step-nav w-full text-left px-3 py-2 rounded-lg border border-gray-200 bg-white text-gray-500">4. Atividades</button>
            <button type="button" data-step-nav="5" class="step-nav w-full text-left px-3 py-2 rounded-lg border border-gray-200 bg-white text-gray-500">5. Imagem</button>
        </div>
    </div>

    <section id="secao-etapa-1" data-step="1" class="rounded-2xl border border-gray-200 p-4 sm:p-6 space-y-4">
        <h3 class="text-lg font-semibold text-gray-800">1. Dados principais</h3>

        <div class="grid md:grid-cols-2 gap-4 sm:gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700">Nome</label>
                <input type="text" id="nome"
                    class="mt-1 w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm text-base"
                    placeholder="Ex.: Comunidade São José">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Tipo do Local</label>
                <select id="tipo"
                    class="mt-1 w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm text-base bg-white">
                    <option value="">carregando informações aguarde</option>
                </select>
            </div>

            <div id="campo-paroquia" class="hidden md:col-span-2 rounded-xl border border-amber-200 bg-amber-50 p-4">
                <label class="block text-sm font-medium text-amber-900">Igreja Matriz Responsável (obrigatório para Capela)</label>
                <input type="text" id="busca-paroquia"
                    placeholder="Digite para buscar a paróquia..."
                    class="mt-1 w-full rounded-xl border-2 border-amber-300 bg-white px-3 py-2 focus:ring-2 focus:ring-amber-500 text-base">
                <input type="hidden" id="parent_paroquia">
                <div id="resultado-paroquias" class="bg-white border rounded-xl mt-2 hidden"></div>
                <p class="mt-2 text-sm sm:text-base text-amber-900 leading-relaxed">
                    Se a paróquia não existir, cadastre primeiro a igreja matriz antes de seguir com o cadastro da capela.
                </p>
            </div>
        </div>
    </section>

    <section id="secao-etapa-2" data-step="2" class="rounded-2xl border border-gray-200 p-4 sm:p-6 space-y-4">
        <h3 class="text-lg font-semibold text-gray-800">2. Localização</h3>

        <div class="grid md:grid-cols-2 gap-4 sm:gap-6">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">Endereço</label>
                <div class="mt-1 flex flex-col sm:flex-row gap-2">
                    <input type="text" id="endereco"
                        class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm text-base"
                        placeholder="Digite o endereço e busque no mapa">
                    <button type="button" id="buscar-endereco-mapa"
                        class="px-5 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl text-base font-medium whitespace-nowrap transition">
                        Buscar no mapa
                    </button>
                </div>
                <div id="mapa-ajuste-msg" class="mt-3 hidden">
                    <p class="text-base text-gray-700">Esta certo a marcação no mapa? Clique para ajustar</p>
                    <button type="button" id="mapa-usar-localizacao-atual"
                        class="mt-2 px-4 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-sm font-medium transition">
                        Utilize minha localização atual
                    </button>
                </div>
                <p id="mapa-endereco-erro" class="mt-3 text-base font-medium text-red-700 hidden"></p>
                <div id="mapa-cadastro" class="mt-3 rounded-xl border" style="height: 320px; z-index: 1;"></div>
            </div>

            <div class="hidden">
                <label class="block text-sm font-medium text-gray-700">Latitude</label>
                <input type="number" step="any" id="latitude"
                    class="mt-1 w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm text-base">
            </div>

            <div class="hidden">
                <label class="block text-sm font-medium text-gray-700">Longitude</label>
                <input type="number" step="any" id="longitude"
                    class="mt-1 w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm text-base">
            </div>
        </div>
    </section>

    <section id="secao-etapa-3" data-step="3" class="rounded-2xl border border-gray-200 p-4 sm:p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">3. Contatos</h3>
        <div id="contatos-container" class="space-y-3 mt-3"></div>

        <button type="button"
            onclick="mapaAdicionarContato()"
            class="mt-3 w-full sm:w-auto px-5 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl text-base font-medium transition">
            + Adicionar contato
        </button>
    </section>

    <section id="secao-etapa-4" data-step="4" class="rounded-2xl border border-gray-200 p-4 sm:p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">4. Atividades</h3>
        <div id="atividades-root" class="space-y-4">
            <p class="text-sm text-gray-600">Cadastre Missas Confissões Adoração ao Santíssimo ou Ações Caritativas.</p>

            <div class="atividade-grupo rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3" data-grupo="missa">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h4 class="text-base font-semibold text-gray-800">Missas</h4>
                    <button type="button" class="atividade-add-btn w-full sm:w-auto px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition" data-grupo-add="missa">+ Adicionar Missa</button>
                </div>
                <div id="atividades-lista-missa" class="space-y-3"></div>
                <p id="atividades-vazio-missa" class="text-sm text-gray-500 rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2">Nenhuma missa cadastrada.</p>
            </div>

            <div class="atividade-grupo rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3" data-grupo="confissao">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h4 class="text-base font-semibold text-gray-800">Confissões</h4>
                    <button type="button" class="atividade-add-btn w-full sm:w-auto px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition" data-grupo-add="confissao">+ Adicionar Confissão</button>
                </div>
                <div id="atividades-lista-confissao" class="space-y-3"></div>
                <p id="atividades-vazio-confissao" class="text-sm text-gray-500 rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2">Nenhuma confissão cadastrada.</p>
            </div>

            <div class="atividade-grupo rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3" data-grupo="adoracao_santissimo">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h4 class="text-base font-semibold text-gray-800">Adoração ao Santíssimo</h4>
                    <button type="button" class="atividade-add-btn w-full sm:w-auto px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition" data-grupo-add="adoracao_santissimo">+ Adicionar Adoração</button>
                </div>
                <div id="atividades-lista-adoracao_santissimo" class="space-y-3"></div>
                <p id="atividades-vazio-adoracao_santissimo" class="text-sm text-gray-500 rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2">Nenhuma adoração cadastrada.</p>
            </div>

            <div class="atividade-grupo rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3" data-grupo="acao_caritativa">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h4 class="text-base font-semibold text-gray-800">Ações Caritativas</h4>
                    <button type="button" class="atividade-add-btn w-full sm:w-auto px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition" data-grupo-add="acao_caritativa">+ Adicionar Ação</button>
                </div>
                <div id="atividades-lista-acao_caritativa" class="space-y-3"></div>
                <p id="atividades-vazio-acao_caritativa" class="text-sm text-gray-500 rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2">Nenhuma ação caritativa cadastrada.</p>
            </div>
        </div>
    </section>

    <div id="atividade-wizard-modal" class="hidden fixed inset-0 z-[10000] bg-black/70 px-4 py-6 sm:py-10" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="wizard-titulo">
        <div class="mx-auto h-full w-full max-w-3xl flex items-center justify-center">
            <div class="wizard-shell w-full max-h-full overflow-hidden rounded-2xl bg-white shadow-2xl flex flex-col">
                <div class="border-b border-gray-200 px-4 sm:px-6 py-4">
                    <div class="flex items-center justify-between gap-2">
                        <h4 id="wizard-titulo" class="text-lg sm:text-xl font-semibold text-gray-800">Nova atividade</h4>
                        <button type="button" id="wizard-close-btn" aria-label="Fechar modal de atividade" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100">
                            Fechar
                        </button>
                    </div>
                    <ol id="wizard-stepper" class="mt-4 grid grid-cols-3 gap-2 text-xs sm:text-sm"></ol>
                </div>

                <div class="flex-1 overflow-auto p-4 sm:p-6 space-y-4">
                    <div id="wizard-feedback" class="hidden rounded-lg border px-3 py-2 text-sm"></div>
                    <section data-wizard-step="1" class="wizard-step space-y-4"></section>
                    <section data-wizard-step="2" class="wizard-step hidden space-y-3"></section>
                </div>

                <div class="border-t border-gray-200 p-4 sm:px-6 sm:py-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2">
                    <button type="button" id="wizard-voltar-btn" class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-medium hover:bg-gray-50">Voltar</button>
                    <div class="flex w-full sm:w-auto gap-2">
                        <button type="button" id="wizard-avancar-btn" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Próximo</button>
                        <button type="button" id="wizard-salvar-btn" class="hidden flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Salvar atividade</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section id="secao-imagem" data-step="5" class="rounded-2xl border border-gray-200 p-4 sm:p-6 space-y-3">
        <h3 class="text-lg font-semibold text-gray-800">Imagem do local (opcional)</h3>
        <p class="text-base text-gray-600">Aceita JPG, PNG, WEBP ou GIF. Máximo sugerido: 5MB.</p>
        <input type="file" id="imagem-comunidade" accept="image/jpeg,image/png,image/webp,image/gif"
            class="block w-full rounded-xl border-2 border-gray-200 bg-gray-50 p-2 text-base text-gray-700 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
        <p id="imagem-comunidade-msg" class="text-base hidden"></p>
        <div id="imagem-comunidade-preview-wrap" class="hidden">
            <p class="text-sm text-gray-600">Imagem atual:</p>
            <img id="imagem-comunidade-preview" src="" alt="Imagem atual do local" class="mt-2 w-40 h-40 object-cover rounded-lg border border-gray-200">
            <button type="button" id="imagem-comunidade-remover" class="mt-3 px-4 py-2 rounded-xl border border-red-200 text-red-700 bg-white hover:bg-red-50 text-sm font-medium transition">
                Excluir imagem atual
            </button>
        </div>
    </section>

    <div class="pt-1">
        <div class="pt-4 mt-2 border-t border-gray-200">
            <button id="mapa-submit-btn" onclick="mapaEnviar()"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-xl font-semibold transition shadow-sm">
                Salvar
            </button>
        </div>
    </div>

        <div id="mapa-debug" class="text-base text-gray-600"></div>
    </div>
</div>
