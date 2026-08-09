# HelpBridge

HelpBridge is a Laravel 12 MVP for matching foreign residents who need daily-life support with Japanese helpers.

## Stack

- Laravel 12
- PHP 8.4
- PostgreSQL 17
- Blade
- Tailwind CSS
- Laravel Breeze
- Docker Compose
- Mailpit

## Setup

```bash
cp .env.example .env
docker compose build app
docker compose up -d db mailpit app web node
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate:fresh --seed
```

For subsequent development sessions, start the containers and open the app in
your default browser with:

```bash
./scripts/dev
```

On the first run, this command also creates `.env`, installs Composer
dependencies, generates the application key, and runs pending migrations.

Open the app:

- App: http://localhost:8080
- Vite: http://localhost:5173
- Mailpit: http://localhost:8025

Seed users:

- `test@example.com` / `password`
- `helper@example.com` / `password`

## iOS App Development

iOS アプリは Laravel API をバックエンドとして使う SwiftUI クライアントです。
Swift ソースは `ios/HelpBridgeiOS` にあります。

### 1. Laravel API を起動する

まず Docker で Laravel 側を起動します。

```bash
cd /Users/kazuki/develop/App/HelpBridge
docker compose up -d db mailpit app web node
```

API は次の URL で待ち受けます。

- Web: http://localhost:8080
- API: http://127.0.0.1:8080/api
- Mailpit: http://localhost:8025

### 2. Xcode プロジェクトを作成する

Xcode で新しい iOS App プロジェクトを作成します。

1. `File > New > Project...` を選ぶ
2. `iOS > App` を選ぶ
3. Product Name に `HelpBridgeiOS` を入力する
4. Interface は `SwiftUI` を選ぶ
5. Language は `Swift` を選ぶ
6. 保存先に `/Users/kazuki/develop/App/HelpBridge/ios` を選ぶ

作成後、生成されたプロジェクトに `ios/HelpBridgeiOS/*.swift` を追加します。
既存のテンプレート `ContentView.swift` は不要です。

### 3. シミュレータで実行する

Xcode で `HelpBridgeiOS` ターゲットを選び、iPhone シミュレータを選択して Run します。
ログイン画面では次の seed ユーザーを使えます。

```text
test@example.com / password
helper@example.com / password
```

シミュレータでは `http://127.0.0.1:8080/api` が Mac 上の Docker に接続されます。
実機 iPhone で確認する場合は、`ios/HelpBridgeiOS/APIClient.swift` の `baseURL` を Mac の LAN IP に変更してください。
例: `http://192.168.1.10:8080/api`

## Common Commands

```bash
docker compose exec app php artisan test
docker compose exec app php artisan migrate:fresh --seed
docker compose run --rm node npm run build
```

## Railway Deployment

This repository includes a production Dockerfile and `railway.toml` for Railway.
The local Docker Compose development environment remains unchanged.

### Railway Services

Create these services in one Railway project:

- App service: this Laravel repository, connected to GitHub `main`
- PostgreSQL service: Railway PostgreSQL

Only the App service needs a public domain. Viewers access the generated public URL and do not need a GitHub account.

### App Service Variables

Set these variables on the Laravel App service. Railway supplies `PORT` and
`RAILWAY_PUBLIC_DOMAIN`; the application uses both automatically. Do not commit
real values to Git.

```dotenv
APP_NAME=HelpBridge
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_LOCALE=ja
APP_FALLBACK_LOCALE=ja
APP_FAKER_LOCALE=en_US

DATABASE_URL=${{Postgres.DATABASE_URL}}

LOG_CHANNEL=stderr
LOG_STDERR_FORMATTER=Monolog\Formatter\JsonFormatter
LOG_LEVEL=info

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=log
VITE_APP_NAME="${APP_NAME}"
```

Generate `APP_KEY` locally with:

```bash
docker compose exec app php artisan key:generate --show
```

### Railway Settings

`railway.toml` configures:

- Dockerfile builder: root `Dockerfile`
- Pre-deploy command: `sh railway/predeploy.sh` (`php artisan migrate --force`)
- Start command: `sh railway/start.sh`
- Healthcheck path: `/up`
- Healthcheck timeout: `300`

The start script creates the public storage symlink, generates Laravel config/route/view caches, and runs Laravel on Railway's injected `PORT` variable:

```bash
php artisan serve --host=0.0.0.0 --port="${PORT}"
```

### Deployment Steps

1. Push this repository to GitHub.
2. In Railway, create a new project.
3. Add a PostgreSQL service.
4. Add a new service from the GitHub repository and select the `main` branch.
5. Add the App service variables listed above.
6. In the App service Networking settings, generate a public domain.
7. Deploy. Future pushes to `main` will trigger automatic deployments.

Railway will use the root `Dockerfile`, run `railway/predeploy.sh`, and then start the app with `railway/start.sh`.

`APP_URL` is optional on Railway: when it is absent, HelpBridge builds the URL
from Railway's `RAILWAY_PUBLIC_DOMAIN`. Set `APP_URL` explicitly only when using
a custom domain. The database configuration also accepts Railway's individual
`PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER`, and `PGPASSWORD` variables when a
`DATABASE_URL` reference is not used.

### Migrations

Migrations are run by the Railway pre-deploy command:

```bash
php artisan migrate --force
```

This runs before the new deployment is made active. If migrations fail, the deployment fails instead of starting a partially updated app. The pre-deploy command intentionally only performs database work because Railway runs it in a separate container whose filesystem changes are not persisted to the app container.

You can also run migrations manually with Railway CLI after linking the project:

```bash
railway run --service "App service" php artisan migrate --force
```

### Healthcheck

Laravel exposes `/up` from `bootstrap/app.php`. Railway uses this path to verify the app returns HTTP `200` before activating the deployment.

### Public Storage Notes

The container filesystem on Railway is ephemeral. Files written to `storage/app/public` may disappear across deployments or restarts unless you attach persistent storage.

For this MVP:

- Do not rely on local public storage for important user uploads in production.
- If public uploads become required, add a Railway volume or move files to object storage later.
- `php artisan storage:link` is run during pre-deploy/start so the symlink exists inside the container, but it does not make files persistent.

### Local Production Docker Check

After setting appropriate environment variables, the production image can be checked locally:

```bash
docker build -t helpbridge-railway .
docker run --rm -p 8081:8080 \
  -e PORT=8080 \
  -e APP_ENV=production \
  -e APP_DEBUG=false \
  -e APP_KEY=base64:... \
  -e APP_URL=http://localhost:8081 \
  -e DB_CONNECTION=pgsql \
  -e DB_URL=postgresql://helpbridge:secret@host.docker.internal:5432/helpbridge \
  helpbridge-railway
curl http://localhost:8081/up
```

## MVP Scope

- Breeze authentication
- shared user profile attributes
- help request CRUD
- help request search by location, language, and status
- applications from any user except the request owner
- request owner acceptance of one applicant
- open to matched to completed workflow
- request-scoped messages
- post-completion reviews
- policies, form requests, services, repositories, factories, seeders, resources
