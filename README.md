# MeuMotor

MeuMotor é uma aplicação Laravel para organizar veículos, acompanhar despesas e programar lembretes de manutenção. A ideia começou com foco em troca de óleo e evoluiu para um histórico geral de custos e cuidados do veículo.

## Funcionalidades

- Cadastro, edição e listagem de veículos associados à conta do usuário.
- Catálogo de tipos de veículo, marcas e modelos, com selects encadeados e opção de informar manualmente itens ausentes.
- Registro de despesas com categoria, descrição, valor, data, quilometragem e observações. Categorias incluem abastecimento, troca de óleo, manutenção, reparo, pneus, seguro, impostos/documentação e outros.
- Abastecimentos podem registrar litros e marcar tanque cheio; marcar tanque cheio exige litros e quilometragem para permitir cálculos de consumo posteriores.
- Consumo de combustível calculado entre abastecimentos válidos de tanque cheio, com média ponderada e gráfico de evolução na página de despesas do veículo.
- Anexos privados nas despesas (PDF, JPG, PNG e WebP), guardados no Azure Blob Storage e acessíveis apenas pelo usuário autenticado.
- Atualização da quilometragem do veículo a partir dos lançamentos, sem substituir uma leitura maior por uma menor.
- Histórico de quilometragem por veículo combina leituras dos gastos com leituras manuais sem duplicar despesas; leituras manuais podem ser adicionadas, editadas ou excluídas, e o histórico mostra a distância desde a leitura anterior.
- Gráfico de linha da evolução da quilometragem por veículo, mostrado quando há pelo menos duas leituras.
- Lembretes por data, quilometragem ou ambos, com opção para editar, concluir ou excluir.
- E-mails de manutenção enviados para lembretes não concluídos com data prevista para hoje ou anterior. `notified_at` evita reenvios.
- Painel com totais, lembretes urgentes, gastos recentes e gráficos de gastos mensais e por categoria nos últimos seis meses.
- Filtro de despesas por veículo no painel. Ele controla os totais financeiros, os gráficos e os gastos recentes; quantidade de veículos e lembretes continuam mostrando a garagem toda.
- Área geral de despesas com filtros por veículo, categoria e período, resumo dos resultados, maiores despesas agrupadas por descrição e comparação de gastos por veículo. Os gráficos usam os filtros e mostram os últimos seis meses quando não há período definido.
- Exportação do histórico de despesas para `.xlsx`, com opção de exportar todos os veículos ou apenas o veículo selecionado.
- Interface em português, modo claro/escuro/sistema e confirmação por senha antes de excluir a conta.
- Foto de perfil configurável nas opções da conta, armazenada no container privado `images` do Azure Blob Storage com acesso autenticado.
- Foto principal opcional para cada veículo, enviada, substituída ou removida pela tela de edição e exibida na garagem e nas despesas do veículo.

## Tecnologias

- PHP 8.2.12 e Laravel 12.
- Livewire 3, Volt e Flux para autenticação, configurações e componentes.
- Blade, CSS próprio em `public/css` e JavaScript próprio em `public/js`.
- Vite, Tailwind CSS 4 e Chart.js para os gráficos do painel.
- Docker multi-stage com PHP 8.2, Apache, Composer e Node.js para montar a imagem; Docker Compose inicia a aplicação localmente.
- Laravel Excel `3.1.70` para gerar planilhas. Essa versão é usada por compatibilidade com PHP 8.2; a linha 3.1 é legada e recebe apenas correções de segurança.
- Azure Blob Storage por meio do driver `azure-oss/storage-blob-laravel` para comprovantes de despesas.
- SQLite no `.env.example`; o Laravel também pode usar PostgreSQL ou outro banco suportado.

## Anexos de despesas no Azure Blob Storage

Crie um container privado no Azure Blob Storage e configure no `.env` a connection string da conta e o nome do container. O `.env.example` mostra os nomes das variáveis, sem credenciais:

```dotenv
AZURE_STORAGE_CONNECTION_STRING=
AZURE_STORAGE_CONTAINER=expense-attachments
AZURE_IMAGES_CONTAINER=images
```

Comprovantes ficam no container privado `expense-attachments`; fotos de perfil e fotos de veículos ficam no container privado `images`. As fotos usam os prefixos `users/{id}/profile/` e `users/{id}/vehicles/{vehicle_id}/`. Arquivos são servidos por rotas autenticadas. O limite atual é de cinco comprovantes por despesa, com até 10 MB cada, nos formatos PDF, JPG, PNG e WebP, e de uma foto por veículo, com até 5 MB nos formatos JPG, PNG e WebP. Não versione nem compartilhe a connection string.

## Requisitos

