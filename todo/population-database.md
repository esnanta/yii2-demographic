# TODO — Population Database Design

Status: draft discussion, 2026-12-01. Checked design items are agreed requirements, not implemented features. Implementation items remain unchecked until verified.

## Scope and agreed decisions

- [x] Use Kartu Keluarga (KK) as the initial population data source; support subsequent demographic events.
- [x] Separate resident, family and temporal family membership.
- [x] Use helpers rather than tables for sex_code, blood type, marital status and family relationship.
- [x] Avoid reserved words and ambiguous field names; use `resident_name VARCHAR(200)`.
- [x] Every demographic table has an id column defined as INT NOT NULL AUTO_INCREMENT PRIMARY KEY.
- [x] Use INT for foreign keys and actor identifiers; these are not auto increment.
- [x] Use DATETIME for audit timestamps, not Unix integers.
- [x] Include UUID, audit and soft-delete fields on every demographic table, including membership.
- [x] Retain family_card provisionally and evaluate its usefulness after implementation.

## Common columns

| Column | Type | Proposed constraints |
| --- | --- | --- |
| id | INT | NOT NULL, PRIMARY KEY, AUTO_INCREMENT |
| uuid | CHAR(36) | NOT NULL, UNIQUE recommended (pending approval) |
| created_at | DATETIME | NOT NULL |
| created_by | INT | Nullability pending |
| updated_at | DATETIME | Nullable |
| updated_by | INT | Nullable |
| is_deleted | BOOLEAN | NOT NULL DEFAULT 0 |
| deleted_at | DATETIME | Nullable |
| deleted_by | INT | Nullable |

UUID is a stable public/integration identifier, not an authorization mechanism. A unique index accelerates UUID lookups and enforces integrity but adds write/storage overhead; no redundant ordinary index is needed. Internal relations use INT IDs. Match actor FK types and signedness to the existing user table. Decide timezone and system/import actor policy. Death and migration are domain events, not soft deletion.

## Proposed reference data

Tables: religion, education, occupation, nationality, province, regency, district, village. Use title for reference labels (proposal). Geographic hierarchy: province -> regency -> district -> village. Confirm official codes and seed sources.

Helpers: SexCodeHelper, BloodTypeHelper, MaritalStatusHelper, FamilyRelationshipHelper. Stable numeric codes, translated labels and model validation. Proposed SMALLINT columns without _id suffix. The resident field is sex_code (agreed).

SexCodeHelper contract (agreed): store SMALLINT codes MALE = 1 (Male / Laki-laki) and FEMALE = 2 (Female / Perempuan). Keep persisted codes stable. Provide static getList() with translated labels via Yii::t(), and getLabel(int $code): ?string returning null for unknown codes. Validate non-null resident sex codes against the allowed values 1 and 2; required/nullability policy remains part of schema review.

## Proposed domain schema

All tables below include common columns. Types and constraints other than agreed requirements are provisional.

| resident column | Type |
| --- | --- |
| nik | CHAR(16) |
| resident_name | VARCHAR(200) |
| sex_code | SMALLINT |
| birth_place | VARCHAR(100) |
| birth_date | DATE |
| blood_type | SMALLINT |
| religion_id | INT |
| education_id | INT |
| occupation_id | INT |
| marital_status | SMALLINT |
| marriage_date | DATE |
| nationality_id | INT |
| passport_number | VARCHAR(50), nullable |
| kitap_number | VARCHAR(50), nullable |
| father_name | VARCHAR(150) |
| mother_name | VARCHAR(150) |

KITAP identifies an Indonesian permanent stay permit card for eligible foreign nationals. Retain nullable passport and KITAP fields as source-document fields. Optional father_id and mother_id self-references are proposed, not approved; preserve source names even when parents are not registered.

| family column | Type |
| --- | --- |
| family_card_number | CHAR(16) |
| address | TEXT |
| rt | VARCHAR(3) |
| rw | VARCHAR(3) |
| village_id | INT |
| postal_code | CHAR(5) |
| issued_date | DATE |

