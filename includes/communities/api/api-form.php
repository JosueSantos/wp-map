<?php

add_action('rest_api_init', function () {

    register_rest_route('mapa/v1', '/comunidade', [
        'methods'  => 'POST',
        'callback' => 'cc_api_cadastrar_comunidade',
        'permission_callback' => function () {
            return is_user_logged_in();
        }
    ]);

    register_rest_route('mapa/v1', '/comunidade/(?P<id>\d+)', [
        'methods'  => 'GET',
        'callback' => 'cc_api_obter_comunidade_para_edicao',
        'permission_callback' => function () {
            return is_user_logged_in();
        }
    ]);

    register_rest_route('mapa/v1', '/comunidade/(?P<id>\d+)/rascunho', [
        'methods'  => 'POST',
        'callback' => 'cc_api_salvar_comunidade_como_rascunho',
        'permission_callback' => function ($request) {
            if (!is_user_logged_in()) {
                return new WP_Error('nao_autorizado', 'Login necessário', ['status' => 401]);
            }

            if (!cc_user_can_manage_locations()) {
                return new WP_Error('permissao_negada', 'Você não tem permissão para arquivar locais.', ['status' => 403]);
            }

            $post = get_post((int) $request['id']);
            if (!$post || $post->post_type !== 'comunidade') {
                return new WP_Error('comunidade_nao_encontrada', 'Comunidade não encontrada.', ['status' => 404]);
            }

            if (!current_user_can('edit_post', $post->ID)) {
                return new WP_Error('permissao_negada', 'Você não tem permissão para editar este local.', ['status' => 403]);
            }

            return true;
        },
    ]);

});

function cc_api_obter_dados_gestao_comunidade($post) {
    global $wpdb;

    $criador = get_userdata((int) $post->post_author);
    $table = $wpdb->prefix . 'mapa_alteracoes';
    $historico = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT a.id, a.user_id, a.dados_json, a.created_at, u.display_name AS usuario_nome
            FROM $table a
            LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id
            WHERE a.comunidade_id = %d
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT 6",
            $post->ID
        ),
        ARRAY_A
    );

    if ($wpdb->last_error) {
        return new WP_Error('historico_indisponivel', 'Não foi possível carregar o histórico deste local.', ['status' => 500]);
    }

    $itens_historico = [];
    foreach (array_slice($historico, 0, 5) as $index => $alteracao) {
        $anterior = $historico[$index + 1]['dados_json'] ?? '';
        $mudancas = cc_minha_conta_analisar_alteracao($anterior, $alteracao['dados_json']);

        $itens_historico[] = [
            'usuario' => $alteracao['usuario_nome'] ?: __('Usuário removido', 'cadastro-comunidades'),
            'data' => mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $alteracao['created_at']),
            'mudancas' => array_slice($mudancas, 0, 6),
            'total_mudancas' => count($mudancas),
        ];
    }

    return [
        'criador' => $criador ? $criador->display_name : __('Usuário removido', 'cadastro-comunidades'),
        'criado_em' => mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $post->post_date),
        'status' => $post->post_status,
        'historico' => $itens_historico,
    ];
}

function cc_api_normalizar_dados_comunidade($request) {

    $data = $request->get_json_params();

    if (empty($data)) {
        $data = $request->get_params();
    }

    if (!is_array($data)) {
        $data = [];
    }

    if (isset($data['contatos']) && is_string($data['contatos'])) {
        $contatos = json_decode(wp_unslash($data['contatos']), true);
        $data['contatos'] = is_array($contatos) ? $contatos : [];
    }

    if (isset($data['eventos']) && is_string($data['eventos'])) {
        $eventos = json_decode(wp_unslash($data['eventos']), true);
        $data['eventos'] = is_array($eventos) ? $eventos : [];
    }

    if (isset($data['eventos_removidos']) && is_string($data['eventos_removidos'])) {
        $eventos_removidos = json_decode(wp_unslash($data['eventos_removidos']), true);
        $data['eventos_removidos'] = is_array($eventos_removidos) ? $eventos_removidos : [];
    }

    return $data;
}