- PHP 8.2 ou superior, com extensões usuais do Laravel e as extensões `zip`, `xml`, `gd`, `iconv`, `simplexml`, `xmlreader` e `zlib` para a exportação Excel.
- Composer.
- Node.js e npm.
- Um banco de dados suportado pelo Laravel.

## Instalação local

Na raiz do projeto, instale as dependências:

```bash
composer install
npm install
```

Crie o arquivo `.env` e gere a chave da aplicação:

```bash
cp .env.example .env
php artisan key:generate
```

No Windows PowerShell, use:

```powershell
Copy-Item .env.example .env
```

No `.env`, configure `APP_NAME=MeuMotor`, `APP_URL` e os dados do banco. O exemplo usa SQLite. Se o arquivo ainda não existir, crie-o:

```bash
touch database/database.sqlite
```

No PowerShell:

```powershell
New-Item -ItemType File -Path database/database.sqlite
```

Rode as migrations e cadastre os tipos iniciais de veículo:

```bash
php artisan migrate
php artisan db:seed --class=VehicleTypeSeeder
```

O `DatabaseSeeder` também cria um usuário de demonstração `test@example.com`; use-o apenas em ambiente local. Nunca compartilhe nem versione o `.env`, que pode conter credenciais.

Para iniciar todos os serviços de desenvolvimento definidos no Composer:

```bash
composer run dev
```

Esse comando inicia o servidor Laravel, o Vite, um listener de fila e o painel de logs. Como alternativa, execute em terminais separados:

```bash
php artisan serve
npm run dev
```

Abra a URL mostrada pelo `artisan serve` e crie uma conta pela tela de cadastro.

## Execução local com Docker

O `Dockerfile` monta uma imagem com as dependências PHP de produção e os arquivos de frontend compilados. O `docker-compose.yml` usa essa imagem para executar a aplicação localmente na porta `8080`. O banco Supabase e o Azure Blob Storage continuam sendo serviços externos; o Compose não inicia containers para eles.

Pré-requisitos: Docker Desktop instalado e iniciado, além de um arquivo `.env` configurado com a chave da aplicação, banco de dados e serviços externos. O Compose carrega esse arquivo no container em tempo de execução; ele não é copiado para a imagem.

No PowerShell, na raiz do projeto, execute:

```powershell
$env:COMPOSE_DISABLE_ENV_FILE = '1'
docker compose up --build
```

