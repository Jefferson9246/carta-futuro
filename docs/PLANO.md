# Plano — "Carta para o Futuro" (Laravel + Vue)

## Contexto
Criar um site onde qualquer pessoa escreve uma carta e escolhe uma data futura; na data, a carta chega por e-mail (para si mesma ou para outra pessoa). A ideia de partida veio do future.me, mas o produto **não deve ser uma réplica**: nome, identidade, textos e recursos próprios (ver "Diferenciais").

Decisões já tomadas:
- **Stack:** Laravel (versão estável mais recente) + **Inertia.js + Vue 3** (projeto único, sem API separada), TypeScript, Tailwind.
- **Contas:** escrever **sem conta** (só e-mail, confirmado por link) **ou** com conta (painel "minhas cartas").
- **Recursos da v1:** envio para outra pessoa, anexos de imagem, painel administrativo e os diferenciais abaixo.
- **Removido (14/12/2026):** o mural de cartas públicas anônimas com moderação. É o recurso-assinatura do future.me e exigiria moderação constante; as cartas são sempre privadas.
- **Infra:** MySQL + SMTP configurável (Mailpit/Mailtrap em dev; Brevo/SES/Resend em produção).

Ambiente verificado: PHP 8.4, Composer, Node 22, Git instalados. **MySQL não está no PATH** — instalar (MySQL/MariaDB, Laragon ou Docker) ou começar com SQLite em dev e trocar depois.

Idioma: interface em **PT-BR**, com textos em arquivos de tradução (pronto para i18n futuro).

## Diferenciais (decididos em 14/12/2026)
1. **Abertura na web + carta selada.** O e-mail da entrega só avisa que a carta chegou e traz um link secreto; a leitura acontece numa página com animação de abertura do envelope (com imagens, áudio e metas). Na hora de escrever, a opção **selar** impede o próprio autor de reler ou editar a carta até a entrega (ainda dá para cancelar).
2. **Metas e previsões.** Ao escrever, a pessoa lista até 10 metas ou previsões. Na abertura, marca cada uma como cumprida, em parte ou não cumprida, e pode **responder ao eu do passado**: a resposta pode virar uma nova carta para o futuro, formando uma linha do tempo de cartas encadeadas.
3. **Data surpresa.** Em vez de uma data, um intervalo ("entre 1 e 3 anos"); o servidor sorteia o dia e o autor não sabe quando ela chega.
4. **Mensagem de voz.** Gravar um áudio no navegador junto com a carta (MediaRecorder, até 3 minutos), ouvido na página de abertura.
5. **Cápsula em grupo.** Um organizador cria uma cápsula (turma, família, casamento) com data de abertura e prazo para contribuições; cada pessoa entra pelo link de convite e deixa sua mensagem; na data, todos recebem o link da cápsula com todas as mensagens.

## Arquitetura
- Criar o projeto com o starter kit oficial **Laravel + Vue** (Inertia, Vue 3, TS, Tailwind, autenticação com verificação de e-mail já pronta).
- **Fila** com driver `database` (jobs de envio de e-mail) e **Scheduler** do Laravel (cron chamando `schedule:run` a cada minuto).
- Arquivos de anexo em disco **privado** (`storage/app/private`), nunca públicos.
- Corpo da carta **criptografado no banco** (cast `encrypted`) — privacidade é central no produto.

## Modelo de dados
**users** — campos padrão + `is_admin` (bool).

**letters**
- `id` (UUID), `user_id` (nullable — carta de visitante)
- `sender_email`, `sender_name` (opcional)
- `recipient_email`, `recipient_name` (opcional), `is_to_self` (bool)
- `subject`, `body` (encrypted), `deliver_at` (datetime UTC), `timezone`
- `status`: `awaiting_confirmation` | `scheduled` | `sending` | `delivered` | `failed` | `cancelled`
- `confirmed_at`, `delivered_at`, `failure_reason`, `attempts`
- `manage_token` (hash) — link secreto para visitante gerenciar/cancelar

