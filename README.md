# Ecommerce App
A Symfony 7.4 ecommerce application for browsing products, managing a cart and addresses, placing orders, and completing Stripe Checkout payments. It includes account activation, password hashing, email and TOTP 2FA, Google and Microsoft sign-in, an EasyAdmin back office, and asynchronous invoice and email processing.
> **Development status: v0.5 — current step: the user-table refactor.**  
> Source: [`user-clean-up-2026-10-22-2337.excalidraw`](./user-clean-up-2026-10-22-2337.excalidraw)
## Current development step
```mermaid
flowchart LR
    TODAY["TODAY<br/>Mixed user table"]
    TOKEN["1. user_token<br/>Activation · 2FA · reset"]
    IDENTITY["2. user_identity<br/>Google · Microsoft"]
    HARDEN["3. Harden 2FA<br/>Expiry · attempts · rate limits"]
    CLEAN["4. Cleanup<br/>Remove legacy columns"]
    GOAL["Thin user table<br/>Identity and token tables separate"]
    TODAY --> TOKEN
    TODAY --> IDENTITY
    TOKEN --> HARDEN
    IDENTITY --> HARDEN
    HARDEN --> CLEAN
    CLEAN --> GOAL
```
The project is moving away from a mixed user record toward:
- `user` — core account details and password/SSO authentication.
- `user_identity` — provider-specific identities such as Google or Microsoft.
- `user_token` — activation, reset, and 2FA tokens with expiry and attempt tracking.
The existing `UserIdentity` and `UserToken` entities and migrations are already present; the remaining work is lifecycle hardening and removal of legacy fields.
## Features
- Product and category browsing
- Session-backed cart
- Carrier and delivery-address selection
- Stripe Checkout payments and Stripe webhooks
- Order history and invoice PDF generation
- Email account activation
- Password login and account-profile management
- Google and Microsoft OAuth login
- Email/TOTP two-factor authentication and trusted devices
- EasyAdmin dashboards for users, categories, products, carriers, and orders
- Symfony Messenger asynchronous email and invoice jobs
## Stack
- PHP 8.2+
- Symfony 7.4
- Doctrine ORM and migrations
- Twig and Symfony AssetMapper
- PHPUnit 13
- PostgreSQL/MySQL-compatible Doctrine database
- Stripe Checkout
- Mailpit and Symfony Mailer
- Symfony Messenger
- Docker Compose
## Requirements
- PHP 8.2 or newer with required Composer extensions
- Composer
- Symfony CLI (recommended)
- Docker and Docker Compose
- A running SQL database
- Stripe, Google, and Microsoft credentials for the integrations you use
## Setup
1. Install PHP dependencies:
   ```bash
   composer install
   ```
2. Create `.env.local` with the integrations you need:
   ```dotenv
   APP_SECRET=replace-with-a-random-secret
   DATABASE_URL="postgresql://app:password@127.0.0.1:5432/app?serverVersion=16&charset=utf8"
   MAILER_DSN=smtp://127.0.0.1:1025
   MESSENGER_TRANSPORT_DSN=doctrine://default
   DEFAULT_URI=http://127.0.0.1:8000
   STRIPE_SECRET_KEY=sk_test_...
   STRIPE_WEBHOOK_SECRET=whsec_...
   OAUTH_GOOGLE_CLIENT_ID=...
   OAUTH_GOOGLE_CLIENT_SECRET=...
   MICROSOFT_ID=...
   MICROSOFT_SECRET=...
   DOMAIN=http://127.0.0.1:8000
   ```
   `DATABASE_URL` may point to PostgreSQL or another database supported by Doctrine DBAL.
3. Create the database and run migrations:
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```
4. Start Docker services:
   ```bash
   docker compose up -d
   ```
   The Compose override starts Mailpit and Gotenberg. Find the published Mailpit ports with:
   ```bash
   docker compose port mailer 1025
   docker compose port mailer 8025
   ```
5. Start the Symfony server:
   ```bash
   symfony serve -d
   ```
6. Start the Messenger worker in a separate terminal:
   ```bash
   php bin/console messenger:consume async
   ```
The application should be available at `http://127.0.0.1:8000`.
## Main routes
| Route | Purpose |
| --- | --- |
| `/` | Storefront |
| `/category/{slug}` | Category products |
| `/product/{slug}` | Product detail |
| `/cart` | Shopping cart |
| `/order` | Checkout and delivery selection |
| `/register` | Account registration |
| `/login` | Password login |
| `/account` | Profile, addresses, password, and orders |
| `/admin` | EasyAdmin back office |
| `/2fa/login` | Two-factor authentication |
Administrative routes require `ROLE_ADMIN`; account and order routes require `ROLE_USER`.
## Stripe webhooks
The webhook consumer reads `STRIPE_WEBHOOK_SECRET`. With the Stripe CLI, forward events during local development:
```bash
stripe listen --forward-to http://127.0.0.1:8000/webhook/stripe
```
Use the webhook signing secret printed by Stripe CLI in `STRIPE_WEBHOOK_SECRET`.
## Tests
Run the PHPUnit suite:
```bash
php bin/phpunit
```
The test configuration uses the Symfony test environment and a separate suffixed test database.
## Useful commands
```bash
# Validate the application
php bin/console about
# Create a migration after entity changes
php bin/console doctrine:migrations:diff
# Apply migrations
php bin/console doctrine:migrations:migrate
# Consume asynchronous jobs
php bin/console messenger:consume async
# Clear the Symfony cache
php bin/console cache:clear
```
