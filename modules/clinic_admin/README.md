# admin_clinic (Clinic-Focused Modules)

This folder contains a trimmed and clinic-oriented admin module set.

Key points:
- Legacy e-commerce admin modules were removed from this folder.
- New modules are focused on clinic administration pages only.
- Current runtime routing is unchanged; existing admin route is not switched yet.

Main clinic admin pages prepared:
- dashboard
- appointments
- doctors
- patients
- users
- diseases
- specialties
- drugs
- drug-categories
- audit-log
- reports
- settings

## Module Naming Convention

This folder follows the same CRUD naming style as legacy admin modules.

Pattern:
- `entity.module.php`
- `entitylist.module.php`
- `entityadd.module.php`
- `entityedit.module.php`
- `entitycleantrash.module.php`

Example:
- `email.module.php`
- `emaillist.module.php`
- `emailadd.module.php`
- `emailedit.module.php`
- `emailcleantrash.module.php`

Routers:
- `manage.module.php` loads `manage/{act}.module.php`
- `system.module.php` loads `system/{act}.module.php`
- Each `{act}.module.php` then dispatches to `{act}{mod}.module.php`

## CRUD policy

- `audit-log`: view only (`list`)
- `settings`: `list`, `edit`
- `email`: full CRUD (`list`, `add`, `edit`, `cleantrash`)
- `appointments`, `doctors`, `patients`, `users`, `diseases`, `specialties`, `drugs`, `drug-categories`: full CRUD
