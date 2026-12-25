# Pharmacy_locater
Find medicine

**PharmaConnect CRM**: a graduation project that connects patients, pharmacies and suppliers in Sudan.
Arabic (RTL) first, Laravel 13 + MySQL 8, Leaflet + OpenStreetMap.

## Status

| Phase | Content | State |
|---|---|---|
| 1 | Architecture, ERD, migrations, demo data | written, waiting for a first run on MySQL 8 |
| 2 | REST API, business rules, tests | written, waiting for a first run on Laravel + MySQL 8 |
| 3 | Screens, map, risks and KPIs | written, same as above |
| Priority 2 | Suppliers, CSV, demand gap report, light mode, English | tables only |

## Documents

- [Phase 1: weekly plan, architecture, ERD, decisions, setup](docs/phase-1.md) (Arabic)
- [Phase 2: API, where each rule lives, tests](docs/phase-2.md) (Arabic)
- [Phase 3: screens, map, risk matrix, KPIs](docs/phase-3.md) (Arabic)
- [Data dictionary](docs/data-dictionary.md)

## Quick start

Needs PHP 8.3+, Composer and **MySQL 8.0.16+** (not MariaDB). Create an empty database `pharmaconnect`, then:

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Demo accounts: `admin@`, `owner1@`, `customer1@example.com`, password `password`.

## Notes

- All pharmacies, people, prices and stock in the seeders are **invented demo data**.
- Never commit `.env`.
- The Tajawal font in `public/fonts` is under the SIL Open Font License (see `OFL.txt` there).