**letter_attachments** — `letter_id`, `path`, `original_name`, `mime`, `size`.

Enum PHP para `status`. (As colunas `visibility` e `moderation_status` existiram até o mural ser removido.)

## Fluxos principais
1. **Escrever (visitante):** formulário → valida → cria carta `awaiting_confirmation` → e-mail com link **assinado** (`URL::temporarySignedRoute`, 48h) → ao clicar vira `scheduled` e recebe e-mail "carta agendada" com link de gerenciamento.
2. **Escrever (logado com e-mail verificado):** vai direto para `scheduled`.
3. **Vincular cartas:** ao criar conta e verificar o e-mail, cartas de visitante com o mesmo `sender_email` passam a aparecer no painel.
4. **Entrega:** comando `letters:dispatch-due` (agendado a cada minuto) pega cartas `scheduled` com `deliver_at <= now()`, marca `sending` e despacha `DeliverLetterJob` → `FutureLetterMail` (com anexos) → `delivered`; em erro, retry com backoff e depois `failed`.
5. **Cancelar/editar:** até a entrega, pelo painel ou pelo link de gerenciamento.
6. **Carta para outra pessoa:** remetente confirma o próprio e-mail; destinatário só recebe na data, com o nome do remetente (se informado).

## Regras e segurança
- Data mínima: amanhã; máxima: 50 anos. Fuso horário detectado no navegador e editável.
- Anexos: até 5 imagens (jpg/png/webp), 5 MB cada; validação de MIME real.
- Rate limiting por IP/e-mail na criação e no reenvio de confirmação; honeypot; **Cloudflare Turnstile** opcional para visitantes (anti-spam, já que o site envia e-mail).
- Links de confirmação assinados e com validade; `manage_token` armazenado como hash.
- Admin protegido por middleware `admin` (gate `is_admin`).

## Páginas (Vue/Inertia) — `resources/js/pages/`
- `Home.vue` — hero + formulário de escrita (editor simples, data, destinatário, visibilidade, anexos)
- `Letters/Confirmed.vue`, `Letters/Manage.vue` (via token)
- `letters/Open.vue` — abertura da carta entregue (via link secreto)
- `capsules/*` — criar, convidar, contribuir e abrir cápsulas em grupo
- `Dashboard.vue` — minhas cartas (agendadas/entregues), editar/cancelar
- Páginas de autenticação (vêm do starter kit)
- `Admin/Dashboard.vue` (estatísticas), `Admin/Letters.vue` (lista sem mostrar o conteúdo privado, com falhas de entrega)
- Páginas estáticas: Sobre, Privacidade, Termos

## Arquivos-chave no backend
- `app/Models/Letter.php`, `app/Models/LetterAttachment.php`, `app/Enums/*`
- `app/Http/Controllers/LetterController.php`, `LetterConfirmationController.php`, `LetterManageController.php`, `DashboardController.php`, `Admin/*Controller.php`
- `app/Http/Requests/StoreLetterRequest.php`
- `app/Actions/CreateLetter.php`, `ConfirmLetter.php`, `ClaimGuestLetters.php`
- `app/Console/Commands/DispatchDueLetters.php` + agendamento em `routes/console.php`
- `app/Jobs/DeliverLetterJob.php`
- `app/Mail/ConfirmLetterMail.php`, `LetterScheduledMail.php`, `FutureLetterMail.php` (Markdown mail com visual próprio)
- `database/migrations/*`, `database/factories/LetterFactory.php`, seeder com admin de teste

## Etapas de implementação
1. Criar o projeto (starter kit Vue), configurar `.env` (MySQL ou SQLite, Mailpit), Git inicial.
2. Migrations, models, enums, factories.
3. Fluxo de escrita de visitante + confirmação por e-mail.
4. Comando agendado + job de entrega + e-mails.
5. Painel do usuário logado + vínculo de cartas de visitante.
6. Anexos de imagem.
7. Abertura na web + carta selada.
8. Metas e previsões + resposta ao eu do passado.
9. Data surpresa + mensagem de voz.
10. Cápsula em grupo.
11. Painel administrativo e estatísticas.
12. Identidade visual (nome, cores, tipografia, landing page) e páginas estáticas.
13. Anti-spam, rate limits, polimento e testes.

