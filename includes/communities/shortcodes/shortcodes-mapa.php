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

function cc_missas_natal_cta_shortcode($atts) {
    $atts = shortcode_atts([
        'url_mapa' => home_url('/mapa-comunidades/'),
        'texto' => 'Missas de Natal e Fim de Ano',
    ], $atts, 'cta_missas_natal');

    $url_mapa = esc_url_raw($atts['url_mapa']);
    if ($url_mapa === '') {
        return '';
    }

    wp_enqueue_style('cc-mapa-css', CC_URL . 'assets/css/mapa.css', [], filemtime(CC_PATH . 'assets/css/mapa.css'));

    $url_mapa = add_query_arg('cc_filtro', 'natal_fim_ano', $url_mapa) . '#mapa-igrejas';

    return sprintf(
        '<a class="cc-cta-missas-natal" href="%1$s" data-cc-mapa-filtro="natal_fim_ano">%2$s</a>',
        esc_url($url_mapa),
        esc_html($atts['texto'])
    );
}

add_shortcode('cta_missas_natal', 'cc_missas_natal_cta_shortcode');


function cc_missas_periodo_cta_shortcode($atts, $content = null, $tag = '') {
    $configuracoes = [
        'cta_missas_natal_dias' => [
            'periodo' => 'natal',
            'texto' => 'Missas de Natal',
        ],
        'cta_missas_ano_novo' => [
            'periodo' => 'ano_novo',
            'texto' => 'Missas de Ano Novo',
        ],
    ];

    if (!isset($configuracoes[$tag])) {
        return '';
    }

    $config = $configuracoes[$tag];
    $atts = shortcode_atts([
        'url_mapa' => home_url('/mapa-comunidades/'),
        'texto' => $config['texto'],
    ], $atts, $tag);

    $url_mapa = esc_url_raw($atts['url_mapa']);
    if ($url_mapa === '') {
        return '';
    }

    wp_enqueue_style('cc-mapa-css', CC_URL . 'assets/css/mapa.css', [], filemtime(CC_PATH . 'assets/css/mapa.css'));

    $url_mapa = add_query_arg('cc_filtro', $config['periodo'], $url_mapa) . '#mapa-igrejas';

    return sprintf(
        '<a class="cc-cta-missas-natal" href="%1$s" data-cc-mapa-filtro="%2$s">%3$s</a>',
        esc_url($url_mapa),
        esc_attr($config['periodo']),
        esc_html($atts['texto'])
    );
}

add_shortcode('cta_missas_natal_dias', 'cc_missas_periodo_cta_shortcode');
add_shortcode('cta_missas_ano_novo', 'cc_missas_periodo_cta_shortcode');
