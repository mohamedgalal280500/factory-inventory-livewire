# Factory Inventory

[![tests](../../actions/workflows/tests.yml/badge.svg)](../../actions/workflows/tests.yml)

Inventory and order processing for a manufacturing factory, built with Laravel 8, Jetstream and Livewire 2.

![screenshot](docs/screenshot.png)

## Why I built this

This is a portfolio project, not a product in use. I built it to show how I handle stock that several people change at once: what is in the warehouse, what is already promised to customers, and how that stays correct when an order is confirmed, shipped or cancelled. It targets Laravel 8 on purpose, because many companies still run and maintain applications of that age.

## Features

- **Products:** raw materials and finished goods, with search, filters, sorting and archiving.
- **Stock movements:** receipts, scrap and count adjustments in a permanent ledger that shows who changed what, and why.
- **Orders:** `draft → confirmed → processing → shipped → delivered`, with cancellation until the goods ship. Each order keeps its full status history.
- **Reservations:** confirming an order sets its stock aside, shipping deducts it, and cancelling releases it.
- **Low-stock alerts:** shown on the dashboard, and sent to managers in the app and by queued email.
- **Roles:**

  | | Operator | Manager |
  |---|:---:|:---:|
  | Record receipts and scrap | ✓ | ✓ |
  | Create and process orders, cancel drafts | ✓ | ✓ |
  | Cancel confirmed orders | | ✓ |
  | Adjust stock counts | | ✓ |
  | Create, edit and archive products | | ✓ |

- **Accounts:** login, password reset and two-factor authentication from Jetstream. Public registration is switched off.

## Tech stack

| | |
|---|---|
| Framework | **Laravel 8.83** on **PHP 8.1** |
| Interface | Livewire 2, Jetstream 2, Alpine.js 3, Tailwind CSS 3, Laravel Mix 6 |
| Database | MySQL 8.0.16 or later |
| Quality | PHPUnit 9, Laravel Pint, GitHub Actions |

## Architecture notes

```
app/
  Actions/Inventory/     Record movements, reserve and release stock, open and resolve alerts
  Actions/Orders/        Save drafts, move orders through the workflow
  DataTransferObjects/   Typed input for the actions
  Enums/                 Order workflow, movement types, roles, units
  Exceptions/            Broken business rules, worded for the user
  Http/Livewire/         One component per screen
  Policies/              Who may do what
  Support/Money.php      Integer money: parsing and formatting
```

- **One way to change stock.** Stock on hand changes only in `RecordStockMovement`. It locks the product row, checks the rule, updates the quantity and writes the ledger entry in one transaction, so two people cannot sell the last item. The ledger model refuses updates and deletes, and a MySQL `CHECK` constraint backs up the rule that reserved stock never exceeds stock on hand.
- **The workflow lives in one enum.** `OrderStatus` lists the allowed transitions. `TransitionOrder` applies a status change and its stock changes together, or not at all. It locks products in a fixed order, so two orders that share products wait for each other instead of deadlocking.
- **Alerts follow the transaction.** Alerts open and resolve in the same transaction as the stock change. Notifications go out only after the commit, so an order that fails halfway never sends an email.
- **Screens stay thin.** Livewire components validate input, check the policy and call an action. Livewire 2 components hold their own validation rules, so there are no Form Request classes.
- **No floats for money.** Prices are stored as integer cents and parsed from text.

**Out of scope:** bills of materials (orders ship finished goods and do not consume raw materials), several warehouses, several currencies, and fractional quantities.

## Setup

You need PHP 8.1 with the `pdo_mysql` and `intl` extensions, Composer 2, Node.js 22 and MySQL 8.

1. Create two databases, one for the app and one for the tests:

   ```sql
   CREATE DATABASE factory_inventory;
   CREATE DATABASE factory_inventory_test;
   ```

2. Install the dependencies and build the assets:

   ```bash
   composer install
   npm ci
   npm run prod
   ```

3. Create the configuration, then set `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD` in `.env` if yours differ:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Create the tables with demo data, and start the app:

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

5. In a second terminal, start the worker that delivers alerts. Emails are written to `storage/logs/laravel.log`:

   ```bash
   php artisan queue:work
   ```

Open http://localhost:8000 and sign in with the password `password`:

| Role | Email |
|---|---|
| Manager | `manager@example.com` |
| Operator | `operator@example.com` |

To add your own account, run `php artisan user:create "Your Name" you@example.com --manager`.

## Running the tests

```bash
php artisan test
./vendor/bin/pint --test
```

The tests run on MySQL rather than SQLite, because they check row locks and the `CHECK` constraint. They use the `factory_inventory_test` database and the connection details from `.env`.

## Version note

This project targets Laravel 8 to show experience with legacy applications. **Laravel 8 and PHP 8.1 no longer receive security fixes**, and `composer audit` reports known advisories for this version, so do not deploy it to production as it is.

Upgrading to Laravel 12 would involve:

- **PHP and framework:** move to PHP 8.2 or later and go through Laravel 9, 10 and 11 one major version at a time.
- **Livewire 2 → 3:** `wire:model` becomes deferred by default, `emit` and `dispatchBrowserEvent` become `dispatch`, and components move to `App\Livewire`.
- **Jetstream 2 → 5:** the `x-jet-*` components become plain components inside the app, and Fortify and Sanctum move up with it.
- **Laravel Mix → Vite:** this also removes the pinned webpack version that Mix 6 needs.
- **Replaced packages:** `fruitcake/laravel-cors` is now part of the framework, `facade/ignition` becomes `spatie/laravel-ignition`, and SwiftMailer becomes Symfony Mailer.
- **Tests:** PHPUnit 9 → 11, with static data providers. Newer versions of `RefreshDatabase` run after-commit callbacks, so one of the slower tests that commits for real could become a normal one.
