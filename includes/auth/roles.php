<?php

function cc_register_agente_mapa_role() {
    add_role(
        CC_ROLE_AGENTE_MAPA,
        __('Agente do Mapa', 'cadastro-comunidades'),
        get_role('editor')->capabilities
    );
}

function cc_register_gestor_locais_role() {
    $editor = get_role('editor');
    $capabilities = $editor ? $editor->capabilities : [];
    $capabilities[CC_CAP_GESTOR_LOCAIS] = true;

    add_role(
        CC_ROLE_GESTOR_LOCAIS,
        __('Gestor de Locais', 'cadastro-comunidades'),
        $capabilities
    );
}

function cc_register_map_roles() {
    cc_register_agente_mapa_role();
    cc_register_gestor_locais_role();
}
add_action('init', 'cc_register_map_roles');