## Verificação
- Testes **PHPUnit** (o projeto não usa Pest): criação (visitante/logado), confirmação com link assinado válido/expirado, entrega com `Carbon::setTestNow`/`travelTo` + `Mail::fake()`, cancelamento, abertura e carta selada, permissões de admin, validação de anexos.
- Local: `composer run dev` (servidor + Vite + fila), Mailpit para ver os e-mails, `php artisan schedule:work` para o scheduler; criar uma carta com data próxima (ou ajustar `deliver_at` no banco) e ver o e-mail chegar com anexos.
- Conferir a interface no navegador embutido (escrever, confirmar, painel, abertura, cápsulas, admin).

## Pontos em aberto (decidir ao longo do caminho)
- Nome e identidade visual do site.
- Hospedagem de produção (VPS com Forge/Ploi, Laravel Cloud etc.) e provedor de e-mail definitivo.

## Progresso (atualizado em 15/12/2026)

| Etapa | Situação | Commit |
|---|---|---|
| 1. Projeto inicial (Laravel 12 + Vue/Inertia) | ✅ Feita | `98fc7c2` |
| 2. Modelo de dados (enums, migrations, models, factories) | ✅ Feita | `eac1cd6` |
| 3. Escrever carta como visitante + confirmação por e-mail | ✅ Feita | `a7e2da4` |
| 4. Entrega automática (comando agendado + job + e-mail) | ✅ Feita | `a0412a8` |
| 5. Painel "minhas cartas" + vínculo de cartas de visitante | ✅ Feita | `5fe57c0` |
| Revisão do roadmap: mural removido, diferenciais adicionados | ✅ Feita | `208de82` |
| 6. Anexos de imagem | ✅ Feita | `0476b91` |
| 7. Abertura na web + carta selada | ✅ Feita | `ef4ceca` |
| 8. Metas e previsões + resposta ao eu do passado | ✅ Feita | `72e682d` |
| 9. Data surpresa + mensagem de voz | ✅ Feita | `9c6c8aa` |
| 10. Cápsula em grupo | ✅ Feita | `75519b3` |
| 11. Painel administrativo | ✅ Feita | `fd7588e` |
| 12. Identidade visual e páginas estáticas | ✅ Feita | `17efba1` |
| 13. Anti-spam, polimento e testes | ✅ Feita | `66dcbd6` |

Ferramentas: o projeto tem o **Laravel Boost** (servidor MCP em `.mcp.json`, diretrizes em `AGENTS.md`, importado pelo `CLAUDE.md`).

### Como funciona a abertura (etapa 7)
- Na entrega, `DeliverLetterJob` gera um `open_token` (só o hash fica no banco; um token novo por tentativa) e manda
  `FutureLetterMail`: um aviso **sem assunto, texto nem anexos**, com o botão "Abrir a carta".
- `GET /abrir/{token}` (`LetterOpenController`) mostra `letters/Open.vue`: envelope animado na primeira vez, depois a carta direto.
  Só funciona para cartas `delivered`. A primeira abertura (`opened_at`) é registrada por **POST** no clique, para robôs que
  verificam links de e-mail não contarem como leitura. O autor vê "Aberta em…" no painel.
- Imagens da carta aberta: `GET /abrir/{token}/anexos/{id}`.
- **Selada** (`is_sealed`): enquanto `status->isPending()`, `Letter::isContentHidden()` esconde assunto, texto e imagens no painel,
  no link de gerenciamento e nos e-mails de confirmação/agendamento. Selada não edita (`isChangeable`), mas cancela (`canBeCancelled`,
  policy `cancel`). Dá para selar na edição; desselar não.
- `php artisan migrate:fresh --seed` imprime o link de abertura de uma carta entregue de exemplo.

