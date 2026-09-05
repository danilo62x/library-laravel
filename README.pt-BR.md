# Biblioteca / Laravel 11 + Blade

[Read in English](./README.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Grátis](https://img.shields.io/badge/pre%C3%A7o-gr%C3%A1tis-brightgreen)

Uma biblioteca pública com os dois lados, feita em Laravel 11, Blade, Alpine.js e Tailwind CSS v4: o acervo onde o leitor busca e reserva, e o balcão onde o bibliotecário empresta, recebe devolução e acerta multa. Disponibilidade nunca é um campo gravado — é a contagem de exemplares sem empréstimo ativo, então uma devolução muda o acervo na hora. O prazo sai do perfil do leitor, a renovação é recusada enquanto alguém espera na fila de reserva, a multa é calculada no instante em que você olha e mostra a memória do cálculo linha a linha, e o exemplar devolvido promove automaticamente o próximo da fila. Sessenta obras, cento e quarenta e quatro exemplares, quarenta e cinco leitores e duzentos e vinte empréstimos vêm como dados de exemplo, gerados em PHP e persistidos em `localStorage`, sem banco de dados nenhum.

Prévia ao vivo: https://template.dev.br/preview/library-laravel/

## Telas incluídas

17 telas, cobrindo o acervo público e a área autenticada:

- Início: busca em destaque, novidades no acervo, mais emprestados, coleções em destaque, horário e unidades
- Acervo: busca por título, autoria ou ISBN com filtros de assunto, idioma, ano e só disponíveis
- Obra: ficha, sinopse, assuntos, **a lista de exemplares com tombo e situação**, botão de reservar e obras relacionadas
- Minha estante: empréstimos ativos com prazo e atraso, reservas na fila com a sua posição, histórico e multas em aberto
- Como funciona: prazos por perfil, regras de renovação, a tabela da multa e um FAQ em acordeão
- Entrar e Criar conta: telas de autenticação em layout próprio
- Visão geral: empréstimos hoje, devoluções, atrasados, multa em aberto, gráfico de circulação por dia, obras mais emprestadas e atrasos críticos
- Circulação: três abas — **Emprestar** (leitor → exemplar, aplicando o prazo do perfil), **Devolver** (calcula a multa e faz a fila andar) e **Renovar** (recusa quando há reserva esperando)
- Acervo (balcão): CRUD de obras — ISBN, título, autoria, editora, ano, assuntos, idioma, valor de reposição
- Obra (balcão): abas de ficha, exemplares (tombo, situação, baixa) e histórico de circulação
- Leitores: CRUD com perfil, situação, itens em mãos e débito
- Reservas: a fila de cada obra, posição, prazo de retirada e expiração
- Multas: em aberto, pagas e isentas, cada uma com a memória do cálculo e a ação de baixa
- Relatórios: circulação por mês, por assunto e por perfil; atraso médio; acervo parado
- Configurações: perfil, biblioteca, regras (prazos, multa/dia, validade da reserva), tema e idioma
- 404

## O que faz disto uma biblioteca, e não um admin genérico

- **Obra × exemplar.** A obra (ISBN) é a ficha bibliográfica; o exemplar é o objeto físico, com número de tombo e situação próprios — no acervo, emprestado, em manutenção, extraviado. A disponibilidade é a contagem de exemplares livres, nunca um campo gravado.
- **Prazo por perfil do leitor.** Aluno 7 dias / 2 renovações, professor 21 / 4, comunidade 14 / 1. O balcão vê qual regra produziu o vencimento, não só a data. Vencimento que cai num domingo passa para segunda, e a tela diz isso.
- **Renovação bloqueada por reserva.** Se a obra tem fila, a renovação é recusada e a mensagem informa quantos leitores estão esperando.
- **Multa derivada.** `dias de atraso × valor/dia`, com teto no valor de reposição da obra e isenção para o perfil que a tiver. Nunca gravada: refeita na data consultada, com a memória do cálculo linha a linha.
- **Fila de reservas com validade.** Quando um exemplar volta, a primeira reserva da fila vira "disponível para retirada" e vale N dias; vencida, expira e a vez passa para a próxima pessoa. É função pura sobre a data recebida, então a mesma devolução reproduz sempre a mesma fila.

## Tecnologias

- Laravel 11 em PHP 8.2+, com componentes e layouts Blade
- Alpine.js 3 (e o plugin collapse) nas partes interativas
- Tailwind CSS v4 compilado pelo Vite 6
- Rotas no servidor, nomeadas, com middleware de autenticação fictícia
- i18n no cliente com três idiomas (pt-BR, en, es)
- ApexCharts 5
- Manifest e service worker para o PWA instalável

## Requisitos

- PHP 8.2 ou mais novo, com Composer
- Node.js 18 ou mais novo
- npm

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run dev
php artisan serve
```

Não precisa de banco: os dados de exemplo ficam em `app/Support/` e a autenticação por sessão é simulada por middleware. Conta de demonstração:

- `bibliotecario@acervo.com` / `demo123`

Qualquer e-mail e senha não vazios entram; o par acima é a conta sugerida na tela de login e a dona dos dados de exemplo.

## Build de produção

```bash
npm run build
```

Compila os assets em `public/build`. Sirva a aplicação com qualquer servidor com PHP.

## Estrutura do projeto

```
app/
├── Http/Controllers/  SiteController, AppController, AuthController
├── Http/Middleware/   AuthenticateMock, RedirectIfAuthenticated
└── Support/           LbData (os dados de exemplo) e MockUsers
resources/
├── js/                app.js (stores, consultas derivadas e magics do Alpine), i18n.js, locales/
└── views/{layouts,components,pages}/
routes/web.php
```

`LbData` monta obras, exemplares, leitores, empréstimos, reservas e multas em PHP e entrega tudo para a página como JSON. O que é derivado — disponibilidade, atraso, a multa e a memória do cálculo, a fila de reserva — mora em `LBQ`, dentro de `resources/js/app.js`, como funções puras que recebem o "agora" por parâmetro: a página inteira é calculada no mesmo instante.

## Tema e customização

O Tailwind CSS v4 é configurado no CSS, não num arquivo de configuração JavaScript. A folha de estilo importa o Tailwind, declara a variante dark e define os tokens dentro de `@theme`: a família Outfit, breakpoints extras e a rampa de cor da marca (`--color-brand-25` até `--color-brand-950`). Os tokens semânticos de superfície usam o prefixo `--tx-`. O modo escuro é uma classe no elemento raiz, alternada em tempo de execução e persistida. Cor e ícone de assunto são dados, então acrescentar um assunto é mudança de dado, não de template.

## Internacionalização

São três idiomas: português do Brasil, inglês e espanhol. O idioma do navegador é detectado na primeira visita e o seletor do cabeçalho guarda a escolha. Os plurais seguem as regras CLDR do idioma ativo, então as contagens saem certas nos três. Datas, moeda e durações são formatadas por idioma.

## O mesmo sistema em outras stacks

O mesmo sistema existe em cinco stacks, todas com as mesmas telas e a mesma identidade visual, e todas gratuitas:

- React 19: https://github.com/danilo62x/library-react
- Vue 3.5: https://github.com/danilo62x/library-vue3
- Angular 19: https://github.com/danilo62x/library-angular
- HTML estático: https://github.com/danilo62x/library-html

O catálogo completo de templates grátis e pagos está em https://template.dev.br

## Apoie o projeto

Este template é gratuito e licenciado MIT. Se ele te poupou tempo, você pode apoiar o trabalho com uma doação em https://template.dev.br/doar?template=library-laravel

## Licença

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
