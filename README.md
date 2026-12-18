# WP MAP — Cadastro Colaborativo de Igrejas Católicas

**Contributors:** Josué Santos, Eduardo Moura  
**Tags:** igreja, mapa, missas, católico, paróquia  
**Requires at least:** 5.0  
**Tested up to:** 6.6  
**Requires PHP:** 7.4  
**Stable tag:** 1.0.0  
**License:** GPLv2 or later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html

Plugin WordPress para cadastro de **Comunidades (Paróquias, Capelas, Associações)** e seus **Eventos (Missas, Confissões, etc)** com API pública para alimentar mapas, apps ou outros sites.

---

## Estrutura de Dados

### Post Types

#### Comunidade (`comunidade`)

Representa:
- Paróquia
- Capela
- Associação independente

Cada **Capela pertence a uma paróquia**.

#### Evento (`evento`)

Representa:
- Missa
- Confissão
- Adoração
- Evento Social
- Outros

Cada **Evento pertence a uma Comunidade**.

---

## Campos das Comunidades

| Campo | Tipo | Descrição |
|------|------|-----------|
| latitude | string | Coordenada GPS |
| longitude | string | Coordenada GPS |
| endereco | string | Endereço textual |
| parent_paroquia | integer | ID da Paróquia (se for Capela) |
| contatos | array | Lista dinâmica de contatos/links |
| tipo_comunidade | taxonomy | Paróquia / Capela / Associação |

### Campo `contatos`

Estrutura:

```json
[
  { "tipo": "telefone", "valor": "(85) 99999-9999" },
  { "tipo": "instagram", "valor": "https://instagram.com/paroquia" }
]
```

### Tipos possíveis de contato:
- telefone
- whatsapp
- instagram
- facebook
- youtube
- site
- email
- outro

## Campos dos Eventos
| Campo | Tipo | Descrição |
|------|------|-----------|
| comunidade_id | integer | Comunidade dona do evento |
| frequencia | string | semanal, mensal, numero_semana, anual |
| dia_semana | integer | 0 (Domingo) → 6 (Sábado), quando aplicável |
| dia_mes | integer | 1 → 31, quando aplicável |
| numero_semana | integer | 1 → 5, quando aplicável |
| mes | integer | 1 → 12, quando aplicável |
| horario | string | Hora do evento |
| descricao | string | Descrição |
| observacao | string | Observações |
| tipo_evento | taxonomy | Missa, Confissão, etc |

No cadastro de atividades do tipo **Missa**, também é possível selecionar **Missa de Véspera de Natal (24/12)**, **Missa de Natal (25/12)** e **Missa de Ano Novo (31/12)**. Esses tipos são persistidos como frequência anual nas respectivas datas.

## Relacionamentos

```text
Comunidade 1 ─── N Eventos
Capela N ─── 1 Paróquia (parent_paroquia)
```

## API REST

### Base

```text
/wp-json/mapa/v1/
```

### Listar Comunidades para o Mapa

```bash
GET /comunidades
```

### Parâmetros suportados

| Campo | Tipo | Descrição |
|------|------|-----------|
| periodo | string | hoje, semana, data, natal, ano_novo |
| data | string | Data no formato YYYY-MM-DD (obrigatória quando `periodo=data`) |
| tipo_evento | string | [missa, confissão ...] |
| tipo_comunidade | string | [paroquia, capela, independente] |
| lat | integer | coordenada geográfica |
| lng | integer | coordenada geográfica |
| raio | integer | Raio de distância para busca (depende de lat/lng) |
| tag | string | [libras, tridentina, crianças ...] |
| limite | integer | Quantidade máxima de comunidades retornadas |
| proximidade | boolean | Ordena pela maior proximidade |

### Shortcodes do mapa

- `[mapa_igrejas]`: exibe o mapa e os filtros de comunidades.
- `[cta_missas_natal]`: mantém o botão combinado **Missas de Natal e Fim de Ano** (24, 25 e 31/12 e 01/01).
- `[cta_missas_natal_dias]`: filtra somente as missas de **24 e 25/12**.
- `[cta_missas_ano_novo]`: filtra somente as missas de **31/12 e 01/01**.
- Os três shortcodes aceitam `url_mapa="/minha-pagina-do-mapa/"`. Os atributos `imagem`, `subtitulo`, `titulo` e `descricao` personalizam o banner; envie a imagem para a Biblioteca de Mídia do WordPress e informe sua URL em `imagem`. Sem imagem, o banner usa fundo vermelho. O atributo `url_mapa` define a página do mapa e `texto="Texto do botão"` para personalizar o rótulo.

O mapa também oferece **Exportar CSV**, incluindo todos os locais do resultado filtrado, seus endereços e atividades/horários.


## Atualizações recentes

- A página single de comunidade agora usa endereço com link clicável para o Google Maps (abre em nova aba), sem exibir latitude/longitude no bloco de informações rápidas.
- Botões de compartilhamento padronizados: WhatsApp em verde e Facebook em azul.
- Contatos passaram a ser exibidos como links clicáveis (telefone, WhatsApp, redes, site e e-mail), abrindo em nova aba quando aplicável.
- Em **Minha Conta**, os locais cadastrados e observados exibem **Ver detalhes** (single) e **Editar**.
- Na lista de observação de alterações foi adicionado **Ver detalhes** para cada local quando disponível.
- O mapa principal agora agrupa pinos próximos com `Leaflet.markercluster`.
- No cadastro de comunidades, o campo **Tipo do Local** prioriza **Capela** e **Igreja Matriz** no topo.
- No cadastro de contatos, os rótulos dos tipos agora iniciam com maiúscula (ex.: Telefone, Site).

## Diagnóstico de recuperação de senha

Se o link não chegar, verifique nos logs de erro do PHP/servidor o campo `stage` das entradas `password_reset`. Os registros não incluem o e-mail do usuário. O estágio `mail_accepted_by_wordpress` significa que o WordPress aceitou o envio, mas não confirma a entrega; nesse caso, verifique também os registros do serviço de e-mail/SMTP.