### Como funcionam metas e respostas (etapa 8)
- `letter_goals` (texto criptografado, `outcome` = `GoalOutcome`: achieved/partial/missed). Até 10 por carta (`LetterGoal::MAX_PER_LETTER`),
  substituídas por `SyncLetterGoals` na criação e na edição. Escondidas em carta selada, como o resto do conteúdo.
- Na abertura, quem lê marca cada meta: `POST /abrir/{token}/metas/{goal}` (`outcome` vazio desmarca). O autor vê os resultados no painel.
- **Resposta = nova carta para o futuro** (decisão de 14/12/2026). `GET /abrir/{token}/responder` abre a `Home` com `replyTo`
  (assunto "Re: …", e-mail de quem leu, placar das metas). O formulário manda `reply_token`; `StoreLetterRequest::replyParent()`
  resolve a carta original (token inválido = carta sem vínculo) e grava `parent_letter_id`.
- Ao responder carta de outra pessoa, a opção `recipient_type = sender` manda a resposta futura para quem escreveu **sem revelar
  o e-mail dela** (`Letter::recipientLabel()` / `isReplyToParentSender()` nas telas e e-mails).
- Na abertura de uma resposta, a carta original aparece (recolhida) só se o destinatário da resposta for o autor ou o destinatário
  da original. No painel, original e respostas do mesmo usuário ficam ligadas.

### Como funcionam a data surpresa e a voz (etapa 9)
- **Data surpresa:** `date_mode = surprise` + `deliver_from`/`deliver_until` (mínimo de 14 dias de intervalo). `DeliverySchedule`
  sorteia o dia (`random_int`, inclusive) e grava `is_surprise_date`, `surprise_from`, `surprise_until`. Na edição, o dia sorteado
  só muda se o intervalo (ou o fuso) mudar. Enquanto `isDeliveryDateHidden()`, `formattedDeliveryDate()` devolve
  "algum dia entre … e …" em todas as telas e e-mails; o presenter não manda mais `deliverAt` e o painel ordena pelo início do intervalo.
- **Voz:** `VoiceRecorder.vue` grava com MediaRecorder (Opus em WebM/Ogg, MP4 no Safari; 48 kbps, até 3 min ≈ 1 MB).
  Vai como `voice` e vira `LetterAttachment` com `kind = audio` (`Letter::voiceMessages()`; imagens em `Letter::images()`).
  MIME real conferido contra `LetterAttachment::VOICE_MIME_TYPES` (WebM/MP4 de áudio aparecem como `video/*`). Uma por carta:
  gravar outra na edição substitui a anterior. Tocada no painel, no gerenciamento e na `Open.vue`; escondida em carta selada.
- Limitação: as rotas de anexo não suportam *range requests*, então arrastar a barra do áudio pode não funcionar em todo navegador.

### Como funcionam as cápsulas em grupo (etapa 10)
- `capsules` + `capsule_contributions` (texto criptografado). Status: `CapsuleStatus` (awaiting_confirmation → collecting → sending → opened; cancelled).
- Fluxo: `/capsulas/nova` → organizador confirma o e-mail (logado e verificado pula) → `CapsuleReadyMail` com o **link de convite**
  (`/c/{invite}`, token em texto porque é feito para ser compartilhado) e o **link de gerenciamento** (só hash).
- Participante deixa nome + mensagem pelo convite e confirma o e-mail (logado com o mesmo e-mail pula). Uma mensagem confirmada
  por e-mail; uma não confirmada é substituída. Mensagens só entram até `contributions_close_at` (fim do dia escolhido, nunca depois da abertura).
- **Decisões de 14/12/2026:** o organizador **pode remover** mensagens (até a abertura). Antes da abertura **ninguém lê o conteúdo**,
  nem o organizador; ele vê só os nomes; quem tem o convite vê só quantas pessoas participaram.
- Abertura: `capsules:open-due` (a cada minuto) → `OpenCapsuleJob` manda a cada participante confirmado um link pessoal
  (`/capsulas/abrir/{token}`) e ao organizador, se ele não participou, o link dele. Quem já foi avisado é pulado nas novas tentativas.
