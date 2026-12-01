# Project Reference Seed Data

The JSON files contain initial Indonesian-language application reference labels and stable UUID v4 identifiers. They are a starter dataset, not a certified or exhaustive official code list. Occupations are intentionally limited; nationality records represent citizenship status (WNI/WNA), not countries. Geographic data is not included and requires a separately verified hierarchical dataset.

The migration `../db/m261201_100600_seed_demographic_reference_data.php` loads these files automatically through `php console/yii project-migrate/up`. No generated models are required. IDs are assigned by the database, creation timestamps are UTC, actor IDs are null for system inserts, and descriptions are initially null.

Treat these files as immutable inputs to the migration once applied. Add new migrations and versioned datasets for later changes. Existing matching titles (including soft-deleted rows) are skipped without changing the existing record. UUID collisions still cause the migration to fail transactionally to protect rollback ownership. Each table reports inserted and skipped counts; an entirely existing dataset requires no insert. Rollback targets only the recorded UUIDs, refuses edited or soft-deleted seed rows, and respects foreign-key constraints. Do not roll back on a database with operational data without reviewing dependencies.
