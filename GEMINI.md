---
description: Architecture of my plugin mercado-solidario
alwaysApply: true
---

# Project Architecture
This is a Wordpress plugin. It creates pages and posts on the admin area of Wordpress. The main goal is to administrate a simple charity institution, with the structure of a physical market.
The project is split between backend and frontend.

## Frontend
- Vue 3 with composition API.
- Javascript.
- NPM for dependency management.
- Vite as build system.
- Frontend code in folder `frontend`.
- Vue JS components in `frontend/src/components`.
- Project javascript libraries in `frontend/src/js`.
- Functions for fetching php backend in `frontend/src/js/myApiClient.js`.
- Global css files in `frontend/src/css`.
- Vue js main pages in `frontend/src/pages`, with each page inside a subfolder.
- Builds in `frontend/dist`.

## Frontend Coding Standards
- Naming convention is `camelCase`.
- On vue components, never use Options API, always use composition API with `<script setup>`.
- Prefer use of PrimeVue components instead of raw html.

## Backend
- Wordpress with PHP 8, inside Docker containers.
- Main plugin file in `mercado-solidario.php`.
- PHP backend base folder in `class`.
- `class/Controller` contains controller classes that handle the business logic, process API requests and coordinate between models and views.
- `class/Model` contains model classes that interact with data (database operations, data manipulation, validation, and REST callbacks).
- `class/Pages` contains page management classes. Handle the creation and management of WordPress admin pages.
- `class/REST` contains REST API route definitions. Register WordPress REST API endpoints.
- `class/Security` contains security-related classes. Handle capabilities and roles management.
- `class/Base` contains base classes for inheritance. `Base\Controller` centralizes REST route registration (`register()`, `set_route()`, `register_routes()`).
- In `Base\Controller`, `base_route` is resolved dynamically based on the class name via `get_base_route()` (not static variables).
- Controllers must inherit from `Base\Controller` and use `$this->register()` for both standard endpoints and custom nested/relational routes (e.g. passing an optional route parameter) rather than repeating raw `register_rest_route()` calls.
- `class/Database` contains `DatabaseManager`, a utility wrapper around `$wpdb` providing table prefixing (`wp_ms_`) and generic CRUD methods.
- The backend creates routes in Wordpress REST API.
- The REST request flow is Router > Controller > Model, with body and response in json.
- The capabilities of each page are defined in the class `CapabilitiesManager`.
- The controllers are initialized in the Router class, not directly in the main plugin file.

## Domain Model & Database Strategy
- **WordPress Posts**: Used for simpler entities such as partner entities (`Entity`), products, check-in, and check-out logs.
- **Custom Tables (prefix `ms_`)**: Used for high-complexity models and relations to ensure relational integrity and high performance:
  - `ms_person`: Stores individual personal data (`id`, `name`, `cpf`, `phone`, `birth_date`), uniquely validated by `cpf`. Deleting a family member deletes the `Person` record, which automatically cascades to delete all relations associated with that `person_id` (in `ms_family_person` and `ms_entity_person`).
  - `ms_family`: Stores family household data (`id`, `year`, `period`, `addr_cep`, `addr_number`, `addr_compl`, `notes`).
  - `ms_family_person`: Relational table linking `family_id` and `person_id` with composite primary key `(family_id, person_id)`. Enforces that exactly one `'Principal'` person exists per family (cannot be deleted), alongside other members (`'Pai'`, `'Mãe'`, `'Irmã(o)'`, `'Filha(o)'`, `'Neta(o)'`, `'Prima(o)'`, `'Outros'`).
  - `ms_entity_person`: Relational table linking `entity_id` and `person_id` with composite primary key `(entity_id, person_id)`, storing status and notes.
- Models define their own table schema and register their activation hook directly in their constructor using `DatabaseManager::create_table()`.
- Unified `Family` model: Database schema, entity properties, search logic, and REST handlers are consolidated in `class/Model/Family.php` and `class/Controller/Family.php` (no separate `Families` class).

## PHP Coding Standards
- Use classes and object orientation.
- Use composer.
- Use namespaces on the PSR-4 standard.
- Separate frontend and backend logic.
- Naming convention is `snake_case`.
- Use wordpress post system for default entities, but dedicated custom database tables (with ms_ prefix) for complex models: person, family, family-person relations, and entity-person relations.
- No test scripts at this moment, only validate syntax and logic errors. The test is being made manually.

# External guides

The plugin is created based on:
- [Wordpress plugin documentation](https://developer.wordpress.org/plugins/).
- [Vue documentation](https://doc.vueframework.com/guide/introduction.html).
- [Vue Router documentation](https://router.vuejs.org/guide/).
- [PrimeVue Documentation](https://primevue.org/introduction/).