- Organizador logado gerencia em `/minhas-capsulas/{id}` (listadas no painel); cápsulas de visitante são vinculadas à conta quando o e-mail é verificado.
- Fora do escopo por enquanto: imagens/voz nas mensagens da cápsula, editar a cápsula depois de criada, lembrete aos participantes antes do prazo.

### Como funciona o painel administrativo (etapa 11)
- `/admin` (middleware `admin` = `EnsureUserIsAdmin`, além de `auth` + `verified`); o item "Administração" só aparece no menu
  para `is_admin`. Admin de teste: `admin@example.com` / `password`.
- **Visão geral** (`AdminStats`): números de destaque, entregas por mês (12 meses), cartas por situação, uso dos recursos
  (selada, surpresa, voz, metas, imagens, respostas, para outra pessoa), resultado das metas e cápsulas. Alerta no topo para
  cartas que falharam e cápsulas travadas.
- **Cartas:** só metadados (situação, datas, tentativas, motivo da falha); e-mails mascarados (`Mask::email`); nunca assunto nem
  texto. Filtro por situação; **Reenviar** volta uma carta `failed` para `scheduled` (sai no próximo minuto).
- **Cápsulas:** lista sem mensagens; **Tentar abrir de novo** reenfileira cápsula travada em "abrindo".
- **Usuários:** busca por nome/e-mail, contagem de cartas e cápsulas.
- Gráficos seguem a skill de dataviz: uma cor (`#d97706`, validada nos modos claro e escuro com o script), tabela alternativa e
  valor ao passar o mouse/foco. Não foram conferidos visualmente no navegador.
- Entregas por mês são agrupadas em PHP (funciona em SQLite e MySQL); com muito volume, trocar por agregação no banco.

### Identidade visual (etapa 12)
- **Nome proposto: "Lacre"** (o selo de cera que garante que ninguém leu a carta no caminho). Vem só de `APP_NAME` (`.env`), lido
  pelo Inertia (`page.props.name`), pelos e-mails e pelo `VITE_APP_NAME`; para trocar, basta mudar a variável e rodar o build.
  Os textos de Sobre explicam o porquê do nome: se o nome mudar, revisar a seção "Por que lacre" em `pages/static/About.vue`.
- Logo: selo de cera com ampulheta (`AppLogoIcon.vue`, `public/logo.svg`, `public/favicon.svg`). Cores âmbar/pedra, fundo `#faf7f2`.
- Tipografia: Instrument Sans (texto) e Fraunces (`font-serif`, títulos), ambas pelo fonts.bunny.net.
- E-mails markdown: tema publicado só com `header.blade.php` e `themes/default.css` em `resources/views/vendor/mail/html`
  (o resto vem do framework). Os e-mails de chegada (`mail/letters/arrived`) têm HTML próprio.
- Landing: `components/landing/LandingSections.vue` abaixo do formulário (como funciona, diferenciais, cápsula, perguntas).
- Páginas estáticas (`Route::inertia`): `/sobre`, `/privacidade`, `/termos`, com `components/landing/StaticPage.vue`.
  **Privacidade e Termos são rascunhos honestos sobre a implementação, mas precisam de revisão jurídica antes de publicar**
  (LGPD: controlador, encarregado/contato, prazo de retenção, foro).
- Tradução: telas de login, cadastro e configurações em PT-BR; `lang/pt_BR/{auth,passwords,pagination,validation}.php` e
  `lang/pt_BR.json` (textos dos e-mails do framework). E-mail de redefinição de senha personalizado no `AppServiceProvider`.

### Anti-spam e polimento (etapa 13)
- **Reenvio da confirmação** (`App\Support\ConfirmationLinks`): cartas, cápsulas e mensagens de cápsula geram o link de
  confirmação num só lugar. `POST /confirmacao/{carta|capsula|mensagem}/{id}/reenviar` exige link assinado (24 h) e só é
  oferecido em dois momentos: logo depois do envio (páginas `letters/Sent` e `Notice`) e ao abrir um link de confirmação
  **autêntico mas expirado** (link adulterado não ganha reenvio). Limite: 3 reenvios por item por hora, mais 6/min por IP.
  Link expirado de algo já confirmado mostra a situação atual em vez de erro.
