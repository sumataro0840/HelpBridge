# HelpBridge

HelpBridge is a Laravel 12 MVP for matching foreign residents who need daily-life support with Japanese helpers.

## Stack

- Laravel 12
- PHP 8.4
- PostgreSQL 17
- React 19 + TypeScript (primary request flow)
- React Native 0.86 + Expo SDK 57 (iOS / Android)
- Blade (legacy screens during incremental migration)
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
```bash
docker compose up -d
cd mobile
npx expo start --go --ios
```

For subsequent development sessions, start the containers and open the app in
your default browser with:

```bash
./scripts/dev
```

On the first run, this command also creates `.env`, installs Composer
dependencies, generates the application key, and runs pending migrations.

Open the app:

- React app: http://localhost:8080/app
- Legacy Blade screens: existing Laravel routes such as http://localhost:8080/help-requests
- Vite: http://localhost:5173
- Mailpit: http://localhost:8025

Seed users:

- `test@example.com` / `password`
- `helper@example.com` / `password`

## React Native app development

The primary mobile client lives in `mobile/`. It is an Expo SDK 57 TypeScript
app that targets iOS and Android from the same source. The current mobile flow
includes registration/login, a secure persisted session, help-request listing,
details, creation, applications, public messages, completion, and the five
supported interface locales.

### 1. Start Laravel

```bash
./scripts/dev
```

The mobile app uses these defaults when `EXPO_PUBLIC_API_URL` is absent:

- iOS Simulator: `http://127.0.0.1:8080/api`
- Android Emulator: `http://10.0.2.2:8080/api`

For a physical device, create `mobile/.env.local` and use the Mac's LAN IP:

```dotenv
EXPO_PUBLIC_API_URL=http://192.168.1.10:8080/api
```

The phone and Mac must be on the same network. Do not put secrets in an
`EXPO_PUBLIC_*` variable; Expo embeds these values into the client bundle.

### 2. Install and run the mobile client

```bash
npm --prefix mobile ci
npm run mobile:start
```

Scan the QR code with Expo Go, or run a simulator/emulator directly:

```bash
npm run mobile:ios
npm run mobile:android
```

Bearer tokens are stored with Expo SecureStore (iOS Keychain and Android
Keystore-backed storage). Laravel stores only SHA-256 token hashes. Each login
creates an independent device token, so logging in on mobile no longer logs out
the React web client.

### 3. Configure EAS and build both platforms

The repository includes `mobile/eas.json` profiles for development, iOS
Simulator, internal preview, and production builds. Before the first remote
build, set the final bundle/application identifiers in `mobile/app.json`, then
link the project to your Expo account:

```bash
cd mobile
npx eas-cli@latest login
npx eas-cli@latest init
```

Set `EXPO_PUBLIC_API_URL` in the EAS `preview` and `production` environments to
the HTTPS Railway URL, for example:

```bash
npx eas-cli@latest env:set --name EXPO_PUBLIC_API_URL \
  --value https://your-helpbridge-service.up.railway.app/api \
  --environment preview --visibility plaintext
npx eas-cli@latest env:set --name EXPO_PUBLIC_API_URL \
  --value https://your-helpbridge-service.up.railway.app/api \
  --environment production --visibility plaintext
```

Build an installable internal preview or store-ready binaries:

```bash
npx eas-cli@latest build --platform all --profile preview
npx eas-cli@latest build --platform all --profile production
```

`eas build` is intentionally not part of the unattended local check loop: it
uses an external account, build quota, and signing credentials. iOS device and
App Store builds require Apple signing access; Google Play publication requires
a Google Play developer account. Creating the binaries does not publish them.

## Legacy SwiftUI client

既存iOSアプリは Laravel API をバックエンドとして使う SwiftUI クライアントです。
Swift ソースは `ios/HelpBridgeiOS` にあります。
段階移行中は動作確認用として保持し、React Nativeクライアントが同等機能を持った時点で置き換えます。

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
docker compose run --rm node npm run typecheck
docker compose run --rm node npm run build
npm --prefix mobile run typecheck
npm --prefix mobile run doctor
npm --prefix mobile run export
sh scripts/check.sh fast
sh scripts/check.sh full
sh scripts/check.sh railway
```

## Long-running Codex loop

The repository includes a resumable workflow based on separate Research,
Implementation, and Verification phases:

- `AGENTS.md` points Codex to the project workflow.
- `docs/codex/long-running-workflow.md` defines phases, exit criteria, resume
  behavior, and approval boundaries.
- `docs/agent-runs/template.md` is copied for each long task; Current State and
  Next Step make interrupted work resumable.
- `scripts/check.sh` gives Codex one known verification entry point.
- `.codex/rules/helpbridge.rules` allows exact local checks, prompts for
  Railway/EAS external operations, and forbids broad destructive commands.

Run the short loop while implementing:

```bash
sh scripts/check.sh fast
```

Run the complete local gate before handoff:

```bash
sh scripts/check.sh full
```

`full` runs web typecheck/build, Expo dependency check, Android/iOS JavaScript
bundle export, and the Laravel test suite inside Docker. A stopped Docker daemon
is a blocked backend check, not a passing result. Project-local Codex rules are
loaded on the next Codex session when the repository `.codex` layer is trusted.

When Railway files change, `sh scripts/check.sh railway` additionally builds the
exact production image. This check needs Docker Hub access for the PHP, Composer,
and Node base images.

## React migration

The default route now opens a React + TypeScript SPA at `/app`. The migrated
flow includes API-token registration/login and help-request listing, filtering,
creation, details, editing, deletion, and completion. Public profile search,
profile statistics, following, and profile editing also run through the API and
React SPA. Applications, applicant acceptance, public/private messages, and
post-completion reviews are included in the same React flow.

The frontend is split into portable boundaries under `resources/js/spa`:

- `api`: typed Laravel API client
- `auth`: authentication state and replaceable token storage
- `i18n`: the five supported locales supplied by Laravel translation files
- `pages` and `components`: web UI

Blade routes remain available for compatibility while account password and
recovery screens are migrated. The web and mobile clients use the same Laravel
JSON endpoints while keeping browser storage and native secure storage in their
platform boundaries.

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
API_TOKEN_EXPIRATION_DAYS=365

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

After Railway generates the public domain, also set the EAS preview/production
`EXPO_PUBLIC_API_URL` to `https://<RAILWAY_PUBLIC_DOMAIN>/api` and rebuild the
mobile binary. Railway hosts the Laravel API and React web bundle; EAS produces
the native iOS/Android binaries.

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
