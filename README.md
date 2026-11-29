# Sistema de Gestão para Massagista

SaaS de agendamento e gestão para massagistas e espaços de massagem (autônomos ou com equipe), vendido por assinatura.
Criado em 27/11/2026 como cópia adaptada do sistema da **Barbearia** (`../Barbearia`): mesma base de código, mesmos
recursos e o mesmo padrão de publicação, com textos, dados de demonstração e visual próprios para massagem.
**Especificação de referência:** `Sistema de Gestão para Barbearia - v4.docx` (na pasta da Barbearia), lendo
"barbearia" como "espaço" e "barbeiro" como "massagista". As etapas estão na seção 7 desse documento.

> **Para retomar o trabalho:** leia este arquivo inteiro. A seção [Onde paramos](#onde-paramos) diz
> o próximo passo e a seção [O que falta](#o-que-falta) traz a lista completa.
>
> **Para rodar o sistema na sua máquina:** veja [Como iniciar o projeto](#como-iniciar-o-projeto).

| Pasta | Conteúdo |
|---|---|
| `api/` | Laravel 13 (PHP 8.3+): API REST (Sanctum), página pública do espaço (Blade), fila e agendador |
| `web/` | Angular 22: painel administrativo (dono, recepção, massagista) |

**Vocabulário:** o negócio do cliente é o **espaço** (no código, `espaco`; no banco continua `empresas`), o
profissional é o **massagista** (perfil `massagista`; no banco continua `funcionarios`).

---

## Onde paramos

*Atualizado em 27/11/2026 · publicado em https://app.rossum.com.br/saas/massagista · 198 testes na API · 11 testes no painel*

- **Avisos de vencimento e cron único (29/11/2026):** os e-mails de mensalidade vencendo passaram para o **Portal
  Admin** (`avisos:vencimento`), que lê os clientes de todos os sistemas e avisa o dono com 15, 7, 3 e 1 dia(s), no
  dia e no dia seguinte. Aqui saiu o agendamento do `assinaturas:avisos` (o comando ficou só para uso manual).
  Na HostGator há **um cron só** para todos os SaaS (veja "Cron único" no README do Admin).

- **Sistema criado a partir da Barbearia (27/11/2026):** todo o código da Barbearia (versão de 23/11/2026, commit
  `028635d`) foi copiado e adaptado:
  - "barbearia" virou **espaço** e "barbeiro" virou **massagista** em textos, rotas, classes, telas e testes
    (ex.: `/api/admin/espacos`, `/painel/massagista`, `EspacoController`, `MassagistaController`, perfil `massagista`),
    com a concordância dos textos ajustada (o espaço, do espaço, novo espaço, suspenso…);
  - nome do sistema nas URLs e no servidor: **`massagista`** (`app.rossum.com.br/saas/massagista`; o domínio antigo
    `app.abianchitech.com` saiu do ar em 27/11/2026 e a marca passou a ser **Rossum**);
  - **visual de spa** na página pública, no link do cliente e na tela de entrada do painel: verde-floresta e areia,
    fonte **Cormorant Garamond** (servida pelo próprio sistema, como as outras), círculo de respiração no lugar do
    poste de barbeiro, fotos de massagem do Unsplash (`api/public/img/pagina/CREDITOS.txt`) e textos novos
    ("Mais que uma massagem, um respiro", "Reserve sua sessão", "Sua agenda sempre em equilíbrio");
  - dados de demonstração: Espaço Demo com massagem relaxante, drenagem linfática, pedras quentes e quick massage;
    massagistas Carla (dona), Rafael e Juliana; produtos como óleo de massagem e vela aromática;
  - o painel (Angular) mantém o visual "Dub" da Barbearia (só textos e exemplos mudaram).
- **Publicação automática própria (27/11/2026):** `.github/workflows/publicar.yml` tem todos os passos dentro dele,
  como na Barbearia (decisão do dono do produto: cada repositório com o seu envio, sem workflow central). Servidor já
  preparado com `primeira-instalacao.sh` (banco `adri0667_massagista`, pastas, `.env`, `index.php`/`.htaccess`, link
  `storage` e cron, via `servidor/primeira-instalacao.sh`); Secrets cadastrados no GitHub.
- **Plano Divulgação (27/11/2026):** para clientes parceiros que usam o sistema de graça em troca de divulgá-lo. Na
  "Vigência do contrato" do cadastro e da renovação (painel do administrador e portal) há a opção **"Divulgação
  (parceria, sem mensalidade)"**: todos os recursos, sem mensalidade, sem taxa, sem os dias de teste e **sem
  vencimento** (`empresas.acesso_ate` vazio: sem faturas, avisos ou bloqueio; vale até o administrador suspender ou
  renovar com um plano pago, que começa no dia). Faturas em aberto são canceladas ao virar parceiro. Sem anexo, gera o
  **termo de parceria** (`contratos/parceria-divulgacao.blade.php`: uso gratuito em troca de divulgação, prazo
  indeterminado, encerramento por qualquer parte com 15 dias de aviso, mesmas cláusulas de LGPD; sem revisão
  jurídica). Listas e detalhe mostram a etiqueta "Divulgação". Testes em `DivulgacaoTest` e `campos-contratacao.spec`.

- **Cor principal e logo no menu (27/11/2026):** a cor escolhida em Configurações agora é a cor dos botões
  principais, títulos em destaque, faixa rolante e detalhes da página pública e do link do cliente (antes só
  pintava detalhes; os botões usavam uma cor fixa). `App\Support\Cores` calcula o texto que vai em cima da cor e
  versões clara (fundo escuro) e escura (faixas claras), então qualquer cor fica legível. Com logo enviado, o topo do
  menu do painel mostra o logo no lugar da inicial. Testes em `CorPrincipalTest`.

- **Publicado em 27/11/2026:** primeira publicação pelo GitHub Actions concluída e administrador da plataforma
  criado (`admin:criar`). O job Publicar roda a cada push na `main` com os testes passando (só não roda com a
  variável de repositório `PUBLICAR_AUTOMATICO = false`).
- **Próximo passo:** (1) cadastrar o primeiro espaço em `/painel/admin` e testar um agendamento de ponta a ponta
  pela página pública; (2) conferir no `.env` do servidor e-mail, `PIX_*` e `PLATAFORMA_*` (vieram da Barbearia);
  (3) incluir o sistema na vitrine (`vitrine/index.html` da Barbearia, lista `SISTEMAS`).
- **Herdado da Barbearia e que vale conferir aqui:** WhatsApp em modo de teste (`WHATSAPP_DRIVER=log`); os modelos de
  mensagem da Meta precisam ser aprovados de novo para este sistema; `PLATAFORMA_*`, `PIX_*` e e-mail no `.env` do servidor.

---

## O que já foi feito

### Base
- Multiempresa desde o início: todas as tabelas têm `empresa_id`, com filtro automático (veja [Multiempresa](#multiempresa)).
- Login por token, perfis **dono**, **recepção** e **massagista**, com permissões por rota; o massagista usa um painel
  só dele (agenda e comissão), com acesso liberado pelo dono a partir do e-mail do cadastro.
- **Senha:** botão de olho para ver o que foi digitado e "Esqueci a senha" com link por e-mail (vale 60 min).
- Datas gravadas em UTC e exibidas no fuso do espaço.
- **Visual do painel** no sistema de design "Dub" (`skill-saas`): tokens de cor, raio, sombra e fonte em
  `web/src/styles.scss`; nenhum valor visual solto nas telas. **Modo noturno** opcional pelo botão de lua/sol no menu.
- Exclusão lógica (soft delete) nos cadastros.

### Venda do SaaS — área do administrador (`/painel/admin`)
- **Contrato em PDF** gerado no cadastro (ou anexado), prévia antes de salvar e geração pelo detalhe do espaço.
- **Novo espaço pelo CNPJ:** dados da Receita Federal (OpenCNPJ) preenchem o cadastro, com endereço e dados da empresa.
- **Faturas no painel do dono** (`/assinatura`, aberta pelo farol do vencimento): próxima fatura com Pix (QR Code e
  copia e cola pela chave Nubank), "Já paguei", faturas pagas; o administrador confirma o recebimento e o acesso renova.
- Administradores da plataforma em tabela própria (`administradores`), criados por `php artisan admin:criar`;
  token de administrador não entra no painel dos espaços e vice-versa.
- Cadastro do espaço com dono (senha provisória), período, pagamento, valor e contrato anexado (disco privado).
- Senha provisória enviada por e-mail com link para criar a própria; no primeiro login com ela, troca obrigatória.
- "Esqueci a senha" do administrador por e-mail (tokens separados dos usuários dos espaços).
- Prazo de acesso (`empresas.acesso_ate`) e histórico em `assinaturas`; renovar, suspender, reativar, nova senha do dono
  e excluir (tira do ar e guarda os dados).
- Situações: sem prazo, em dia, vencendo (≤ 10 dias), carência (até 5 dias depois) e bloqueada; suspensa pelo administrador.
- Aviso no painel e por e-mail ao dono; bloqueio do login, da API e do agendamento online após a carência.

### Cadastros (Configurações)
- **Serviços:** preço e duração.
- **Massagistas:**
  - serviços que realiza, com preço e duração próprios se quiser;
  - expediente semanal, foto e especialidades;
  - comissão e tipo de vínculo (CLT, parceiro, autônomo).
- **Clientes:** busca, consentimento de WhatsApp registrado (LGPD) e telefone único por espaço.
- **Bloqueios de agenda:** folgas, férias e feriados.
- **Produtos e estoque:**
  - compras com fornecedor, nota, lote e validade;
  - edição de compras e aviso do próximo vencimento.
- **Espaço e página:** dados, endereço (preenchido pelo CEP), redes sociais, cor, logo, capa e **galeria de fotos** (até 12).

### Agenda
- Agenda do dia em colunas por massagista (tela inicial), com linha da hora atual e cores por situação.
- **Primeiros passos:** espaço novo vê três botões (cadastrar serviços, massagistas e clientes), cada um marcado
  quando feito. Depois dos três, o guia some e esses cadastros ficam só no menu Configurações (`primeiros_passos` em `/api/agenda/dia`).
  No primeiro acesso, o dono vê um popup de boas-vindas com os três passos, que pode ser fechado.
- Agendar e remarcar só em horários livres (serviço `Disponibilidade`), com proteção contra dois agendamentos no mesmo horário.
- **Encaixe:** coloca o cliente no próximo horário vago, ignorando o expediente, mas nunca por cima de outro cliente.
- Busca de cliente agendado e status: agendado, confirmado, em atendimento, concluído, cancelado e faltou.
- Valor previsto do dia oculto por padrão, porque a tela fica à vista dos clientes.

### Financeiro
- **Comanda por atendimento:** serviços, produtos, desconto, várias formas de pagamento, comissão e baixa de estoque.
- **Caixa:**
  - abertura, suprimento, sangria e fechamento com diferença;
  - limite de dinheiro na gaveta;
  - histórico.
- **Comissões por período:** comissão menos vales e repasses. O massagista vê só a dele.
- **Despesas:** contas a pagar com vencimento e atraso.
- **Relatórios (só o dono):**
  - faturamento, ticket médio, taxa de faltas e ocupação por massagista;
  - mais vendidos e horários de pico;
  - clientes sumidos, com atalho para chamar no WhatsApp.

### Página pública do espaço — `/{slug}` (Blade, gerada no servidor)
- **Visual:** spa (verde-floresta e areia, Cormorant Garamond) com animações:
  - topo com foto em zoom e círculo de respiração animado;
  - faixa rolante com os serviços;
  - cardápio de serviços, equipe e galeria com ampliação;
  - mapa, botão de WhatsApp e botão fixo "Agendar" no celular.
- **Fotos:** enquanto o espaço não envia as próprias, usa fotos ilustrativas do Unsplash
  (`api/public/img/pagina/CREDITOS.txt`).
- **Agendamento online:** serviço(s) → massagista ou "sem preferência" → dia e horário → nome e WhatsApp → confirmação.
  Entra na agenda com origem `link_publico`.
- **Proteções:**
  - até 60 dias à frente;
  - **1 horário por semana e 4 por mês por WhatsApp** (`LimiteAgendamentoCliente`); cancelado não conta e a recepção não tem limite;
  - 10 agendamentos por hora por IP;
  - endereços reservados (`api`, `a`, `login`…).
- Meta tags Open Graph para a prévia do link no WhatsApp e no Instagram.

### WhatsApp (em modo de teste)
- **Confirmação** ao marcar ou remarcar e **lembretes** 24 h e 2 h antes (comando `whatsapp:lembretes`, a cada 5 min).
  Só para clientes com consentimento, e cada mensagem sai uma única vez.
- **Envio:** pela fila, com novas tentativas. `EnviadorTeste` (modo de teste) ou `EnviadorCloudApi` (envio real, Cloud API).
- **Webhook `/api/webhooks/whatsapp`:**
  - verificação da Meta e assinatura `X-Hub-Signature-256`;
  - status de entrega (só avança) e eventos repetidos ignorados;
  - resposta **SIM** confirma o horário e **PARAR** registra que o cliente não quer mais mensagens.
- **Link do cliente `/a/{token}`:**
  - confirmar presença;
  - remarcar com o mesmo massagista e serviços;
  - cancelar, respeitando a antecedência mínima (padrão 2 h) e o limite semanal/mensal.
- **Painel, Configurações › WhatsApp:**
  - liga o envio e os lembretes;
  - conexão com a Meta (o token fica criptografado e nunca volta para o painel);
  - modelos para aprovar e histórico das mensagens.

### E-mail ao cliente
- **Confirmação** ao marcar ou remarcar (página, painel e link do cliente), quando o cliente tem e-mail; sai logo após
  a resposta (fila só se o SMTP falhar), com o nome do espaço no remetente e o botão para o link `/a/{token}`.
- **Botão "Enviar confirmação por e-mail"** no detalhe do agendamento na agenda (pede o e-mail se o cliente não tiver).
- **Sino de alterações:** cancelamentos e remarcações (painel ou cliente) marcados até o usuário ver; também no painel do massagista.
- **Número do WhatsApp do cliente** no detalhe abre a conversa com a confirmação já escrita (envio manual, sem custo).

### LGPD (detalhes em [`LGPD.md`](LGPD.md))
- Política de privacidade (`/privacidade`) e Termos de uso (`/termos`), com versão.
- Aceites guardados na tabela `aceites` (documento, versão, data, IP e navegador) no agendamento online. O dono aceita
  os Termos pelo contrato assinado.
- Sem terceiros sem consentimento: fontes locais, mapa do Google só após aceite, aviso de cookies com "Recusar".
- Rodapé com CNPJ e links legais na página do espaço e no login do painel.

**Testes:** 198 testes na API (`php artisan test`) e 9 no painel (`npx ng test --watch=false`), todos passando.

---

## O que falta

Na ordem das etapas do documento v4 da Barbearia (seção 7). ✅ = feito · ⏳ = em andamento · ⬜ = a fazer.

### Etapa 1 — MVP (piloto num espaço parceiro)
- ✅ Base multiempresa, login, cadastros, agenda com disponibilidade e bloqueios
- ✅ Página do espaço com agendamento online
- ⏳ **WhatsApp real:** código pronto, falta a conta da Meta, os modelos aprovados e a publicação com HTTPS
- ✅ **Publicação na HostGator** em `app.rossum.com.br/saas/massagista` (27/11/2026, veja [Publicação](#publicação-hostgator))
- ⬜ Medir a taxa de faltas antes e depois (é o principal argumento de venda)

### Etapa 2 — Operação
- ✅ Comanda, pagamentos (dinheiro, cartão, Pix manual), caixa, comissões, encaixe
- ⬜ **Lista de espera:** avisar automaticamente o próximo da fila quando um horário for liberado (usa o WhatsApp)
- ⬜ **Fila de chegada:** atendimento sem hora marcada, integrado à agenda
- ⬜ **Política de cancelamento com sinal via Pix** opcional, por gateway (Asaas, Mercado Pago ou Pagar.me)
- ⬜ Pix por QR Code integrado ao gateway (hoje o Pix é só registrado como forma de pagamento)
- ⬜ Contas a receber (hoje só existem contas a pagar)

### Etapa 3 — Fidelização
- ⬜ Mensagens de retorno ("faz 30 dias da sua última sessão") e de aniversário
- ⬜ Avaliação pós-atendimento, convite para avaliar no Google e avaliações na página
- ⬜ Programa de fidelidade (10ª sessão grátis ou pontos)
- ⬜ Pacotes de sessões (ex.: 10 drenagens) e clube de assinatura do cliente (planos, cobrança recorrente, controle de uso)
- ⬜ **Ficha de anamnese** do cliente (contraindicações, gestação, cirurgias, alergias a óleos, pressão preferida),
  em parte já existe no campo de observações
- ⬜ LGPD: exportar e excluir os dados do cliente quando ele pedir
- ✅ Painel do massagista no celular: agenda do dia e comissão a receber (23/11/2026)
- ⬜ Histórico do cliente que o massagista vai atender, no painel do massagista

### Etapa 4 — Validação externa (beta)
- ⬜ Importação de clientes por planilha (Excel/CSV)
- ⬜ Onboarding guiado (configuração em poucos minutos)
- ⬜ 3 a 5 espaços parceiros

### Etapa 5 — SaaS comercial
- ✅ **Área do administrador:** cadastro do espaço com contrato, período pago (teste, 1, 3, 6, 12 meses),
  renovação, suspensão, avisos de vencimento e bloqueio depois da carência (10/11/2026)
- ✅ Faturas no painel do dono com pagamento por Pix (QR Code pela chave Nubank) e confirmação pelo administrador
- ⬜ Landing page de vendas do SaaS e cobrança automática por gateway (boleto e baixa automática do Pix; hoje o administrador confirma o Pix à mão)
  (cumprindo arrependimento de 7 dias, cancelamento pelo mesmo canal, aviso de renovação e preço total: veja `LGPD.md`)
- ⬜ Tela "Minha senha" no painel para trocar a senha a qualquer momento (a provisória já é trocada no primeiro login)
- ⬜ Cota de mensagens do WhatsApp por plano (a contagem mensal já aparece no painel)
- ⬜ Multiunidade (filiais), domínio próprio do espaço, NFS-e, central de ajuda
- ⬜ Migração para VPS quando o volume exigir (fila com Supervisor, Redis)

### LGPD — etapas 2 e 3
- ⬜ Consentimento de marketing separado, "Meus dados" (acesso e exclusão), limpeza automática pelos prazos de guarda,
  descadastro e plano de incidentes (ANPD em 3 dias úteis). Lista completa em [`LGPD.md`](LGPD.md).

### Pequenos pendentes e ideias
- **E-mail:** trocar a senha normal do `nao-responda@` no Titan (a senha de app do sistema continua valendo)
- Conferir no navegador o novo visual de spa (página pública, link do cliente e tela de entrada) com fotos reais de um
  espaço; decidir se o painel ganha um toque da mesma paleta (hoje segue o "Dub" da Barbearia)
- Intervalo entre sessões (tempo para trocar a maca e higienizar) como opção do serviço ou do massagista
- Textos de chamada da página editáveis pelo painel ("Mais que uma massagem…", "Mãos que cuidam")
- Limites do agendamento online (1 por semana e 4 por mês) configuráveis pelo painel; hoje são constantes em `LimiteAgendamentoCliente`
- E-mail ao cliente: lembrete 24 h antes por e-mail (hoje só confirmação e remarcação) e aviso de cancelamento
- WhatsApp sem parceiro pago: virar Provedor de Tecnologia da Meta (cadastro incorporado, "Conectar meu WhatsApp"),
  para cada espaço ligar o próprio número (coexistência com o app) pagando só as mensagens da Meta
- Laravel Boost: `api/CLAUDE.md` pede para instalar, mas não foi instalado (seria uma dependência nova)

---

## Como iniciar o projeto

Pré-requisitos: PHP 8.3+, Composer, Node.js 22+ e npm.

### No dia a dia (já instalado)

Abra dois terminais na pasta do projeto:

```powershell
# Terminal 1: API e página pública (http://localhost:8000)
cd api
php artisan serve

# Terminal 2: painel (http://localhost:4200)
cd web
npm start
```

Opcional, em um 3º terminal: `cd api; php artisan schedule:work` roda o agendador (lembretes do WhatsApp e fila).
Em modo de teste as mensagens só ficam registradas e não são enviadas.

### Primeira vez (máquina nova ou clone novo)

Faça uma vez antes do passo anterior:

```powershell
# API
cd api
composer install                  # no Windows: composer.ps1 install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed  # cria o banco SQLite com os dados de demonstração
php artisan storage:link          # logos e fotos enviadas

# Painel
cd ../web
npm install
```

### Acessos

- **Painel:** http://localhost:4200
  - dono: `dono@demo.test` / `demo1234`
  - massagista: http://localhost:4200/massagista com `massagista@demo.test` / `demo1234` (painel só do massagista)
  - administrador da plataforma: http://localhost:4200/admin com `admin@demo.test` / `demo1234`
  - os dados estão em `api/database/seeders/DatabaseSeeder.php`
- **Página pública da demo:** http://localhost:8000/espaco-demo

### Outros comandos úteis

- **Recomeçar o banco com os dados de demonstração:** `cd api; php artisan migrate:fresh --seed`. Isso apaga tudo o que está no banco local.
- **Processar só a fila:** `php artisan queue:work`. Nos testes a fila é síncrona.
- **Banco:** em desenvolvimento é SQLite (`api/database/database.sqlite`). Para usar MySQL, ajuste `DB_*` no `api/.env`.

### Observações do ambiente (Windows)
- `composer.bat` e `vendor/bin/pint` dão "Acesso negado". Use `composer.ps1` e `php vendor/bin/pint`.
- Não salvar `.php` com `Set-Content -Encoding utf8` (PowerShell 5.1): ele grava BOM e quebra o PHP.

## Testes

```bash
cd api && php artisan test
cd web && npx ng test --watch=false
```

## Multiempresa

Cada espaço é uma `empresa`. Os models com o trait `PertenceAEmpresa` são filtrados automaticamente pela
espaço definido em `EmpresaAtual` e recebem o `empresa_id` ao serem criados. Quem define o espaço:

| Middleware | Onde | Como |
|---|---|---|
| `empresa` | área logada (`auth:sanctum`) | pelo usuário logado |
| `empresa.publica` | página `/{slug}` e `/api/publico/{slug}/…` | pelo endereço do espaço |
| `agendamento.token` | link do cliente `/a/{token}` e `/api/a/{token}/…` | pelo código do agendamento |
| — | jobs, comando `whatsapp:lembretes` e webhook | definem manualmente com `EmpresaAtual::definir()` |

Para restringir uma rota por perfil, use `->middleware('perfil:dono,recepcao')`.

## Publicação (HostGator)

Mesmo servidor e mesmo padrão da Barbearia. O site principal (`rossum.com.br`) **não é
alterado**: o sistema fica no subdomínio `app`, em `app.rossum.com.br/saas/massagista`.

| Endereço | O que é |
|---|---|
| `app.rossum.com.br/saas/massagista/painel` | Painel Angular (dono, recepção; massagista em `/painel/massagista`) |
| `app.rossum.com.br/saas/massagista/painel/admin` | Área do administrador da plataforma |
| `app.rossum.com.br/saas/massagista/{slug}` | Página de cada espaço com agendamento online |
| `app.rossum.com.br/saas/massagista/a/{token}` | Link do cliente |
| `app.rossum.com.br/saas/massagista/api` | API |

| Pasta no servidor (`/home4/adri0667`) | Conteúdo |
|---|---|
| `saas/massagista` | Laravel (código, `vendor`, `.env`), fora da pasta pública |
| `app.rossum.com.br/saas/massagista` | Conteúdo de `api/public` + link `storage` |
| `app.rossum.com.br/saas/massagista/painel` | Painel compilado (`web/dist/web/browser`) |

### Publicação automática (GitHub Actions)

`.github/workflows/publicar.yml` roda a cada push na `main` (ou à mão, em Actions › Publicar na HostGator › Run
workflow) com todos os passos no próprio arquivo, no mesmo modelo da Barbearia: testes da API e do painel (se falharem, nada é enviado) → `composer install
--no-dev` e `ng build` → `artisan down` → rsync de `api/` (com `--delete`, sem tocar em `.env`, `storage/`,
`bootstrap/cache/` e `public/`), de `api/public/` (sem `--delete`; `index.php`, `.htaccess` e `storage` do servidor
ficam intactos) e do painel → `migrate --force`, `config:cache`, `route:cache` → `artisan up` → confere `/up`.

**Para ligar (uma vez):**

1. **Repositório:** `AdrianoBianchiCros/Massagista` (já criado).
2. **Secrets** (Settings › Secrets and variables › Actions), **os mesmos valores da Barbearia**:
   - `SSH_HOST` = **IP do servidor** (`50.116.112.97`), não um domínio (com domínio, a troca para rossum.com.br
     derrubou a publicação da Barbearia); `SSH_PORT`; `SSH_USER` (`adri0667`);
   - `SSH_KEY`: a chave privada de publicação (pode ser a mesma da Barbearia; ou criar uma só para este sistema com
     `ssh-keygen -t ed25519 -f massagista-deploy -N "" -C "github-actions"` e autorizar a `.pub` no cPanel);
   - `SSH_KNOWN_HOSTS`: a **linha da chave ED25519** do servidor (saída de `ssh-keyscan -p PORTA SERVIDOR`, a linha
     `... ssh-ed25519 AAAA...`), **não** a impressão digital `SHA256:...`.
3. **Variável (opcional):** a publicação roda a cada push com os testes passando. Para desligar, criar em
   **Repository variables** (não no ambiente `producao`) `PUBLICAR_AUTOMATICO` = `false`.
4. Seguir a [primeira instalação no servidor](#primeira-instalação-no-servidor-uma-vez), que inclui rodar o workflow
   à mão uma vez (a primeira envia o `vendor` inteiro e demora mais).

**Se der erro:** "O servidor recusou a chave" → o "Autorizar" do cPanel pode não ter gravado a chave: conferir
`~/.ssh/authorized_keys` e acrescentar a linha da `.pub` à mão. "O GitHub não conseguiu abrir conexão" → firewall da
HostGator barrando o IP daquela máquina do GitHub: Re-run ou esperar 30–60 min. "SSH_KNOWN_HOSTS não confere" →
colar de novo a linha ED25519.

### Primeira instalação no servidor (uma vez)

Pelo cPanel e pelo Terminal do cPanel (ou SSH). PHP: `/opt/cpanel/ea-php83/root/usr/bin/php`.

**Atalho (feito em 27/11/2026):** o script `servidor/primeira-instalacao.sh` faz os passos 2 a 5, 7 e 9 abaixo de uma
vez, usando a Barbearia como modelo. No Terminal do cPanel: copiar o arquivo para a pasta pessoal e rodar
`bash primeira-instalacao.sh massagista`. Os passos abaixo ficam como referência do que ele faz.

1. **PHP 8.3:** o subdomínio `app.rossum.com.br` já usa PHP 8.3 no MultiPHP Manager (configurado para a
   Barbearia). Conferir; **não** usar `AddHandler` no `.htaccess` (na HostGator ele fez todo `.php` responder 404).
2. **Banco MySQL** (cPanel › Bancos de dados MySQL): criar `adri0667_massagista` e dar ao usuário `adri0667_abianchi`
   (ou a um usuário novo) **todos os privilégios** nele.
3. **Pastas** (a publicação nunca envia `storage/` nem `bootstrap/cache/`, por isso são criadas aqui):
   ```bash
   cd /home4/adri0667/saas && mkdir -p massagista/bootstrap/cache massagista/storage/logs \
     massagista/storage/app/public massagista/storage/app/private \
     massagista/storage/framework/cache/data massagista/storage/framework/sessions massagista/storage/framework/views
   mkdir -p /home4/adri0667/app.rossum.com.br/saas/massagista/painel
   ```
4. **`.env`** em `/home4/adri0667/saas/massagista/.env` (copiar o `.env` da Barbearia e trocar o que muda):
   - `APP_NAME=Massagista`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://app.rossum.com.br/saas/massagista`;
   - `APP_KEY`: gerar um novo no PC com `cd api; php artisan key:generate --show` (não reaproveitar o da Barbearia);
   - `DB_CONNECTION=mysql`, `DB_DATABASE=adri0667_massagista`, `DB_USERNAME`, `DB_PASSWORD="..."` (**entre aspas**);
   - `FRONTEND_URL=https://app.rossum.com.br`, `PAINEL_URL=https://app.rossum.com.br/saas/massagista/painel`,
     `QUEUE_CONNECTION=database`;
   - e-mail pelo Titan, igual à Barbearia (`MAIL_HOST=smtp.titan.email`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps`,
     `MAIL_USERNAME=nao-responda@abianchitech.com`, `MAIL_PASSWORD='senha de app'` entre aspas simples,
     `MAIL_FROM_ADDRESS` igual ao usuário, `MAIL_FROM_NAME="Massagista"`);
   - `PLATAFORMA_*` (contrato e rodapé legal), `PIX_CHAVE`, `PIX_RECEBEDOR`, `PIX_CIDADE`, `WHATSAPP_DRIVER=log`;
5. **`index.php` e `.htaccess` públicos** em `/home4/adri0667/app.rossum.com.br/saas/massagista/` (o workflow
   nunca os sobrescreve): copiar de `api/public/` e ajustar:
   - no `index.php`, trocar os três `__DIR__.'/../` por `__DIR__.'/../../../saas/massagista/`
     (`storage/framework/maintenance.php`, `vendor/autoload.php` e `bootstrap/app.php`);
   - no `.htaccess`, logo depois de `RewriteEngine On`: `RewriteBase /saas/massagista/`.
6. **Primeira publicação:** rodar o workflow à mão (Actions › Publicar na HostGator › Run workflow). Ele cria as
   pastas que faltarem, envia código, `vendor`, pasta pública e painel e roda as migrations no banco novo.
7. **Link `storage`** (logos e fotos enviadas; o `php artisan storage:link` não serve nessa estrutura):
   ```bash
   ln -s /home4/adri0667/saas/massagista/storage/app/public /home4/adri0667/app.rossum.com.br/saas/massagista/storage
   ```
8. **Permissões:** 755 nas pastas e 644 nos arquivos (`storage` e `bootstrap/cache` graváveis pelo usuário).
9. **Cron:** nada a fazer. A linha única de todos os SaaS (README do Admin, "Cron único") já roda o agendador de
   cada pasta em `/home4/adri0667/saas/` (lembretes de WhatsApp e fila de e-mails).
10. **Administrador da plataforma:**
    `cd /home4/adri0667/saas/massagista && /opt/cpanel/ea-php83/root/usr/bin/php artisan admin:criar SEU@EMAIL "Seu Nome"`.
11. **Conferir:** `https://app.rossum.com.br/saas/massagista/up` mostra "Application up"; entrar em
    `/saas/massagista/painel/admin` e cadastrar o primeiro espaço. Não usar `--seed` em produção.

**HTTPS:** o AutoSSL do subdomínio `app` já cobre `/saas/massagista` (a Meta exige HTTPS no webhook do WhatsApp:
`https://app.rossum.com.br/saas/massagista/api/webhooks/whatsapp`).

Depois de mudar o `.env` no servidor, sempre rodar `config:clear` e `config:cache`: com o cache ligado, o Laravel ignora o `.env`.
