<?php

// Exibir Mapa
function cc_mapa_shortcode($atts) {

    $atts = shortcode_atts([
        'dominio' => '',
        'url_cadastro' => '/cadastro-comunidade/',
        'filtros' => 'false'
    ], $atts);

    $dominio = esc_url_raw($atts['dominio']);
    $url_cadastro = esc_url_raw($atts['url_cadastro']);
    $exibir_filtros_completos = filter_var($atts['filtros'], FILTER_VALIDATE_BOOLEAN);

    wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');

    // Tailwind (fallback para temas que não carregam utilitários)
    wp_enqueue_script('tailwind-cdn', 'https://cdn.tailwindcss.com', [], null);

    // CSS de fallback para garantir layout e altura do mapa sem Tailwind
    wp_enqueue_style('cc-mapa-css', CC_URL . 'assets/css/mapa.css', [], filemtime(CC_PATH . 'assets/css/mapa.css'));

    wp_enqueue_style(
        'bootstrap-icons',
        'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
        [],
        '1.11.3'
    );

    wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], null, true);
    wp_enqueue_script('cc-mapa', CC_URL . 'assets/js/mapa.js', ['leaflet-js'], filemtime(CC_PATH . 'assets/js/mapa.js'), true);

    return cc_render_template('shortcodes/mapa.php', [
        'dominio' => $dominio,
        'url_cadastro' => $url_cadastro,
        'is_user_logged_in' => is_user_logged_in(),
        'exibir_filtros_completos' => $exibir_filtros_completos,
    ]);
}

add_shortcode('mapa_igrejas', 'cc_mapa_shortcode');

/**
 * Renderiza os banners de divulgação dos períodos especiais de missas.
 */
function cc_render_missas_periodo_banner($atts, $config, $shortcode_tag) {
    $atts = shortcode_atts([
        'url_mapa' => home_url('/mapa-comunidades/'),
        'imagem' => '',
        'tipo' => 'banner',
        'subtitulo' => $config['subtitulo'],
        'titulo' => $config['titulo'],
        'descricao' => $config['descricao'],
        'texto' => $config['texto'],
    ], $atts, $shortcode_tag);

    $url_mapa = esc_url_raw($atts['url_mapa']);
    if ($url_mapa === '') {
        return '';
    }

    $imagem = esc_url_raw($atts['imagem']);
    $url_mapa = add_query_arg('cc_filtro', $config['periodo'], $url_mapa) . '#mapa-igrejas';

    wp_enqueue_style(
        'cc-mapa-css',
        CC_URL . 'assets/css/mapa.css',
        [],
        filemtime(CC_PATH . 'assets/css/mapa.css')
    );

    $style = $imagem !== ''
        ? sprintf(' style="--cc-banner-bg-image: url(&quot;%s&quot;);"', esc_attr($imagem))
        : '';

    $classe_variacao = $config['periodo'] === 'ano_novo' ? ' cc-banner-missas--ano-novo' : '';

    // A versão compacta está disponível somente nos CTAs de Natal e Ano Novo.
    $tipo = remove_accents(strtolower(trim($atts['tipo'])));
    if (!empty($config['aceita_botao']) && $tipo === 'botao' && $imagem !== '') {
        return sprintf(
            '<a class="cc-banner-missas cc-banner-missas--botao%1$s" href="%2$s" aria-label="%3$s" data-cc-mapa-filtro="%4$s"%5$s><span class="cc-banner-missas__texto-botao">%6$s</span></a>',
            esc_attr($classe_variacao),
            esc_url($url_mapa),
            esc_attr(wp_strip_all_tags($atts['titulo'])),
            esc_attr($config['periodo']),
            $style,
            esc_html($atts['texto'])
        );
    }

    return sprintf(
        '<section class="cc-banner-missas%9$s" aria-label="%1$s"%2$s>
            <div class="cc-banner-missas__conteudo">
                <p class="cc-banner-missas__subtitulo">%3$s</p>
                <h2 class="cc-banner-missas__titulo">%4$s</h2>
                <p class="cc-banner-missas__descricao">%5$s</p>
                <a class="cc-banner-missas__botao" href="%6$s" data-cc-mapa-filtro="%7$s">%8$s</a>
            </div>
        </section>',
        esc_attr(wp_strip_all_tags($atts['titulo'])),
        $style,
        esc_html($atts['subtitulo']),
        esc_html($atts['titulo']),
        esc_html($atts['descricao']),
        esc_url($url_mapa),
        esc_attr($config['periodo']),
        esc_html($atts['texto']),
        esc_attr($classe_variacao)
    );
}

function cc_missas_natal_cta_shortcode($atts) {
    return cc_render_missas_periodo_banner($atts, [
        'periodo' => 'natal_fim_ano',
        'subtitulo' => 'Celebrações de Natal e Fim de Ano',
        'titulo' => 'Encontre as missas de Natal e Ano Novo',
        'descricao' => 'Confira os horários e locais das missas de 24 e 25 de dezembro e de 31 de dezembro e 1º de janeiro.',
        'texto' => 'Veja a lista de Missas de Natal e Fim de Ano',
    ], 'cta_missas_natal');
}
add_shortcode('cta_missas_natal', 'cc_missas_natal_cta_shortcode');

function cc_missas_periodo_cta_shortcode($atts, $content = null, $tag = '') {
    $configuracoes = [
        'cta_missas_natal_dias' => [
            'periodo' => 'natal',
            'aceita_botao' => true,
            'subtitulo' => 'Celebrações de 24 e 25 de dezembro',
            'titulo' => 'Encontre as missas de Natal',
            'descricao' => 'Confira os horários e locais das missas da Véspera de Natal e do dia de Natal.',
            'texto' => 'Veja a lista de Missas de Natal',
        ],
        'cta_missas_ano_novo' => [
            'periodo' => 'ano_novo',
            'aceita_botao' => true,
            'subtitulo' => 'Celebrações de 31 de dezembro e 1º de janeiro',
            'titulo' => 'Encontre as missas de Ano Novo',
            'descricao' => 'Confira os horários e locais das missas da Véspera de Ano Novo e do dia de Ano Novo.',
            'texto' => 'Veja a lista de Missas de Ano Novo',
        ],
    ];

    if (!isset($configuracoes[$tag])) {
        return '';
    }

    return cc_render_missas_periodo_banner($atts, $configuracoes[$tag], $tag);
}

add_shortcode('cta_missas_natal_dias', 'cc_missas_periodo_cta_shortcode');
add_shortcode('cta_missas_ano_novo', 'cc_missas_periodo_cta_shortcode');