function cc_api_validar_tipo_capela($tipo_id, $parent_paroquia) {

    if (empty($tipo_id)) return true;

    $termo = get_term((int) $tipo_id, 'tipo_comunidade');

    if (is_wp_error($termo) || !$termo) return true;

    $is_capela = stripos($termo->name, 'capela') !== false;

    if ($is_capela && empty($parent_paroquia)) {
        return new WP_Error(
            'paroquia_obrigatoria',
            'Para cadastrar uma Capela é obrigatório selecionar a Paróquia responsável.',
            ['status' => 400]
        );
    }

    return true;
}

function cc_api_normalizar_contato($tipo, $valor) {
    $tipo = sanitize_key((string) $tipo);
    $valor = trim((string) $valor);

    if ($tipo === '' || $valor === '') {
        return null;
    }

    if ($tipo === 'email') {
        $email = sanitize_email($valor);
        return is_email($email) ? $email : null;
    }

    if ($tipo === 'telefone' || $tipo === 'whatsapp') {
        $digits = preg_replace('/\D+/', '', $valor);
        return strlen($digits) >= 10 ? $digits : null;
    }

    if (in_array($tipo, ['instagram', 'facebook', 'youtube'], true)) {
        if (preg_match('/^@[a-z0-9._]+$/i', $valor)) {
            return $valor;
        }

        if (filter_var($valor, FILTER_VALIDATE_URL)) {
            return esc_url_raw($valor);
        }

        return null;
    }

    if ($tipo === 'site') {
        if (filter_var($valor, FILTER_VALIDATE_URL)) {
            return esc_url_raw($valor);
        }

        $valor_https = 'https://' . ltrim($valor, '/');
        return filter_var($valor_https, FILTER_VALIDATE_URL) ? esc_url_raw($valor_https) : null;
    }

    return sanitize_text_field($valor);
}

