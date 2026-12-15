=== Mapa de Igrejas ===
Contributors: Josué Santos
Tags: igreja, mapa, missas, católico, paróquia
Requires at least: 5.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

![WordPress Plugin](https://img.shields.io/badge/WordPress-Mapa%20de%20Comunidades-21759B?logo=wordpress&logoColor=white)
![License](https://img.shields.io/badge/License-GPLv2-blue.svg)

Plugin que cadastra igrejas e exibe um mapa interativo com seus endereços, horários de Missa e redes sociais.

== Description ==

O **Mapa de Igrejas** permite cadastrar informações de igrejas (nome, endereço, latitude/longitude, horários de Missa e redes sociais) diretamente no WordPress.
Esses dados são exibidos em um mapa interativo baseado no [Leaflet](https://leafletjs.com/), integrado ao OpenStreetMap.

== Shortcodes ==

[mapa_igrejas] exibe o mapa. [cta_missas_natal] exibe o botão "Missas de Natal e Fim de Ano", que filtra as missas de 24, 25 e 31 de dezembro e 1º de janeiro e abre a aba Lista. Quando houver missas cadastradas em 1º de janeiro, essa data também aparece como opção do filtro. Quando o mapa estiver em outra página, personalize o destino com [cta_missas_natal url_mapa="/minha-pagina-do-mapa/"].

O mapa inclui o botão **Exportar CSV**, que exporta os locais filtrados com endereço, atividade e horário.

== Credits ==

Inspirado no projeto [Católico Cristão](https://catolicocristao.github.io/).
Desenvolvido com [Leaflet](https://leafletjs.com/) e [OpenStreetMap](https://www.openstreetmap.org/).


== Changelog ==

= 1.0.1 =
* Endereço da single com link para Google Maps em nova aba e sem coordenadas no card de informações rápidas.
* Compartilhamento com cores dedicadas: WhatsApp (verde) e Facebook (azul).
* Contatos da single e do painel de detalhes do mapa como links clicáveis em nova aba.
* Minha Conta com botão "Ver detalhes" para locais cadastrados/observados e em observação de alterações.
* Agrupamento de pinos próximos com Leaflet.markercluster.
* Priorização de Capela e Igreja Matriz no topo do tipo de local no cadastro.
* Tipos de contato com inicial maiúscula no formulário.