Current family data; resolve whether issued_date should be derived from family_card rather than duplicated.

| family_member column | Type |
| --- | --- |
| family_id | INT |
| resident_id | INT |
| family_relationship | SMALLINT |
| start_date | DATE, nullable if unknown |
| end_date | DATE, nullable |

Family 1:N family_member N:1 resident. Preserve previous membership when residents move. Define date interval semantics, prevent overlapping active memberships and enforce one active head per family where applicable. Do not invent dates from KK issuance.

| family_card column | Type |
| --- | --- |
| family_id | INT |
| family_card_number | CHAR(16) |
| issued_date | DATE |
| document_path | VARCHAR(255), nullable |
| notes | TEXT, nullable |

One family may have many source documents; the card number alone is not unique in this history table. Private file storage is optional; review existing storage facilities before implementation. No complete historical snapshot is proposed yet; without the original document the historical contents cannot be reconstructed. Evaluate whether to retain this table; any removal after data exists requires a safe migration and retention decision.

## Design checklist

- [ ] Confirm UUID UNIQUE, format and generation policy.
- [x] Confirm sex_code as the resident field name.
- [x] Confirm INT AUTO_INCREMENT PRIMARY KEY id on every demographic table.
- [x] Confirm SexCodeHelper as the helper class name.
- [x] Confirm SexCodeHelper numeric codes: MALE = 1, FEMALE = 2.
- [x] Confirm getList(), getLabel(), translated labels and allowed-code validation.
- [ ] Confirm reference tables, title naming, official codes and seed datasets.
- [ ] Verify actual KK fields, including marital/divorce dates and unknown values.
- [ ] Confirm NIK/current KK uniqueness, nullability and validation.
- [ ] Confirm audit nullability, actor references, timezone and soft-delete semantics.
- [ ] Decide parent self-references and validation.
- [ ] Define membership interval rules, head changes and concurrent updates.
- [ ] Define family_card ownership of number/issue date, document access and retention.
- [ ] Review ERD, indexes, foreign keys, deletion policies and privacy/RBAC.

## Implementation checklist

- [ ] Inspect existing user schema, helpers, behaviors, storage, migrations and tests on dev.
- [ ] Create SexCodeHelper.php in the shared helper location after checking repository conventions.
- [ ] Implement MALE and FEMALE constants, getList() and getLabel().
- [ ] Test both valid codes, translated labels, list contents and unknown code handling.
- [ ] Apply SexCodeHelper validation to the Resident model and test rejection of invalid codes.
- [ ] Create and test BloodTypeHelper, MaritalStatusHelper and FamilyRelationshipHelper with stable codes and translated labels after their designs are agreed.
- [ ] Create and test reference table migrations and seed data incrementally.
- [ ] Create and test resident migration/model.
- [ ] Create and test family migration/model.
- [ ] Create and test family_member migration/model and temporal constraints.
- [ ] Create and test provisional family_card migration/model.
- [ ] Implement/reuse UUID, DATETIME audit and soft-delete behavior.
- [ ] Verify foreign keys, indexes, validation, private data access and rollback.
- [ ] Evaluate family_card implementation before deciding whether to retain it.
- [ ] Implement KK entry/import and demographic reporting in separate increments.
- [ ] Plan and implement resident_birth, resident_death, resident_marriage, resident_divorce and resident_migration when requirements are agreed.
- [ ] Test demographic events without treating them as deletion.
- [ ] Update documentation and mark each completed, verified task.

## Repository implementation rules

Use Yii2 $this->primaryKey() for each demographic id column on MySQL. Use project migrations under common/migrations/project/db/ with safeUp/safeDown, Yii schema builders and prefixed table references. Keep RBAC in its separate stream. Shared canonical models belong in common/models/. Follow AGENTS.md and .agents/se_principle.md; reuse framework behaviors where possible. Work exclusively on dev; keep changes small and reversible. No implementation has been performed by this document.