function cc_api_processar_upload_imagem($comunidade_id, $file_params) {

    if (empty($file_params['imagem_comunidade'])) {
        return null;
    }

    $arquivo = $file_params['imagem_comunidade'];

    if (!empty($arquivo['error']) && (int) $arquivo['error'] !== UPLOAD_ERR_OK) {
        return new WP_Error('upload_falhou', 'Falha no upload da imagem.', ['status' => 400]);
    }

    $check = wp_check_filetype_and_ext($arquivo['tmp_name'], $arquivo['name']);
    $extensoes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (empty($check['ext']) || !in_array(strtolower($check['ext']), $extensoes, true)) {
        return new WP_Error('tipo_imagem_invalido', 'Arquivo de imagem inválido.', ['status' => 400]);
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $attachment_id = media_handle_upload('imagem_comunidade', $comunidade_id);

    if (is_wp_error($attachment_id)) {
        return $attachment_id;
    }

    update_post_meta($comunidade_id, 'imagem_id', (int) $attachment_id);
    set_post_thumbnail($comunidade_id, (int) $attachment_id);

    return (int) $attachment_id;
}


function cc_api_formatar_intervalo_horario($horario_inicio, $horario_fim = '') {
    $horario_inicio = sanitize_text_field((string) $horario_inicio);
    $horario_fim = sanitize_text_field((string) $horario_fim);

    if ($horario_inicio === '') {
        return $horario_fim;
    }

    return $horario_fim !== '' ? $horario_inicio . ' às ' . $horario_fim : $horario_inicio;
}

function cc_api_obter_horario_inicio_evento($evento_id) {
    $horario_inicio = get_post_meta($evento_id, 'horario_inicio', true);
    if ($horario_inicio !== '') {
        return $horario_inicio;
    }

    $horario = get_post_meta($evento_id, 'horario', true);
    return preg_match('/^(\d{1,2}:\d{2})/', (string) $horario, $match) ? $match[1] : $horario;
}

function cc_api_obter_comunidade_para_edicao($request) {
    if (!is_user_logged_in()) {
        return new WP_Error('nao_autorizado', 'Login necessário', ['status' => 401]);
    }

    $comunidade_id = (int) $request['id'];
    $post = get_post($comunidade_id);

    if (!$post || $post->post_type !== 'comunidade') {
        return new WP_Error('comunidade_nao_encontrada', 'Comunidade não encontrada.', ['status' => 404]);
    }

    $dados_gestao = cc_user_can_manage_locations()
        ? cc_api_obter_dados_gestao_comunidade($post)
        : null;
    if (is_wp_error($dados_gestao)) {
        return $dados_gestao;
    }

    $tipo_terms = wp_get_post_terms($comunidade_id, 'tipo_comunidade', ['fields' => 'ids']);

    $eventos_query = get_posts([
        'post_type' => 'evento',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'meta_query' => [
            [
                'key' => 'comunidade_id',
                'value' => $comunidade_id,
            ]
        ]
    ]);

    $eventos_agrupados = [];
    foreach ($eventos_query as $evento) {
        $tipo_evento_ids = wp_get_post_terms($evento->ID, 'tipo_evento', ['fields' => 'ids']);
        $tags_evento_ids = wp_get_post_terms($evento->ID, 'tags_evento', ['fields' => 'ids']);

        $titulo_base = get_post_meta($evento->ID, 'titulo_base', true) ?: $evento->post_title;
        $tipo_evento_id = isset($tipo_evento_ids[0]) ? (int) $tipo_evento_ids[0] : null;
        $observacao = get_post_meta($evento->ID, 'observacao', true);
        $tags_ids = array_map('intval', is_array($tags_evento_ids) ? $tags_evento_ids : []);
        sort($tags_ids);
        $chave_grupo = md5(wp_json_encode([
            'titulo_base' => $titulo_base,
            'tipo_evento_id' => $tipo_evento_id,
            'observacao' => $observacao,
            'tags_evento_ids' => $tags_ids,
        ]));

        if (!isset($eventos_agrupados[$chave_grupo])) {
            $eventos_agrupados[$chave_grupo] = [
                'titulo' => $evento->post_title,
                'titulo_base' => $titulo_base,
                'observacao' => $observacao,
                'tipo_evento_id' => $tipo_evento_id,
                'tags_evento_ids' => $tags_ids,
                'ocorrencias' => [],
            ];
        }

        $eventos_agrupados[$chave_grupo]['ocorrencias'][] = [
            'id' => $evento->ID,
            'titulo' => $evento->post_title,
            'titulo_base' => $titulo_base,
            'frequencia' => get_post_meta($evento->ID, 'frequencia', true) ?: 'semanal',
            'dia' => get_post_meta($evento->ID, 'dia_semana', true),
            'dias' => cc_api_get_evento_dias_semana($evento->ID),
            'dia_mes' => get_post_meta($evento->ID, 'dia_mes', true),
            'numero_semana' => get_post_meta($evento->ID, 'numero_semana', true),
            'mes' => get_post_meta($evento->ID, 'mes', true),
            'horario' => get_post_meta($evento->ID, 'horario', true),
            'horario_inicio' => cc_api_obter_horario_inicio_evento($evento->ID),
            'horario_fim' => get_post_meta($evento->ID, 'horario_fim', true),
            'descricao' => get_post_meta($evento->ID, 'descricao', true),
            'observacao' => $observacao,
            'tipo_evento_id' => $tipo_evento_id,
            'tags_evento_ids' => $tags_ids,
        ];
    }

    foreach ($eventos_agrupados as &$evento_agrupado) {
        usort($evento_agrupado['ocorrencias'], function($a, $b) {
            return strcmp((string) ($a['horario'] ?? ''), (string) ($b['horario'] ?? ''));
        });
    }
    unset($evento_agrupado);

    $eventos = array_values($eventos_agrupados);

    $parent_paroquia_id = (int) get_post_meta($comunidade_id, 'parent_paroquia', true);

    return rest_ensure_response([
        'id' => $comunidade_id,
        'nome' => $post->post_title,
        'tipo_id' => isset($tipo_terms[0]) ? (int) $tipo_terms[0] : null,
        'latitude' => get_post_meta($comunidade_id, 'latitude', true),
        'longitude' => get_post_meta($comunidade_id, 'longitude', true),
        'endereco' => get_post_meta($comunidade_id, 'endereco', true),
        'parent_paroquia_id' => $parent_paroquia_id ?: null,
        'parent_paroquia_nome' => $parent_paroquia_id ? get_the_title($parent_paroquia_id) : '',
        'contatos' => get_post_meta($comunidade_id, 'contatos', true) ?: [],
        'eventos' => $eventos,
        'imagem_url' => get_the_post_thumbnail_url($comunidade_id, 'medium') ?: '',
        'gestao_local' => $dados_gestao,
    ]);
}

function cc_api_salvar_comunidade_como_rascunho($request) {
    $comunidade_id = (int) $request['id'];
    $post = get_post($comunidade_id);
    $resultado = wp_update_post([
        'ID' => $comunidade_id,
        'post_status' => 'draft',
    ], true);

    if (is_wp_error($resultado)) {
        return $resultado;
    }

    if (!$resultado) {
        return new WP_Error('rascunho_nao_salvo', 'Não foi possível salvar o local como rascunho.', ['status' => 500]);
    }

    $paroquia_id = (int) get_post_meta($comunidade_id, 'parent_paroquia', true);
    if (false === cc_registrar_alteracao($comunidade_id, $paroquia_id, [
        'acao' => 'rascunho',
        'post_status' => 'draft',
    ])) {
        return new WP_Error(
            'historico_nao_salvo',
            'O local foi salvo como rascunho, mas não foi possível registrar essa ação no histórico.',
            ['status' => 500]
        );
    }

    return rest_ensure_response([
        'status' => 'draft',
        'comunidade_id' => $comunidade_id,
        'nome' => $post->post_title,
    ]);
}


function cc_api_get_evento_dias_semana($evento_id) {
    $dias = get_post_meta($evento_id, 'dias_semana', true);

    if (is_array($dias)) {
        $normalizados = array_values(array_unique(array_filter(array_map('intval', $dias), function($dia) {
            return $dia >= 0 && $dia <= 6;
        })));

        sort($normalizados);
        return $normalizados;
    }

    $dia_unico = get_post_meta($evento_id, 'dia_semana', true);
    if ($dia_unico === '' || $dia_unico === null) {
        return [];
    }

    $dia_unico = (int) $dia_unico;
    return ($dia_unico >= 0 && $dia_unico <= 6) ? [$dia_unico] : [];
}

function cc_api_formatar_frequencia_evento($frequencia, $dias_semana = [], $dia_mes = '', $numero_semana = '', $mes = '') {
    $dia_map = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
    $mes_map = ['1' => 'Janeiro', '2' => 'Fevereiro', '3' => 'Março', '4' => 'Abril', '5' => 'Maio', '6' => 'Junho', '7' => 'Julho', '8' => 'Agosto', '9' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro'];
    $freq = sanitize_key((string) $frequencia);

    if ($freq === 'missa_dominical') return 'Missa Dominical';
    if ($freq === 'missa_natal') return 'Missa de Natal (25/12)';
    if ($freq === 'missa_vespera_natal') return 'Missa de Véspera de Natal (24/12)';
    if ($freq === 'missa_ano_novo') return 'Missa de Ano Novo (31/12)';
    if ($freq === 'mensal') return $dia_mes ? "Mensal (dia {$dia_mes})" : 'Mensal';

    if ($freq === 'numero_semana') {
        $dia_nome = isset($dias_semana[0]) ? ($dia_map[(int) $dias_semana[0]] ?? '') : '';
        return ($numero_semana && $dia_nome) ? "{$numero_semana}ª semana ({$dia_nome})" : 'Por número da semana';
    }

    if ($freq === 'anual') {
        $mes_nome = $mes_map[(string) $mes] ?? '';
        return ($dia_mes && $mes_nome) ? "Anual ({$dia_mes} de {$mes_nome})" : 'Anual';
    }

    if (!empty($dias_semana)) {
        $nomes = [];
        foreach ($dias_semana as $dia_item) {
            $dia_idx = (int) $dia_item;
            if (isset($dia_map[$dia_idx])) {
                $nomes[] = $dia_map[$dia_idx];
            }
        }

        if (!empty($nomes)) {
            return 'Semanal (' . implode(', ', $nomes) . ')';
        }
    }

    return 'Semanal';
}

function cc_api_gerar_titulo_evento_dinamico($titulo_base, $frequencia, $dias_semana = [], $dia_mes = '', $numero_semana = '', $mes = '', $horario = '') {
    $titulo_base_limpo = sanitize_text_field((string) $titulo_base);
    if ($titulo_base_limpo === '') return '';

    $descricao_frequencia = cc_api_formatar_frequencia_evento($frequencia, $dias_semana, $dia_mes, $numero_semana, $mes);
    $horario_limpo = sanitize_text_field((string) $horario);
    $partes = array_filter([$descricao_frequencia, $horario_limpo], function($parte) {
        return trim((string) $parte) !== '';
    });

    return $titulo_base_limpo . (!empty($partes) ? ' | ' . implode(' | ', $partes) : '');
}

function cc_api_salvar_eventos($comunidade_id, $eventos = []) {
    if (empty($eventos) || !is_array($eventos)) {
        return;
    }

    foreach ($eventos as $evt) {
        $titulo_base = sanitize_text_field($evt['titulo_base'] ?? ($evt['titulo'] ?? ''));
        if (empty($titulo_base)) continue;

        $evento_id = !empty($evt['id']) ? (int) $evt['id'] : 0;

        if ($evento_id > 0) {
            $post_existente = get_post($evento_id);
            if (!$post_existente || $post_existente->post_type !== 'evento') {
                continue;
            }

            $evento_comunidade_id = (int) get_post_meta($evento_id, 'comunidade_id', true);
            if ($evento_comunidade_id > 0 && $evento_comunidade_id !== (int) $comunidade_id) {
                continue;
            }

            wp_update_post([
                'ID' => $evento_id,
                'post_title' => $titulo_base,
            ]);
        } else {
            $evento_id = wp_insert_post([
                'post_type'   => 'evento',
                'post_status' => 'publish',
                'post_title'  => $titulo_base,
            ]);

            if (is_wp_error($evento_id)) continue;
        }

        $frequencia_solicitada = sanitize_key($evt['frequencia'] ?? 'semanal');
        $frequencias_especiais_missa = [
            'missa_natal' => 25,
            'missa_vespera_natal' => 24,
            'missa_ano_novo' => 31,
        ];
        $frequencia_titulo = $frequencia_solicitada;
        if (isset($frequencias_especiais_missa[$frequencia_solicitada])) {
            $frequencia = 'anual';
        } else {
            $frequencia = $frequencia_solicitada;
        }

        $frequencias_validas = ['semanal', 'mensal', 'numero_semana', 'anual', 'missa_dominical'];
        if (!in_array($frequencia, $frequencias_validas, true)) {
            $frequencia = 'semanal';
            $frequencia_titulo = $frequencia;
        }

        $dias_semana = [];
        if (isset($evt['dias']) && is_array($evt['dias'])) {
            foreach ($evt['dias'] as $dia_item) {
                if ($dia_item === '' || $dia_item === null) continue;
                $dia_item = (int) $dia_item;
                if ($dia_item >= 0 && $dia_item <= 6) {
                    $dias_semana[] = $dia_item;
                }
            }
        } elseif (isset($evt['dia']) && $evt['dia'] !== '') {
            $dia_item = (int) $evt['dia'];
            if ($dia_item >= 0 && $dia_item <= 6) {
                $dias_semana[] = $dia_item;
            }
        }

        $dias_semana = array_values(array_unique($dias_semana));
        sort($dias_semana);
        if ($frequencia === 'missa_dominical') {
            $dias_semana = [0];
        }
        if (isset($frequencias_especiais_missa[$frequencia_solicitada])) {
            $dias_semana = [];
        }
        $dia_semana = !empty($dias_semana) ? $dias_semana[0] : '';

        $dia_mes = isset($frequencias_especiais_missa[$frequencia_solicitada])
            ? $frequencias_especiais_missa[$frequencia_solicitada]
            : (isset($evt['dia_mes']) && $evt['dia_mes'] !== '' ? max(1, min(31, (int) $evt['dia_mes'])) : '');
        $numero_semana = isset($frequencias_especiais_missa[$frequencia_solicitada])
            ? ''
            : (isset($evt['numero_semana']) && $evt['numero_semana'] !== '' ? max(1, min(5, (int) $evt['numero_semana'])) : '');
        $mes = isset($frequencias_especiais_missa[$frequencia_solicitada])
            ? 12
            : (isset($evt['mes']) && $evt['mes'] !== '' ? max(1, min(12, (int) $evt['mes'])) : '');
        $horario_legado = sanitize_text_field($evt['horario'] ?? '');
        $horario_inicio = sanitize_text_field($evt['horario_inicio'] ?? '');
        $horario_fim = sanitize_text_field($evt['horario_fim'] ?? '');
        if ($horario_inicio === '' && $horario_legado !== '') {
            $partes_horario = preg_split('/\s+-\s+/', $horario_legado, 2);
            $horario_inicio = sanitize_text_field($partes_horario[0] ?? '');
            if ($horario_fim === '' && isset($partes_horario[1])) {
                $horario_fim = sanitize_text_field($partes_horario[1]);
            }
        }
        $horario = cc_api_formatar_intervalo_horario($horario_inicio, $horario_fim);
        $titulo_evento = cc_api_gerar_titulo_evento_dinamico($titulo_base, $frequencia_titulo, $dias_semana, $dia_mes, $numero_semana, $mes, $horario);

        update_post_meta($evento_id, 'comunidade_id', $comunidade_id);
        update_post_meta($evento_id, 'frequencia', $frequencia);
        update_post_meta($evento_id, 'titulo_base', $titulo_base);
        if ($dia_semana === '') {
            delete_post_meta($evento_id, 'dia_semana');
            delete_post_meta($evento_id, 'dias_semana');
        } else {
            update_post_meta($evento_id, 'dia_semana', $dia_semana);
            update_post_meta($evento_id, 'dias_semana', $dias_semana);
        }

        if ($dia_mes === '') {
            delete_post_meta($evento_id, 'dia_mes');
        } else {
            update_post_meta($evento_id, 'dia_mes', $dia_mes);
        }

        if ($numero_semana === '') {
            delete_post_meta($evento_id, 'numero_semana');
        } else {
            update_post_meta($evento_id, 'numero_semana', $numero_semana);
        }

        if ($mes === '') {
            delete_post_meta($evento_id, 'mes');
        } else {
            update_post_meta($evento_id, 'mes', $mes);
        }
        update_post_meta($evento_id, 'horario_inicio', $horario_inicio);
        update_post_meta($evento_id, 'horario_fim', $horario_fim);
        update_post_meta($evento_id, 'horario', $horario);
        update_post_meta($evento_id, 'descricao', sanitize_textarea_field($evt['descricao'] ?? ''));
        update_post_meta($evento_id, 'observacao', sanitize_textarea_field($evt['observacao'] ?? ''));
        wp_update_post([
            'ID' => $evento_id,
            'post_title' => $titulo_evento ?: $titulo_base,
        ]);

        if (!empty($evt['tipo_evento'])) {
            wp_set_object_terms($evento_id, [(int) $evt['tipo_evento']], 'tipo_evento');
        } else {
            wp_set_object_terms($evento_id, [], 'tipo_evento');
        }

        if (!empty($evt['tags_evento']) && is_array($evt['tags_evento'])) {
            $tags_evento_ids = cc_api_filtrar_tags_evento_por_tipo(
                array_map('intval', $evt['tags_evento']),
                !empty($evt['tipo_evento']) ? (int) $evt['tipo_evento'] : 0
            );

            wp_set_object_terms($evento_id, $tags_evento_ids, 'tags_evento');
        } else {
            wp_set_object_terms($evento_id, [], 'tags_evento');
        }
    }
}

function cc_api_filtrar_tags_evento_por_tipo($tags_ids = [], $tipo_evento_id = 0) {
    if (empty($tags_ids) || !is_array($tags_ids)) {
        return [];
    }

    $tipo_evento_id = (int) $tipo_evento_id;
    $tags_validas = [];

    foreach ($tags_ids as $tag_id) {
        $tag_id = (int) $tag_id;
        if ($tag_id <= 0) continue;

        $exclusivos = get_term_meta($tag_id, 'exclusive_tipo_evento_ids', true);
        $exclusivos = is_array($exclusivos) ? array_map('intval', $exclusivos) : [];

        if (empty($exclusivos) || ($tipo_evento_id > 0 && in_array($tipo_evento_id, $exclusivos, true))) {
            $tags_validas[] = $tag_id;
        }
    }

    return array_values(array_unique($tags_validas));
}

function cc_api_remover_eventos($comunidade_id, $eventos_removidos = []) {
    if (empty($eventos_removidos) || !is_array($eventos_removidos)) {
        return;
    }

    foreach ($eventos_removidos as $evento_id) {
        $evento_id = (int) $evento_id;
        if ($evento_id <= 0) continue;

        $evento_comunidade_id = (int) get_post_meta($evento_id, 'comunidade_id', true);
        if ($evento_comunidade_id !== (int) $comunidade_id) continue;

        wp_delete_post($evento_id, true);
    }
}

function cc_api_cadastrar_comunidade($request) {
    if (!is_user_logged_in()) {
        return new WP_Error('nao_autorizado', 'Login necessário', ['status' => 401]);
    }

    $data = cc_api_normalizar_dados_comunidade($request);

    if (empty($data)) {
        return new WP_Error('sem_dados', 'Dados vazios ou inválidos', ['status' => 400]);
    }

    if (empty($data['nome'])) {
        return new WP_Error('nome_obrigatorio', 'Nome do local é obrigatório', ['status' => 400]);
    }

    if (!isset($data['latitude']) || !is_numeric($data['latitude']) || !isset($data['longitude']) || !is_numeric($data['longitude'])) {
        return new WP_Error('coords_invalidas', 'Latitude e longitude obrigatórias', ['status' => 400]);
    }

    $latitude  = (float) $data['latitude'];
    $longitude = (float) $data['longitude'];

    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        return new WP_Error('coords_fora_do_intervalo', 'Latitude/longitude fora do intervalo válido.', ['status' => 400]);
    }

    $validacao_capela = cc_api_validar_tipo_capela($data['tipo'] ?? null, $data['parent_paroquia'] ?? null);
    if (is_wp_error($validacao_capela)) {
        return $validacao_capela;
    }

    $comunidade_id = isset($data['comunidade_id']) ? (int) $data['comunidade_id'] : 0;
    $is_edicao = $comunidade_id > 0;

    if ($is_edicao) {
        $post_existente = get_post($comunidade_id);
        if (!$post_existente || $post_existente->post_type !== 'comunidade') {
            return new WP_Error('comunidade_nao_encontrada', 'Local para edição não encontrado.', ['status' => 404]);
        }

        wp_update_post([
            'ID' => $comunidade_id,
            'post_title' => sanitize_text_field($data['nome'] ?? 'Sem nome'),
        ]);
    } else {
        $comunidade_id = wp_insert_post([
            'post_type'   => 'comunidade',
            'post_status' => 'publish',
            'post_title'  => sanitize_text_field($data['nome'] ?? 'Sem nome'),
            'post_author' => get_current_user_id(),
        ]);

        if (is_wp_error($comunidade_id)) {
            return $comunidade_id;
        }
    }

    if (!empty($data['tipo'])) {
        wp_set_object_terms($comunidade_id, [(int) $data['tipo']], 'tipo_comunidade');
    } else {
        wp_set_object_terms($comunidade_id, [], 'tipo_comunidade');
    }

    update_post_meta($comunidade_id, 'latitude', $latitude);
    update_post_meta($comunidade_id, 'longitude', $longitude);
    update_post_meta($comunidade_id, 'endereco', sanitize_text_field($data['endereco'] ?? ''));

    if (!empty($data['parent_paroquia'])) {
        update_post_meta($comunidade_id, 'parent_paroquia', intval($data['parent_paroquia']));
    } else {
        delete_post_meta($comunidade_id, 'parent_paroquia');
    }

    $contatos_limpos = [];
    if (isset($data['contatos']) && is_array($data['contatos'])) {
        foreach ($data['contatos'] as $c) {
            if (empty($c['tipo']) || empty($c['valor'])) continue;

            $tipo = sanitize_key($c['tipo']);
            $valor_normalizado = cc_api_normalizar_contato($tipo, $c['valor']);
            if ($valor_normalizado === null) {
                return new WP_Error('contato_invalido', 'Um ou mais contatos possuem formato inválido para o tipo selecionado.', ['status' => 400]);
            }

            $contato_limpo = [
                'tipo'  => $tipo,
                'valor' => $valor_normalizado
            ];

            if (!in_array($contato_limpo, $contatos_limpos, true)) {
                $contatos_limpos[] = $contato_limpo;
            }
        }
    }

    update_post_meta($comunidade_id, 'contatos', $contatos_limpos);

    cc_api_salvar_eventos($comunidade_id, $data['eventos'] ?? []);
    cc_api_remover_eventos($comunidade_id, $data['eventos_removidos'] ?? []);

    $remover_imagem = !empty($data['remover_imagem']) && in_array((string) $data['remover_imagem'], ['1', 'true', 'on'], true);
    if ($remover_imagem) {
        delete_post_thumbnail($comunidade_id);
        delete_post_meta($comunidade_id, 'imagem_id');
    }

    $dados_alteracao = $data;
    $dados_alteracao['acao'] = $is_edicao ? 'edicao' : 'criacao';
    cc_registrar_alteracao(
        $comunidade_id,
        $data['parent_paroquia'] ?? null,
        $dados_alteracao
    );

    $imagem_id = cc_api_processar_upload_imagem($comunidade_id, $request->get_file_params());

    if (is_wp_error($imagem_id)) {
        return $imagem_id;
    }

    return rest_ensure_response([
        'status' => 'ok',
        'comunidade_id' => $comunidade_id,
        'imagem_id' => $imagem_id,
        'modo' => $is_edicao ? 'edicao' : 'criacao',
        'permalink' => get_permalink($comunidade_id)
    ]);
}

add_action('rest_api_init', function () {

    register_rest_route('mapa/v1', '/alteracoes', [
        'methods'  => 'GET',
        'callback' => 'cc_api_listar_alteracoes',
        'permission_callback' => function () {
            return is_user_logged_in();
        }
    ]);

});

function cc_api_listar_alteracoes($request = null) {
    global $wpdb;

    if (!is_user_logged_in()) {
        return new WP_Error('nao_autorizado', 'Login necessário', ['status' => 401]);
    }

    $user_id = get_current_user_id();
    $is_gestor = cc_user_can_manage_locations();
    $paroquia_id = (int) get_user_meta($user_id, 'cc_paroquia_id', true);
    $observadas_ids = function_exists('cc_listar_comunidades_observadas_ids')
        ? cc_listar_comunidades_observadas_ids($user_id)
        : [];

    $comunidade_filter = $request ? absint($request->get_param('comunidade_id')) : 0;
    $data_inicio = $request ? sanitize_text_field($request->get_param('data_inicio')) : '';
    $data_fim = $request ? sanitize_text_field($request->get_param('data_fim')) : '';

    $table = $wpdb->prefix . 'mapa_alteracoes';

    $query = "
        SELECT
            a.id,
            a.comunidade_id,
            p.post_title as comunidade_nome,
            u.display_name as usuario_nome,
            a.created_at
        FROM $table a
        LEFT JOIN {$wpdb->posts} p ON p.ID = a.comunidade_id
        LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id
        WHERE 1=1
    ";

    $params = [];

    if (!$is_gestor) {
        $conds = ['a.user_id = %d'];
        $params[] = $user_id;

        if ($paroquia_id > 0) {
            $conds[] = 'a.paroquia_id = %d';
            $params[] = $paroquia_id;
            $conds[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = a.comunidade_id AND pm.meta_key = %s AND pm.meta_value = %d)";
            $params[] = 'parent_paroquia';
            $params[] = $paroquia_id;
        }

        if (!empty($observadas_ids)) {
            $in = implode(',', array_fill(0, count($observadas_ids), '%d'));
            $conds[] = "a.comunidade_id IN ($in)";
            $params = array_merge($params, $observadas_ids);
        }

        $query .= ' AND (' . implode(' OR ', $conds) . ')';
    }

    if ($comunidade_filter > 0) {
        $query .= ' AND a.comunidade_id = %d';
        $params[] = $comunidade_filter;
    }

    if (!empty($data_inicio)) {
        $query .= ' AND DATE(a.created_at) >= %s';
        $params[] = $data_inicio;
    }

    if (!empty($data_fim)) {
        $query .= ' AND DATE(a.created_at) <= %s';
        $params[] = $data_fim;
    }

    $query .= ' ORDER BY a.created_at DESC LIMIT 200';

    if (!empty($params)) {
        $resultados = $wpdb->get_results($wpdb->prepare($query, ...$params));
    } else {
        $resultados = $wpdb->get_results($query);
    }

    return rest_ensure_response($resultados);
}
