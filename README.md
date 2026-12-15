# Lacre, de você para você

O Lacre é um site para escrever cartas para o futuro. Você escreve hoje, escolhe a data, e o Lacre guarda a carta até lá. No dia certo, ela chega por e-mail, para você ou para outra pessoa.

## O que dá para fazer

- **Escrever com ou sem conta.** Sem conta basta confirmar o e-mail. Com conta, as cartas ficam num painel.
- **Enviar para você ou para outra pessoa.** Quem recebe só fica sabendo na data.
- **Selar a carta.** Depois de selada, nem você consegue reler ou editar até a entrega.
- **Metas e previsões.** Liste o que espera cumprir. Quando a carta abrir, marque o que deu certo e responda ao seu eu do passado com uma nova carta.
- **Data surpresa.** Escolha um intervalo, como "entre 1 e 3 anos", e o Lacre sorteia o dia.
- **Mensagem de voz.** Grave até 3 minutos de áudio junto com a carta.
- **Imagens.** Anexe até 5 fotos.
- **Cápsula em grupo.** Uma turma, família ou casal escreve mensagens que só são abertas juntas, numa data combinada.

O e-mail de entrega traz um link e a carta é aberta numa página própria, com o envelope se abrindo.

## Privacidade

- O texto das cartas, as metas e as mensagens das cápsulas ficam criptografados no banco.
- Os anexos ficam numa pasta privada, que só abre com o link da carta.
- Os links de confirmação expiram em 48 horas.
- Não existe mural público: toda carta é privada.

## Tecnologias

Laravel 12 (PHP 8.4), Inertia + Vue 3, TypeScript, Tailwind e SQLite.

## Rodar no seu computador

É preciso ter PHP 8.4, Composer e Node 22.

```bash
git clone https://github.com/Jefferson9246/carta-futuro.git
cd carta-futuro
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Depois, deixe estes comandos rodando, cada um num terminal:

```bash
php artisan serve          # site em http://localhost:8000
npm run dev                # interface com recarga automática
php artisan queue:listen   # fila de envio de e-mails
php artisan schedule:work  # entrega das cartas e abertura das cápsulas
```

- **Contas de teste:** `test@example.com` e `admin@example.com` (esta com acesso ao painel de administração), senha `password`.
- **E-mails:** nenhum é enviado de verdade. Eles vão para `storage/logs/laravel.log`, inclusive os links de confirmação.

## Testes

```bash
php artisan test
```

## Colocar no ar

A pasta [`deploy/oracle`](deploy/oracle/README.md) tem scripts e um passo a passo para publicar o Lacre numa máquina gratuita da Oracle Cloud.