- `Notice.vue` (rota `notice`, `/aviso`) substitui `capsules/Message`: aviso genérico com botão opcional de reenvio.
- **Limites de envio:** o tamanho máximo do PHP (`post_max_size`, `upload_max_filesize`) é compartilhado com a interface
  (`uploadLimits`); o formulário avisa antes de enviar (`useUploadLimits`). Se ainda assim passar, o servidor responde 413
  com mensagem em português e a interface mostra um alerta sem perder o texto escrito.
- **Rate limits:** `accounts` (6/min e 40/dia por IP) em cadastro, "esqueci a senha" e redefinição; 60/min na página de
  convite; 30/min nos links de confirmação. Os demais já existiam (`letters`, gerenciar, abrir).
- **Áudio com Range:** anexos em disco local saem como `BinaryFileResponse` (206 Partial Content), o que permite avançar no
  player. Discos remotos (S3) continuam com a resposta em streaming do Storage.
- **Qualidade:** ESLint sem erros (`vue/no-mutating-props` com `shallowOnly`: os componentes de campo preenchem o form do
  Inertia recebido por prop, mas não trocam a prop). `npm run types` (vue-tsc) sem erros; isso revelou e corrigiu um bug:
  os links do menu lateral (`NavMain`) usavam `item.url` e ficavam sem destino.
- **Teste instável resolvido:** `AdminTest::test_users_can_be_searched` busca "ana", mas o admin do teste tinha nome e
  e-mail sorteados; cerca de 11% dos nomes do faker pt_BR contêm "ana" (Mariana, Juliana...). O admin agora é fixo.
  Lição: não fazer buscas textuais em testes contra dados sorteados.

### Como os anexos funcionam (etapa 6)
- Até 5 imagens JPG/PNG/WebP de 5 MB (`LetterAttachment::MAX_PER_LETTER`, `MAX_SIZE_KB`, `ALLOWED_TYPES`); o tipo é verificado pelo
  conteúdo. Ficam em `storage/app/private/letters/{id}/` com nome aleatório.
- Rotas: `my-letters.attachments.show` (dono logado, scoped binding) e `letters.attachments.show/destroy` (link de gerenciamento).
- A edição envia `multipart` via POST com `_method=put`; `UpdateLetterRequest::after()` conta os anexos mantidos e os novos.

### Pendências conhecidas
- **Limites do PHP local:** `C:\php\php.ini` tem `upload_max_filesize=2M` e `post_max_size=8M`, abaixo dos 5 MB por imagem.
  Para testar uploads grandes em dev, subir para `upload_max_filesize=6M` e `post_max_size=40M` (em produção também).
  A interface já respeita o limite configurado e avisa antes de enviar.
- A extensão GD não está ativa (não é usada; os testes de anexo usam PNG real embutido).
- MySQL não está instalado: o desenvolvimento usa SQLite. E-mails vão para `storage/logs/laravel.log` (instalar Mailpit).
- `npm audit` zerado em 15/12/2026: `npm audit fix` e `vue-tsc` 3 (com `prettier-plugin-organize-imports` 4.3, que o aceita).
  O `vue-tsc` passou para `devDependencies`. O bundle principal cresceu de 89 para 108 kB (gzip), quase tudo do axios novo.
- Privacidade e Termos precisam de revisão jurídica antes de publicar (ver etapa 12).
- O nome "Lacre" é uma proposta, ainda não confirmada.

### Como rodar
- `composer run dev` — servidor, Vite e fila.
- `php artisan schedule:work` — em outro terminal, para a entrega automática.
- `php artisan migrate:fresh --seed` — dados de exemplo (`admin@example.com` e `test@example.com`, senha `password`).
- `php artisan test` — suíte de testes.