`COMPOSE_DISABLE_ENV_FILE` impede que o Compose tente interpretar as variáveis do `.env` para interpolação do próprio arquivo Compose. O `env_file` do serviço usa o formato `raw`, então valores como senhas com `$` são preservados ao serem carregados no container. Mantenha esse terminal aberto e acesse [http://localhost:8080](http://localhost:8080).

Para encerrar, pressione `Ctrl+C` no terminal e execute:

```powershell
docker compose down
Remove-Item Env:COMPOSE_DISABLE_ENV_FILE
```

Como não há volume montado para o código, alterações nos arquivos da aplicação exigem reconstruir e iniciar a imagem novamente com `docker compose up --build`. Para desenvolvimento com atualização ao vivo do Vite, use o fluxo sem Docker descrito acima (`composer run dev`).

### Publicação no Render

O Render pode construir a aplicação diretamente pelo `Dockerfile`; o Compose é destinado ao uso local. Crie um Web Service com runtime Docker, usando `./Dockerfile`. O Apache escuta na porta `10000`, que é a porta configurada na imagem. Consulte a [documentação de deploy com Docker do Render](https://render.com/docs/docker).

Cadastre as variáveis de produção no painel do Render, incluindo as configurações do Laravel, conexão PostgreSQL do Supabase e Azure Blob Storage. Não envie o `.env` para a imagem nem publique credenciais no repositório. Configure `APP_ENV=production`, `APP_DEBUG=false` e `APP_KEY` com uma chave válida de produção. Execute as migrations de produção com `php artisan migrate --force` antes de disponibilizar a versão atualizada.

O container inicia o Apache; ele não inicia o scheduler do Laravel. Para enviar lembretes por e-mail em produção, configure um processo agendado compatível com o plano de hospedagem para executar `php artisan schedule:run` a cada minuto. Verifique os limites atuais do plano gratuito do Render antes de depender dele para tarefas agendadas ou disponibilidade contínua.

## Catálogo FIPE de veículos

As tabelas `vehicle_types`, `vehicle_makes` e `vehicle_models` guardam os tipos, marcas e modelos. O `VehicleTypeSeeder` cria `Carro` (`carro`) e `Moto` (`moto`). O catálogo pode ser preenchido pela API de terceiros [fipe.parallelum.com.br](https://fipe.parallelum.com.br/api/v2); ela não é um endpoint oficial da Fundação FIPE.

As configurações ficam no `.env`:

```dotenv
FIPE_API_BASE_URL=https://fipe.parallelum.com.br/api/v2
FIPE_API_TOKEN=
```

Depois de cadastrar os tipos, rode:

```bash
php artisan vehicles:sync-catalog
```

O comando sincroniza carros e motos em lotes e usa `updateOrCreate`, então pode ser executado novamente após uma interrupção sem duplicar as mesmas marcas/modelos. A sincronização pode levar alguns minutos, depende de acesso à internet e não remove registros antigos.

**Estado registrado no banco de desenvolvimento em 19/12/2026:** 109 marcas e 676 modelos de carros; nenhuma marca ou modelo de moto. A importação estava parcial nessa data. Esses números descrevem apenas aquele banco e podem mudar após uma nova sincronização.

## Painel e relatórios

O filtro no painel usa o parâmetro `vehicle` na URL. Sem seleção, os dados financeiros consideram todos os veículos do usuário. Com um veículo selecionado, os cartões financeiros, gráficos e gastos recentes são filtrados por ele. A contagem da garagem e os lembretes permanecem gerais.

O botão **Exportar Excel** envia diretamente a opção atualmente escolhida, mesmo que **Aplicar filtro** ainda não tenha sido clicado. O relatório inclui data, veículo, categoria, descrição, valor, quilometragem e observações; exporta o histórico completo, não apenas os seis meses dos gráficos. A rota autenticada é `GET /reports/expenses/export` (`reports.expenses.export`). O controller confere a propriedade do veículo e limita as despesas ao usuário autenticado.

## E-mail e agendamento de lembretes

Configure o SMTP no `.env` com `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` e `MAIL_FROM_NAME`. Para Gmail, use uma senha de app quando a conta exigir autenticação em dois fatores. Não coloque senhas reais no README ou no `.env.example`.

O comando `maintenance-reminders:send-due` envia e-mails de lembretes ativos cuja data prevista é hoje ou anterior. O agendamento roda diariamente às 08:00 no fuso `America/Sao_Paulo`, definido em `routes/console.php`. Para executar o scheduler localmente:

```bash
php artisan schedule:work
```

Em produção, configure o cron para executar `php artisan schedule:run` a cada minuto. Para disparar manualmente durante o desenvolvimento:

```bash
php artisan maintenance-reminders:send-due
```

O comando só envia registros ainda não notificados e marca `notified_at` após o envio. Configure `APP_URL` corretamente para que os links do e-mail apontem para o site implantado. Os templates ficam em `resources/views/emails`; a logo está em `public/images/minha-logo.png`.

## Estrutura principal

| Caminho | Responsabilidade |
| --- | --- |
| `app/Models` | Veículos, despesas, leituras manuais de quilometragem, lembretes e catálogo |
| `app/Http/Controllers/VehicleOdometerReadingController.php` | Histórico e gerenciamento das leituras manuais de quilometragem |
| `app/Services/FuelConsumptionCalculator.php` | Cálculo do consumo em km/L entre abastecimentos de tanque cheio |
| `app/Http/Controllers` | Painel, veículos, despesas, lembretes e download dos relatórios |
| `app/Exports` | Exportação de despesas para Excel |
| `app/Console/Commands` | Sincronização FIPE e envio de e-mails |
| `app/Notifications` | Notificações de manutenção por e-mail |
| `database/migrations` | Estrutura das tabelas e índices |
| `database/seeders` | Tipos de veículos iniciais |
| `routes/web.php` | Rotas autenticadas e rotas do produto |
| `routes/console.php` | Agendamento do envio de lembretes |
| `resources/views/dashboard.blade.php` | Painel e filtro de despesas |
| `resources/views/vehicles` | Garagem, despesas e lembretes por veículo |
| `resources/views/vehicles/odometer` | Histórico de quilometragem e formulários de leitura manual |
| `resources/views/maintenance-reminders` | Visão geral dos lembretes |
| `resources/views/livewire/settings` | Perfil, senha, aparência e exclusão de conta |
| `public/css/styles.css` | Estilos globais próprios |
| `public/css/components` | Estilos específicos de cada tela e modo escuro |
| `public/js/scripts.js` | JavaScript global |
| `public/js/components` | JavaScript específico das telas |
| `public/js/components/odometer.js` | Gráfico da evolução da quilometragem |
| `resources/js/app.js` | Bootstrap do Vite e carregamento do Chart.js |

As consultas e ações de veículos, despesas, lembretes e exportações são limitadas aos dados do usuário autenticado.

## Próximos passos

1. Retomar a sincronização do catálogo FIPE e verificar a cobertura de motos.
2. Conferir manualmente o filtro e a exportação Excel para todos os veículos e para um veículo específico.
3. Validar o envio de e-mail e o scheduler no ambiente em que o MeuMotor será publicado.
