# TODO — Population Database Design

Status: approved revision implementation and verification, updated 2026-12-04. The next-work section supersedes conflicting prior proposals. Checked implementation items in historical phases describe the previous baseline, not verification of the revised schema. Current verified baseline: 20 common unit tests / 446 assertions and 5 backend functional tests / 540 assertions, zero errors or failures (owner-reported).

## Approved family schema naming and simplification (2026-12-02)

Owner approved keeping family (header) and family_member (detail), removing the standalone family_card table, and using family_register_number instead of family_number to avoid ambiguity with family size. Use head_id on the family header as the resident FK for the current head. This section supersedes conflicting family table naming and table/permission counts in the prior revision. The owner confirmed development data is unused and disposable and approved revising the original migrations followed by app/drop and a full rebuild. The applied database has not yet been changed.

- Header family: id, head_id INT NULL FK to resident (recommended nullable for incomplete registration), family_register_number CHAR(16) NULL, address TEXT NULL, rt/rw VARCHAR(3) NULL, province_id/regency_id/district_id/village_id INT NULL, postal_code CHAR(5) NULL, issued_date DATE NULL, notes TEXT NULL, existing audit/soft-delete/UUID columns. Retain unique nullable registration number as the successor to the existing family_card_number unless the owner specifies a different registration policy. Do not infer the number must be an official card number.
- Detail family_member: id, family_id INT NOT NULL FK to family, resident_id INT NOT NULL FK to resident, family_relationship SMALLINT NULL, start_date DATE NULL, end_date DATE NULL, notes TEXT NULL, existing audit/soft-delete/UUID columns. No family_member_detail table and no family_id column on resident.
- Recommend retaining nullable membership dates for historical membership and transfers between families. Proposed half-open interval [start_date, end_date) with NULL end_date representing no recorded end, NULL start_date representing unknown start; validate chronology and prevent overlapping active memberships according to the agreed business policy. These dates do not replace a future population migration/event register.
- Recommended: the current head also appears as a detail row with the head relationship; keep head_id and membership history consistent atomically. Head nullability, exact membership interval and head succession rules remain domain decisions to verify before implementing synchronization.
- Removing family_card removes separate document_path and card issuance history; determine whether existing records must be preserved or exported. No new resident columns are necessary; update resident relations after the schema change.
- Revised scope: 16 domain tables (10 master, 5 transaction, 1 junction), 80 CRUD permission definitions; administrator/manager 80 each, user 44 direct permissions with previously approved policy. These are design targets, not current database results.
- [x] Owner approved destructive development reset and original project migration revision; no existing development records need preservation. Do not touch production or the separate test database.
- [x] Revised original family migration: nullable head_id FK/index and unique nullable family_register_number; commit 6495468194c49187b47fe1a076e31cb12ce8f01e. Removed original family_card migration in bd7f42788b1365b92ae4faff8920bf9fe218ad74. Family_member and resident schema remain unchanged.
- [x] Removed familyCard module from original project RBAC migration in d37c73bdfb9153d49e5d06643335d506d768e5a3; removed family_card from generator groups and allowlist in 3e11c3a343f4ba5b4fbca484cb7b6c17e8014f7e and 897d30973aea15c0934a0fb830b190f3a663016c. Removed sidebar menu and header visibility condition in b15308c6664f2c04cc6d96bffa2120a70d503adb.
- [x] Owner confirmed successful app/drop and full development database rebuild using the four migration streams. Expected 8 project schema migrations, 2 project seed migrations, 1 project RBAC migration; 16 domain tables, 80 permission definitions, user 44 direct grants. No separate routine seed/count/history checks requested; owner reports execution errors. Retain focused verification for business-critical validation, transactions, soft deletion/restore, derived status and authorization.
- [x] Owner confirmed model-all (2 overwritten, 14 unchanged) and Family CRUD regeneration (6 overwritten, 2 unchanged), committed and pushed to dev. Updated generated Family and Resident models read back from repository.
- [x] Removed 11 obsolete FamilyCard MVC files; corrected old family_card_number references in FamilyMemberController and index/view templates (c4806a38b04e7e20de44de31365df00fce046a63, cf8b15f1e376824f2f6f754994ce77061a05f484, 99e031c9f65e331bb3f9c03771b2e4e3f219ac59). Updated CRUD generator mapping for family_id and head_id and name attribute (762e00c63438fd5f5b38f5131f01c635218805c7). Targeted dependency review performed; exhaustive repository content scan unavailable due to connector call limit. Runtime checks deferred per owner preference.
- [x] Owner confirmed Family CRUD regeneration with head_id reference mapping (7 overwritten, 1 unchanged) and push to dev; controller readback confirms head options and permission checks.
- [x] Group Families and Family Members into a sidebar tree with independent index permission checks and parent visibility if either is permitted (bbc9fd148621906f76b6c90798c0ad6a79895304). No FamilyCard menu.
- [ ] Stage A.13 initial domain code: FamilyMemberQuery current/byResident/byFamily/overlappingPeriod (299ba6bdc33f58ecd8bcdb801c8a5e18517b5c5b); FamilyMember relationship code/date/order and overlapping membership validation (05494bbabbce142f9b3065b1cddbe55797f44ed5); Family issue date, geographic consistency and current member relations (6301e4da037d19326e22731b6d65a4758985cd44); Resident headedFamilies/currentFamilyMembers/memberFamilies relations preserving existing generated families meaning (ce9bafca02a356c375c89e10c770636cce8989ca). Treat NULL interval boundaries as unbounded for overlap checks and use half-open intervals. Existing base models and FamilyQuery unchanged. Source readback verified; focused runtime tests pending. Head/detail consistency, succession, restore, concurrent writes, and soft-deleted geographic ancestor handling remain outstanding; do not treat ordinary validation as atomic enforcement. Resume Resident validation next, retaining family consistency work for focused transaction implementation.

## Next work — Approved demographic schema revision (2026-12-02)

The owner has confirmed the naming and persisted-derived design. This revision takes precedence over the historical implementation checklist. Implementation progress is tracked below. The existing development database is disposable; do not touch production or the separate test database.

### Agreed scope

- [x] Keep 17 domain tables: 10 masters (religion, education, occupation, nationality, income, disability, province, regency, district, village), six transactions (resident, family, family_member, family_card, marriage, deceased), and resident_disability junction.
- [x] Add income and disability masters; replace occupation seeds using Dapodik references. Preserve unrelated seed data.
- [x] Use singular English names, description TEXT NULL for masters, notes TEXT NULL for all transaction tables and resident_disability, placed before audit columns. Preserve INT IDs, audit/soft-delete conventions and UUID last.
- [x] Keep resident.marital_status as persisted derived SMALLINT NULL; add life_status SMALLINT NOT NULL DEFAULT 1 as persisted derived; remove resident.marriage_date. Do not use status, resident_status or deceased_status.
- [x] Use marriage for marriage history and deceased for death records, with death_date (not deceased_date). Keep death separate from resident soft deletion.
- [x] Revise or rename existing project migrations as necessary; preserve starter-kit migrations. Update existing MVC files rather than replacing custom scaffolds; owner generates missing scaffolds locally.

### Domain schema additions

All tables include common columns defined below. Master fields start with id, title, description.

| Table | Additional domain columns |
| --- | --- |
| income | min_amount BIGINT, max_amount BIGINT NULL (inclusive monthly IDR bounds, NULL upper bound for open-ended range) |
| disability | No additional fields beyond standard master columns |
| resident_disability | resident_id INT NOT NULL FK, disability_id INT NOT NULL FK, notes TEXT NULL; unique pair, restore rather than duplicate |
| marriage | groom_id INT NULL FK, bride_id INT NULL FK, groom_name VARCHAR(200), bride_name VARCHAR(200), proposal_date DATE NULL, proposal_place VARCHAR(200) NULL, engagement_date DATE NULL, engagement_place VARCHAR(200) NULL, marriage_date DATE NULL, reception_date DATE NULL, reception_place VARCHAR(200) NULL, divorce_date DATE NULL DEFAULT NULL, notes TEXT NULL |
| deceased | resident_id INT NOT NULL UNIQUE FK, death_date DATE NOT NULL, burial_date DATE NULL, burial_place VARCHAR(200) NULL, notes TEXT NULL |

At least one marriage party must reference a resident; support external spouses using names, and prevent self-marriage. Preserve multiple historical marriages. Do not infer marriage from proposal, engagement or reception. Keep a separate legal marriage date. Validate event chronology, but allow unknown optional dates. Resolve confirmed historical marriage with unknown date and external spouse death before implementing status synchronization.

### Persisted derived attributes

- MaritalStatusHelper retains NEVER_MARRIED=1, MARRIED=2, DIVORCED=3, WIDOWED=4. A confirmed active marriage takes precedence; otherwise latest ended marriage determines divorced or widowed. Death of a spouse ends the marriage without writing divorce_date. Unknown history remains NULL; do not equate missing records with proven never married.
- LifeStatusHelper: ALIVE=1, DECEASED=2; ALIVE means no recorded active deceased record. A resident remains in the registry after death.
- Resident.refreshMaritalStatus() and Resident.refreshLifeStatus() are proposed domain methods. Recalculate from source records rather than applying a last-input-wins update. Source writes and derived updates must be atomic, including correction, soft deletion, restore, reassignment and affected spouses. Serialize concurrent changes where necessary; cover imports and prohibit bypassing synchronization through ordinary bulk/raw writes.
- Derived fields are read-only in CRUD and excluded from direct mass assignment. Support filtering, sorting and reporting using stored values; assess indexes by query patterns. Preserve family history and decide membership end/head succession rules separately.
- Pending implementation decisions: unknown marriage dates/history, external spouse death, cancelled plans, concurrent or overlapping marriages, status at death, disability unknown vs none, and exact Dapodik release/code mapping. These are not blockers to resetting the disposable DB.

### Ordered implementation checklist

- [x] First implementation step: verify local dev branch, clean working tree and exact disposable DB_DSN; confirm TEST_DB_* and production are separate, then delete the existing development database/schema. Owner confirmed local `php console/yii app/drop` completed against yii2_demographic (37 tables listed); schema rebuild subsequently confirmed successful by owner. Follow docs/console_project.md; never use project-migrate/fresh or project-rbac-migrate/fresh. Do not apply obsolete project migrations after reset.
- [ ] Revise project reference migration to add income and disability. Code committed in db5d69c82aa1a893c22244e29b8224ef5d8937ff; Repository content verified; owner confirmed PHP lint passed; runtime migration verification pending until rebuild.
- [ ] Revise resident migration: add nullable income_id FK, retain marital_status, add life_status default 1, remove marriage_date, add notes. Code committed in 68452b34c33eb989ead8317e7756138f77dcac55; repository content verified; owner confirmed PHP lint passed; runtime migration verification pending.
- [ ] Add notes to family and family_member; retain existing family_card notes. Code committed in 71bed3e6f20af438777656b111518bd67f520cd8 and 66fe56f19460616d5960bf456d0123304e278d6e; repository content verified, existing family_card notes confirmed unchanged; owner confirmed PHP lint passed; runtime migration verification pending.
- [ ] Add resident_disability migration (`m261201_100510_create_resident_disability_table.php`). Code committed in 5a8aff707e99e25020b5fb11a341c36ecde54fc4; repository content verified; owner confirmed PHP lint passed; runtime verification pending. Composite unique pair applies even to soft-deleted records; restore behavior remains a model task. Composite index covers resident_id; separate index covers disability_id.
- [ ] Add marriage migration (`m261201_100520_create_marriage_table.php`). Code committed in 719aba30a8bee1365c0d21ce12a7206c9f0f395a; repository content verified; owner confirmed PHP lint passed; runtime migration verification pending. Both resident FKs are nullable and indexed, both names are required, divorce_date defaults to NULL, and no unique pair constraint is imposed to preserve remarriage history. At least one linked resident, distinct parties, chronology, unknown marriage-date confirmation and transactional status synchronization remain model/domain validation tasks.
- [ ] Add deceased migration (`m261201_100530_create_deceased_table.php`). Code committed in 32999742eb7e37e2dfffd74343eaab0350c71c8a; repository content verified; owner confirmed PHP lint passed; runtime verification pending. resident_id is required, unique and references resident with RESTRICT; death_date is required, burial fields optional. Unique constraint includes soft-deleted records; correction/restore and transactional life/marital status synchronization remain model tasks. All 17 planned domain tables now have schema migration source; seed and runtime verification remain pending.
- [ ] Verify FK indexes, unique constraints, audit, prefix and reverse rollback order for new tables. Use available timestamps between family_card (100500) and demographic seed (100600), avoiding unnecessary seed renames.
- [ ] Dapodik historical reference review completed; proposed mapping documented below. Current authoritative internal reference export and exact release remain unverified; do not claim latest-version parity.
- [ ] Revise inline PHP seeds using documented baseline, preserving unrelated UUIDs/geographic seeds; verify counts, bounds, uniqueness and rollback. Code committed in 2f4a8417c46ff0003267a76960810af6f3527ea9; 53 unique UUIDs and contiguous inclusive income ranges verified statically; existing unchanged categories retain UUIDs, changed occupation labels get new identifiers. Income batchInsert includes both bounds and rollback compares bounds before deleting seed UUIDs. Seed README updated in c87371ac3f6469b075b199175036dc38b809329c. owner confirmed PHP lint passed; database apply/rollback verification pending; geographic seed untouched.
- [ ] Revise project RBAC migration separately; include new modules and review privacy of income/disability/civil events, keeping starter-kit role hierarchy. Code committed in 5b5ff27efc435fe6fbdfa2beb96b14b3689acb93; repository content verified. Static check: 10 master modules plus 7 transaction modules, 5 CRUD actions each, 85 distinct permission names expected. Administrator and manager grants retained. Owner subsequently approved user grants: index/view on 10 master modules, index/view/create/update on 7 transaction modules including residentDisability, no delete grants; 48 direct permissions from the same 85 project permission definitions. Implemented in d533d2592829a0dadee3bc927d511df0fc476fe0 in the project RBAC migration only; starter-kit role hierarchy unchanged. Existing collision guard, transaction, rollback and cache handling retained; console count derived dynamically. Review least-privilege and record/attribute-level access for sensitive data before operational use. Owner reported all 12 project migration PHP files passed lint before the user-grant revision; re-lint the revised RBAC file. Runtime apply/rollback and effective role access verification pending.
- [x] Rebuild development database. Owner confirmed successful execution of migrate/up, rbac-migrate/up, project-migrate/up and project-rbac-migrate/up after app/drop and schema/seed/RBAC revisions. Runtime apply reported successful; detailed verification remains separate.
- [x] Verify migration histories after rebuild: owner supplied console output confirming 16 starter-kit DB, 3 starter-kit RBAC, 11 project DB (9 schema and 2 seed), and 1 project RBAC migration; total 31 applied.
- [ ] Verify rebuilt database structure (17 domain tables, 42 total expected), FK/index definitions, 85 domain permission definitions, administrator/manager 85 and user 48 direct project grants, and rollback/reapply. Verify effective backend access separately.
- [ ] Manual seed data review deferred to owner at owner's request; no separate seed-content/count testing required at this stage. Migration history confirms execution, not actual row counts or category correctness.
- [ ] Update generator master/transaction groups and model allowlist only; configuration committed in 94e7d67c89488d569ec2d913046617d8407317ad and model allowlist in 58772ef76050f98e578abe65b7ddbe00ec90f362; repository readback verified. Both lists cover 17 domain tables (10 master, 7 transaction including resident_disability). No generator algorithm or template changes. Owner reported regeneration of the previous 12 tables: 3 base models, 24 master CRUD files, and 18 transaction CRUD files overwritten; 0 new files. Local changes and runtime correctness not independently reviewed.
- [ ] Owner pulls the generator changes, previews and regenerates all schema base models to refresh relations, creates missing model/query and CRUD scaffolds for five new tables, and reviews diffs. Preserve existing extended models and query classes; review previous CRUD overwrites for custom logic. PHP lint and local generator execution with the expanded list remain pending.
- [ ] Stage 14.3.1: Income domain rules and IncomeQuery implemented in e5aba0b19daaec164451308820bc9155c7b7a2d9 and 6f83cd39a57cf1576b027905998e4e2fe9ba6e4e. New Income and Disability base/extended scaffolds verified on dev. Nonnegative integer bounds, inclusive range ordering, active overlap validation and amount lookup; generated base files unchanged. PHP lint and runtime validation pending. Concurrent range edits and restoring deleted ranges require additional safeguards; ordinary overlap validation alone is not a database invariant. Disability base rules already cover schema requirements; review soft-deleted junction filtering next.
- [ ] Stage 14.3.2: override Disability::getResidents() and Resident::getDisabilities() in extended models using via('residentDisabilities') to reuse the active junction query, instead of generated viaTable relations. Commits 2130630b8eacc5eecf6de1482408b07e3a97bee5 and 6d2b1dcb896f769b4cfe2ac887a49a4b0d983df6; repository readback verified. Disability schema rules and query class retained. PHP lint and lazy/eager relation runtime checks pending.
- [ ] Backend navigation brought forward at owner's request: five new modules added to backend/views/layouts/common.php in 2f3804363b7fd70ec276d1156ef8bcc6e347cd7a. Existing master and civil registration headers include new index permissions; each menu uses its corresponding permission, route and controller active state. All five generated controllers exist and contain corresponding CRUD checkAccess calls. Browser, icon rendering, translations and effective RBAC verification pending. No migration or role changes.
- [ ] Stage 14.3.3: Resident domain validation and named bride/groom relations implemented in 75f257f3604205c2800c1b83af9a7c48a0ba1aed and e18239a5620534b354cdc47f433cc2ff78896402. Optional NIK must contain exactly 16 ASCII digits; strict birth date format and no future date; helper code ranges; derived statuses excluded from safe attributes. ResidentQuery alive/deceased/byMaritalStatus (including NULL unknown) in c222c42f04aedf776f932768404319213f48369f. LifeStatusHelper added in 338fa4d3007b9e0798da268e04fa031e792e1197 with Indonesian labels and existing helper test extended. ResidentSearch explicitly allows status filters (4ca1bb3c8d78c895c70002fce2cb61d2d023aeff); resident form excludes status inputs, grid/detail/search show life status labels. Existing base models, family/disability relations and generated marriage aliases preserved. PHP/runtime tests not executed; generator overwrite can revert search/view customizations. Direct assignment and raw writes are not prevented by mass-assignment protection; transactional synchronization remains pending.
- [ ] Stage 14.3.4: ResidentDisability domain rules (positive FK IDs, existing generated required/exist/unique rules retained), deleted pair lookup and guarded restore in 32acb2a39add78319b93f9fa8af4866778bde969; query scopes byResident/byDisability in 63001ad1476545d5bcfa8d45d0d9700cc9ddba0f. Create workflow restores existing deleted pair only with both create and update authorization; preserves original ID, UUID, notes and creation audit; uses existing alert convention and explains restore in form. Controller commits 5b625d696ddaebca81f340b8cf3fb28a05099360 and 94a259024fd48d3f08db4475746e915ab83eb0a3. Existing database unique pair constraint retained; create catches integrity error if pair exists. Disability dropdown, eager loading, label/filter display and CRUD generator reference mapping updated, Indonesian messages added. Focused test ResidentDisabilityTest.php added in 5850f20ba4e7acd8210ce0a35993f0508e7758cd; owner verified the model test; effective authorization tests pending. Restore checks persisted references but is not serialized against concurrent parent soft deletion; update collision handling and generator overwrite of custom controller require review. No new permission, migration, or menu required. Owner confirmed ResidentDisabilityTest passed in the 20-test common unit suite.
- [ ] Stage 14.3.5: Marriage domain rules in 6ffd57f006e49bfe00142db81934f8225fe86b3d and MarriageQuery in 8817d0fb8e6e13184f69a5dee8b8d3e460a86833. At least one linked resident, distinct parties, positive FK IDs, strict date format, nondecreasing known event dates (proposal, engagement, legal marriage, reception, divorce), no future divorce; names remain required historical snapshots. Query scopes byResident/byGroom/byBride/confirmed/divorced, where confirmed means recorded marriage_date on or before the reference date, not proof of occurrence or ongoing marriage. Future marriage dates currently permitted but date passage alone must not confirm planned events for derived status; settle actual-versus-planned semantics before synchronization. Divorce with unknown marriage date remains allowed; decide status derivation for it. External spouse death, overlapping marriages, cancellation, sex/age policy, death chronology and restore/concurrency rules remain unresolved. Marriage controller/search/views and CRUD generator reference mappings updated for nullable resident dropdowns and display names; names remain manually entered snapshots. No schema or RBAC changes. Focused MarriageTest.php added in fde439b792cfa5d14f644ae038f14cc018b4a6d7; owner verified the model test on the separate test database. Indonesian validation messages added. Source readback for domain/query verified. Owner confirmed MarriageTest passed in the 20-test common unit suite.
- [ ] Stage 14.3.6: Deceased domain rules in 84b15570199ed2acb57ebb8e2601a9e5d58f27b0 and DeceasedQuery in 605b9d6611348fed2547bb961c87eef94e73f826. Positive resident ID, strict death/burial dates, death not before known birth or after today, burial not before death; future burial plans permitted. Existing unique resident constraint and active resident existence validation retained. Deleted record lookup and restore validate persisted data; Create workflow requires both create and update permissions and restores original details without applying submitted corrections (8084e7eea27342032229d941801e982553c758eb). Form guidance and date limit in 080912efa37bdcbc1dfb792ebc040a59c705b3d8, Indonesian messages in 27e5d569a15c67a597757c00fcccbf1ce5ed04d7. Focused DeceasedTest.php added in c816d504aca1d7e7c491f3b05a71725d62811cc9. Readback verified; owner verified the model test on the separate test DB. No schema, menu, RBAC or base model changes. Concurrent restore/corrections and resident soft deletion are not serialized; reverse birth-date correction validation and status synchronization pending. Custom controller/form must not be blindly regenerated. Owner confirmed DeceasedTest passed in the 20-test common unit suite.
- [ ] Stage 15.2–15.3: owner approved shared transactional life/marital status synchronization. Implemented ResidentStatusSynchronizer, Marriage/Deceased insert/update/softDelete/restore wrappers, Resident refresh methods and rejection of future legal marriage dates in atomic commit cd1233c7cd0530af613e980cc1cadf79a55865c8; rollback object state and stale deletion-state correction in f6a700fddd745e6118447cc90a90aed54d718433. Recompute actual old/new parties and spouses for death changes using MySQL locking reads and transaction/savepoint, update both statuses and audit only if changed, include soft-deleted resident rows without changing deletion state. Current confirmed marriage wins; otherwise latest ending event wins; unknown history NULL, divorce with unknown start is evidence of divorce, status of deceased resident evaluated at own death date, ambiguous same-day ending ties NULL, external spouse death not inferred. Legal marriage_date is actual event only; existing future/planned values, if any, require review, and unknown-date confirmed marriages/cancellation and external spouse death still lack representation. Added focused ResidentStatusSynchronizerTest in e696301227b4df6a0ac88970744433bf9b4e04c6 for transitions, reassignment, restoration and injected source-write failure; owner verified ResidentStatusSynchronizerTest (2 tests, 100 assertions), including source-write rollback and retry. Explicit status-write failure/concurrency tests pending. No schema/RBAC changes. Raw/bulk writes and direct Resident status assignment bypass synchronization; stale object reads and competing transactions require review; deadlock retry not implemented.
- [ ] Stage 15.4 initial family transaction integrity implemented in 744d496eb5021851fa6280d522231c3f4b56efdf, e04a0faffcea2998c4adfb7ed144d97f6a6768b1 and a8947a3b3e6e7f046ce06c5b335e6355fd82fde8. Header head_id authoritative; automatically create/promote current head, close historical role intervals and retain former head as a member with unknown relationship, same-day changes update existing role. New head must be active and living; death does not automatically select successor or end membership. Member mutations and restore check active references, overlaps and current header consistency; current head cannot be directly removed. Family soft deletion blocked while non-deleted memberships exist, including historical ones. MySQL locks and transaction/savepoint with rollback of source object state. Focused test added in d3b278cdccd56f62e340b97437edd0e3441c3889; owner verified FamilyMembershipSynchronizerTest (1 test, 27 assertions), including failed soft-delete state recovery. Dedicated atomic transfer operation completed in Stage 17.7.1; historical head overlap checks, other members' relationship review after succession, resident soft-delete protection, concurrency/deadlock verification, authorization policy for implicit detail writes, and reverse birth-date/death consistency remain pending. No migration or RBAC changes.
- [ ] Stage 16.1: inspected all 16 domain controllers; each extends BaseController, checks all five CRUD permissions, uses safe model load/save/delete, and restricts delete to POST. Fixed restricted user login (requires user role and resident.index), global allowlist limited to 16 demographic controllers and five CRUD actions, role-specific home redirect, guest denial in BaseController, and method contract in d342f1d6ea6bc8f3fd3afa7edebe4bfc347bbe72. Existing administrator/manager starter-kit access unchanged; user receives no loginToBackend grant and no system access. Restricted navbar system counts/logs and profile/account links; encode identity/log category labels in 90a0ae8e351077dec443b9c897dff71ba4e35e85. Explicit POST-only persistence added to all 16 controllers and generator controller template in 2267694f7d209adaff55cb1d69278d5f18f35025, 7990c6a3e92e7f8ac7e8b9fe11f2b134da2d34da, 0a7b0fb13776837892510e0a1cfbea010fc74f5e. No migrations or RBAC permission changes. Functional regression DemographicAccessCept.php (f350bf6df271366c4b76e017793091631451c15b, 1f874ee826257ab4d5ed37408ff550597b890e29) temporarily applies project RBAC to starter-kit test fixtures and checks user login/allowed routes/403/405; ResidentMassAssignmentTest.php added in 9a271b01ff92b14e1a4c0a9bb5ce3e592ab06454. Owner verified DemographicAccessCept and LoginCept in the backend functional baseline (2 tests, 19 assertions) and ResidentMassAssignmentTest in the passing common unit suite. Functional config disables CSRF; separate real-request CSRF verification required. Record-level and attribute privacy, existence disclosure (findModel before permission check), implied detail-write authorization, and dev-only debug/Gii configuration remain review items. No broad starter-kit refactor. Remaining privacy and CSRF review stays open.
- [ ] Stage 16.2: all ten master search models now use page size 20 (limit 1–100), default title/id order except Income min_amount/id, positive geographic IDs and nonnegative income filters. ProtectMasterReferences trait (d985768) applied to ten master models using direct active dependent relations; controller conflict feedback and Indonesian message added, generator controller template updated (0250e46). Focused MasterReferenceProtectionTest added in 273fb005; model test passed; concurrency tests pending. Master restore and transaction restore reference consistency remain review items. Owner confirmed MasterReferenceProtectionTest passed in the 20-test common unit suite.
- [ ] Stage 16.3: Resident model protects soft deletion while non-deleted Family, FamilyMember, ResidentDisability, Marriage or Deceased references exist, validates positive reference IDs and rejects birth dates later than recorded death (f15155e). ResidentSearch adds income eager loading, pagination, default name/id sorting, strict birth date filter, positive reference IDs and explicit unknown marital status filter (f6539e). ResidentController centralizes reference options and adds income dropdown sorted by min_amount, reports deletion conflict (47bb1c1); form/search/index/detail and generator reference mapping updated (fd6c026). Indonesian messages added (dbb04f6). ResidentIntegrityTest added (c7f66d4); model test and DeceasedTest both passed in the common unit suite. Ordinary validation and deletion checks are not serialized against competing writes; record-level and sensitive attribute authorization policy remains open. No schema or RBAC changes. Preserve custom search and status read-only forms during regeneration. Owner confirmed ResidentIntegrityTest passed in the 20-test common unit suite.
- [ ] Stage 16.4: Family/FamilyMember search pagination and date/FK validation (b11820b, 0c5345d), current/ended/future membership filters; controller reference options, conflict messages, family-scoped history provider, preselected family on member creation and additional module-level member permissions on header change (63f2b13, a6c60a4). Family detail membership grid, authorized links and membership status filters/form guidance (464b53d, e02b29f, 7f2863c, dd4d827). FamilyMember::transferTo() adds atomic close/open ordinary membership domain operation (65840be), not exposed in backend yet; concurrent lock order and same-day transfer restrictions require focused review. Indonesian messages (7bec5ae). Record-level permission for implicit member writes and reconciliation of unchanged headers, historic head overlap, transfer UI/action and runtime tests remain pending. No schema or RBAC changes.
- [ ] Stage 16.5: ResidentDisabilitySearch validates positive IDs, eager loads resident/disability, uses page size 20 (limit 1–100) and resident/disability/id ordering (d662e88). Controller centralizes lightweight reference options, handles confirmed MySQL duplicate-key conflicts for create/update excluding the current record, preserves create-plus-update authorization for restore, and surfaces deletion errors (9fc0c2c). Restore reads the persisted deleted pair, clears previous errors, checks active references and refreshes the instance after restoration (85b8a39); existing test extended for same-instance retry, dirty notes, and collisions with active/deleted pairs (d4b6344). Model test passed. Concurrent parent deletion and restore/update are not serialized; separate concurrency and RBAC tests remain necessary. No schema, menu or permission changes. Owner confirmed ResidentDisabilityTest passed in the 20-test common unit suite.
- [ ] Stage 16.6: MarriageSearch adds strict date and positive ID filters, bounded pagination (20, limit 1–100), marriage date/id descending order, recorded-event and external-spouse filters (187b25c). Event filters intentionally overlap and do not infer current marital status. MarriageController centralizes lightweight reference options, handles failed saves without validation errors and MySQL lock timeout/deadlock feedback, preserves domain transaction and RBAC checks (040e063). Grid/search filters and snapshot-name guidance with legal marriage/divorce date limits added (836f149, 1454299, fca962e); names remain manually editable historical snapshots, not synchronized with resident names. Indonesian messages (e8d44b2); MarriageTest extended for future legal date and snapshot preservation (5bbd81a). Model test passed; search-filter integration, delete concurrency handling and explicit status-write rollback tests pending. No schema, menu or permission changes. Owner confirmed MarriageTest passed in the 20-test common unit suite.
- [ ] Stage 16.7: DeceasedSearch adds positive resident ID, strict dates, inclusive optional death period bounds, burial date presence filter, resident eager loading and pagination 20 (limit 1–100), death date/id descending (fea132d). Controller shares lightweight reference options and create/update/restore persistence feedback, handles confirmed MySQL duplicate resident collisions and transient lock errors, preserves create-plus-update restore authorization (4a0d874). Deceased restore clears prior errors and synchronizes persisted attributes after restoring within existing status transaction (1cc5878). Search form and index expose period/burial filters (375e9d3, a5cbbd2); Indonesian messages (4251037). DeceasedTest extends active reference deletion protection, restore retry, unsaved notes, derived life status and update collision checks (4a1e26f). Model test passed; search integration tests pending; concurrency of resident deletion/birth correction, delete lock feedback and explicit derived-status failure tests remain open. No schema/menu/RBAC changes. Owner confirmed DeceasedTest passed in the 20-test common unit suite.
- [ ] Stage 16.8: reviewed all 16 search models for bounded pagination, deterministic default order, eager loading and invalid-filter handling. Reduced reference option projections in Regency, District, Village, Resident, Family and FamilyMember controllers (4c246d8, 1bf9edb, aad8869, 9c79580, bcc79ff, bd01fb2); generator reference options and search pagination/order updated (6f92ae4, cb51cf6). Existing BaseQuery and family/status query scopes retained. Reviewed schema indexes; additional composite indexes deferred until EXPLAIN ANALYZE with representative synthetic data. BaseQuery regression tests, benchmark, generator dry run and scalable reference selectors remain pending. No schema changes.
- [ ] Stage 17.1: reviewed native GridView, DetailView, ActiveForm and shared ActionColumn; retain AdminLTE 3/Bootstrap 4 without new dependencies. Updated console CRUD view templates with auto-layout table, minimum column widths, padded pager and compact action columns (1ab9cd9, 8d64af8), permission-aware Cancel/Back navigation and responsive detail wrapper (1505262, e2ef158). Applied pilot to Religion index/detail/form (bd92982, 89ceb0b, 6253303). Prefer concise listing columns, complete detail, encoded text, translated reference/status labels, server-side validation and read-only derived/audit fields. Existing custom views are not regenerated. Browser verification and template dry run pending.
- [ ] Stage 17.2 (template-first revision): prioritize demographic console Gii conventions before applying them to existing MVC. CRUD generator adds compact listing profiles, LifeStatusHelper, strict date/positive FK/nonnegative Income filters, integer amount formatting, date search inputs (2de4032), reused reference choices, Income ordering and Family fallback labels (fe322d5). Templates add advanced search, responsive search form and reset link, status search safe attributes and model-specific default ordering (4f1b88d, 7bf0f85, a58e59c). Existing custom MVC not overwritten; base model/query templates already follow shared contracts and were retained. Starter-kit web CRUD remains separate. Generator preview and runtime verification pending; custom workflow parity not guaranteed on overwrite.
- [ ] Stage 17.3: compared all ten existing master controllers/search models with the console Gii conventions. Master domain protection remains in extended models and is not overwritten by CRUD generation. Console-only template revisions: numeric Income inputs and optional maximum hint (92d46ca), exact numeric/reference filters even for string PHP column types (6a06900), single advanced search form with active-filter expansion to avoid duplicate inputs (0deed85), shared referenceOptions method (d116c08); Indonesian hint (8ff0833). Starter-kit backend Gii unchanged. Existing generated MVC deliberately not overwritten. Owner must run master preview and review generated output before regeneration; browser and runtime verification pending.
- [ ] Stage 17.3.1: moved reference selection into twelve related extended models; nine existing controllers delegate to them without overwriting custom workflows. BaseActiveRecord, BaseQuery and generated schema models retained. Console CRUD preferences moved to configuration (980ecad, 5dfa275); search ordering and read-only search fields generalized (04bafdb); controller template no longer generates mandatory referenceOptions method (eab88e3). Runtime, generator preview and regression verification pending. Model generator allowlist remains project-specific; no backend Gii or schema changes.
- [ ] Stage 17.4: added opt-in Select2 reference lookup for Resident and Family (existing Composer dependency), selected-label lookup and bounded search (b5d72e4, 16b0382), GET JSON endpoints with existing index permissions and no-store (9d45f15, d7c20d3, d3a7352), presentation-only backend ReferenceSelect widget (104653b), integrated existing Family, FamilyMember, ResidentDisability, Marriage and Deceased controllers/forms/search/grid without regeneration. Deceased uses its visible search form rather than duplicate inline filters. General console templates unchanged deliberately: domain-specific AJAX routes and workflows are custom MVC; optional generator integration deferred until a reusable configuration contract is verified. Browser/runtime, authorization and pagination tests pending. No migrations or dependencies added; full geographic/master dropdowns remain until Stage 17.5.
- [ ] Stage 17.5: implemented native Krajee DepDrop/Select2 (existing locked versions 1.0.6/2.2.4, Bootstrap 4) on Family create/update. Extended Regency/District/Village provide parent-scoped active options (245a359, 4de9c12, 3adb533); POST JSON endpoints validate one parent ID, require parent and child index permissions, retain CSRF and no-store (9f2c306, dd18994, a86f5ca, 316b7cb). Family form receives scoped initial options; existing independent Index/search filters retained (1b5a7ec). DepDrop uses preloaded initial choices rather than automatic initialization (8f320c3); incomplete or mismatched geography falls back to independent selectors and warning for explicit correction (73e9492, d45ad00). Blank hidden inputs clear disabled child fields; form-specific AJAX pending/error guard and cancellation of superseded requests reduce accidental clears (01955a7). Indonesian feedback (aa91082). GeographicReferenceTest covers parent isolation, invalid IDs, deleted references and Family validation (3eb4b55). Browser behavior, clearing and rapid parent changes, CSRF/RBAC endpoints remain unverified; targeted model test passed. Existing nullable geographic policy retained; no schema, RBAC migration, Composer or Gii changes. Master geographic reparenting integrity remains pending. Owner confirmed GeographicReferenceTest passed in the 20-test common unit suite.
- [ ] Stage 17.6: aligned six transaction modules (Resident, Family, FamilyMember, ResidentDisability, Marriage, Deceased) with existing console CRUD presentation conventions without regeneration. Compact grids, auto layout, padded pager, one collapsible advanced search, responsive search fields, date inputs, error summaries and reset links; permission-aware Back/Cancel and responsive detail views. Retained custom AJAX references, independent geographic search filters, Family DepDrop, membership history and domain persistence workflows. Existing special search filters remain in advanced search. No template, controller, model, RBAC, dependency or schema changes. Source implementation committed; browser/runtime verification pending.
- [x] Stage 17.7.1: dedicated FamilyMember transfer action/form with remote Family selector, existing create/update/view and family.index permissions, GET display/POST mutation, CSRF retained. Extended model validates date and relationship, locks and checks source, atomically closes old period and inserts successor, rolls back on failure. Transfer excludes head memberships and future/same-start dates; notes copied to successor. Targeted FamilyMemberTransferTest added (a784c96). Source implementation and domain runtime verified by FamilyMemberTransferTest (2 tests, 58 assertions); ordinary Update history protection completed in Stage 17.7.3. Dedicated HTTP access, browser and concurrency verification tracked separately below. No Gii or migration changes.
- [x] Stage 17.7.2: dedicated Family change-head action and form; Family::changeHead delegates to existing transactional synchronizer; stale head comparison under lock and expected head form field, existing permissions and CSRF, ordinary backend update rejects direct head changes. Living former head stays with unknown relationship; earlier deceased head periods close on succession day without successor, same-day role corrections retain existing row to avoid zero-length periods. No automatic reassignment on death. FamilyHeadSuccessionTest covers rollback, conflicting family membership, deceased head replacement and stale source (54bf36f). Domain runtime verified by FamilyHeadSuccessionTest (1 test, 23 assertions); dedicated HTTP access, browser and concurrency verification tracked separately below; same-day historical precision limited by date-only schema. No Gii or migration changes.
- [x] Stage 17.7.3: ordinary FamilyMember updates are notes-only; existing identity, relationship and period changes are rejected even when validation is disabled. Transfer uses a private source-closure method within the existing locked transaction; head synchronization is unchanged. Update form displays read-only history, controller restores persisted history fields after failed submissions, Indonesian messages and regression coverage added. Owner confirmed PHP lint passed for all five affected PHP files. Owner provisioned separate test DB and reported all four streams applied (16 starter-kit DB, 3 starter-kit RBAC, 10 project DB, 1 project RBAC; 80 permissions, user 44). Initial Codeception runs failed before assertions due to missing common unit user identity configuration; configuration and AuditBehavior regression test committed in dad9f912ee30a14e28823c90c23818db2ecc7df8. Owner rerun after identity configuration: ordinary history protection passed; transfer and membership integrity tests raised undefined old is_deleted key; succession fixture attempted a now-prohibited ordinary start_date update. Align synchronizer with getOldAttribute('is_deleted') and seed historical fixture directly within its rollback transaction. Owner confirmed lint passed for the two PHP files in 3209ad5; AuditBehaviorTest (1/2 assertions), FamilyMemberTransferTest (2/58), and FamilyHeadSuccessionTest (1/23) passed. FamilyMembershipSynchronizerTest exposed rollback state pollution (is_deleted NULL on subsequent save). Both synchronizers now share sparse attribute capture/restore on the project BaseActiveRecord, retaining explicit nulls, old attributes, and errors; regression assertions cover rejected soft delete and failed resident-status insert/retry. Owner corrected new-record lifecycle during attribute capture (2afb9ca). Owner reported all seven targeted tests passed (210 assertions) and full common unit suite passed (20 tests, 446 assertions). Backend functional baseline blocked during fixture initialization because nine inherited fixtures used unprefixed table names; owner confirmed physical prefixed table exists. Updated fixture declarations to Yii table-prefix syntax without changing fixture data. Fixture initialization subsequently passed (e628228). Backend functional routing fixed by overriding request baseUrl in the common functional configuration; owner verified both backend functional tests passed using explicit PHP CLI output buffering. Domain implementation and common unit regression verified; dedicated HTTP access, forged-request, browser and concurrency verification tracked separately below. Historical corrections and soft-delete/restore policy remain separate tasks.

#### Stage 17.7 verification checklist (2026-12-04)

- [x] Separate test database provisioned; 30 migrations applied (16 starter-kit DB, 3 starter-kit RBAC, 10 project DB, 1 project RBAC); 80 project permissions and 44 user grants reported.
- [x] Common unit identity configuration and audit regression; synchronizer default-attribute and rollback-state fixes, including new-record lifecycle correction (2afb9ca); owner confirmed targeted tests: 7 tests, 210 assertions, zero errors/failures.
- [x] Full common unit suite: 20 tests, 446 assertions, zero errors/failures; reconfirmed after fixture prefix fix e628228.
- [x] Nine inherited fixture table names made prefix-aware (e628228); backend fixture initialization verified.
- [x] Functional request baseUrl isolated from deployment; PHP CLI session header workaround verified with `php -d output_buffering=65536 vendor/bin/codecept run -c tests/backend functional`. Root AGENTS instruction committed in a9b8756. Do not rely on CLI php.ini output_buffering.
- [x] Existing backend functional baseline: DemographicAccessCept and LoginCept, 2 tests, 19 assertions, zero errors/failures. General demographic CRUD access, restricted routes and method checks covered; not dedicated family workflow authorization.
- [x] Dedicated transfer/change-head HTTP and RBAC tests, including missing individual permissions, guest, allowed users, HTTP methods, stale state and no mutation on GET. Implemented FamilyWorkflowAccessCept.php using existing functional suite and synthetic transaction-isolated fixtures; covers both GET and POST permission denials, three authorized roles, unsupported methods, conflict responses and persisted successful/unchanged state. Owner confirmed PHP lint and existing common unit suite (20/446) passed; full backend functional suite reported 3 tests, 135 assertions, 1 failure (403 instead of 409 after permission restoration). Debug trace showed stale earlier permission denials; test now resets User identity access cache, checks all effective permissions before each denied request, and verifies restored GET access and unchanged data after each iteration. Owner verified corrected test (92abed8): PHP lint, targeted debug run, full backend functional suite (3 tests, 403 assertions) and common unit suite (20 tests, 446 assertions) passed. Debug trace confirms individual permission checks and restored access. CSRF remains separate.
- [x] Forged POST tests for membership history and ordinary family head update; verify persisted state. FamilyHistoryProtectionCept.php implemented with synthetic active/historical memberships, individually forged protected fields, mixed notes, historical reopening, ordinary head replacement/clearing, internal attributes, and legitimate notes edits; owner confirmed lint passed, targeted run failed at the first error-summary selector (1 test, 34 assertions), full backend functional run reported 4 tests, 437 assertions, 1 failure, and common unit passed (20 tests, 446 assertions). Adjusted selectors for Bootstrap 4 ActiveForm and moved persistence assertions before HTML checks (8fa6358). Owner rerun: lint passed, targeted run 1 test / 35 assertions / 1 failure, full backend functional 4 tests / 438 assertions / 1 failure, common unit 20 tests / 446 assertions passed. First forged family_id request preserved the database snapshot; HTML artifact contains the expected translated validation message and Bootstrap alert markup despite seeElement failure. Replace CSS-structure assertions with translated message checks scoped to each form, retaining persistence assertions. Owner rerun (6b18eaa) again failed at the first message assertion (targeted 1/35, full functional 4/438, one failure each; common unit 20/446 passed). Debug shows POST response for the active membership but see() inspects the preceding historical GET. Verified locked lib-innerbrowser 3.1.3 source: sendAjaxRequest does not replace navigation crawler; grabPageSource reads the latest internal response. Keep raw forged payloads and parse the latest response with the existing Symfony DomCrawler, asserting the translated message inside validation-summary list items (not static form hints). Owner verified fe77d39: PHP lint passed, targeted test 1/89, backend functional 4/492, common unit 20/446, no failures; transaction rollback confirmed. Functional configuration disables CSRF by default.
- [x] Family workflow CSRF verification: FamilyWorkflowCsrfCept.php enables validation at the application before-request event for this test only because Codeception recreates the request component. Test missing and invalid token rejection (400, unchanged records), valid token from the rendered form (302, persisted transfer/head succession), and restore test configuration in finally. Owner verified 42d354c: lint passed, targeted 1/48, full backend functional 5/540 and common unit 20/446, no failures; both workflows rejected missing/invalid tokens with 400 and accepted valid tokens with 302; rollback confirmed. Other demographic endpoints and browser CSRF behavior remain separate.
- [ ] Concurrent transfer/change-head tests with independent DB connections, lock contention, stale operations and atomic rollback. FamilyConcurrencyTest.php adds committed synthetic fixtures in the existing common unit suite, guards the dedicated MySQL database and InnoDB tables, verifies distinct session IDs, forces lock timeout 1205 at source and later workflow locks, compares full snapshots, retries, rejects independently loaded stale operations, and physically cleans only test-owned IDs. PHP lint and runtime pending. This controlled contention test does not establish actual deadlock handling or every simultaneous interleaving.
- [ ] Backend acceptance login suite and manual browser verification of family/member forms, history, AJAX selectors, responsive layout and translations. Existing PhpBrowser suite does not execute JavaScript.
- [ ] Direct BaseActiveRecord snapshot/restore contract regression test (currently covered indirectly by synchronizer tests).
- [x] Document explicit functional-test CLI buffering command in tests/README.md.
- [ ] Verify frontend functional suite separately.
- [ ] Review repeated View::endPage asset registration warnings in functional debug output; investigate lifecycle before changing application or vendor code. No test failure attributed to these warnings.

Completed Stage 17.7.1–17.7.3 entries above mean source implementation plus verified domain tests, not completion of the separate HTTP, browser or concurrency checks. Fixture suites can replace/unload test users and RBAC data; migration history alone does not guarantee seed records remain present.

- [ ] Stage 17.7.4–17.7.6: marriage/divorce, death registration, soft delete/restore workflows. Stage 17.8 internationalization and responsive review; finish local master regeneration/verification. Stage 19 targeted transaction and RBAC tests.
- [ ] Test marriage, proposal-only, divorce, remarriage, spouse death, external spouse, unknown history, duplicate deceased record, corrections, soft delete/restore, concurrency, multiple disabilities, income boundaries, membership and RBAC. Run targeted then broader Codeception tests on separate test DB.
- [ ] Review diffs, commit each verified logical change, update documentation and resume remaining prior phases. Birth and migration remain future work; divorce is represented in marriage for now.

### Dapodik seed reference review (2026-12-02)

Use a documented historical Dapodik-derived baseline, not an assertion of compatibility with the latest internal reference database. Sources:

- https://disdikbud.batangkab.go.id/lamp/info/20230627094312-14-0-Formulir_Peserta_Didik_inputan_Dapodik.pdf — district education office form, PDF pages 1–2; primary baseline for codes 01–12 occupation and 01–07 income.
- https://sma1sapuran.sch.id/wp-content/uploads/2020/11/Formulir-Dapodikdasmen.pdf — comparison form, needs code 08 Laras (E) and same seven income categories.
- https://obj.pauddasmen.id/dapodik/Panduan_Lengkap_Aplikasi_Dapodik_versi_2026.pdf — version 2026 guide, confirms category-selection workflow but does not establish the complete current code list.
- https://id.scribd.com/document/992517144/01-Form-Biodata-Dapodik-Murid-Baru-SMA-Madani-2026-2027 — secondary school-form copy, supports occupation 13 and 99 and shows conflicting income code sets. Not authoritative.
- https://dapo.kemendikdasmen.go.id/unduhan — official download endpoint returned HTTP 403; current internal reference export not obtained. PDF screenshot retrieval failed; historical forms compared via extracted text. Exact release and latest database codes remain unverified.

Proposed occupation seed (14 rows): 01 Tidak Bekerja; 02 Nelayan; 03 Petani; 04 Peternak; 05 PNS/TNI/Polri; 06 Karyawan Swasta; 07 Pedagang Kecil; 08 Pedagang Besar; 09 Wiraswasta; 10 Wirausaha; 11 Buruh; 12 Pensiunan; 13 Tenaga Kerja Indonesia; 99 Lainnya. Last two are secondary-source additions. Exclude deceased and not-applicable categories; do not replace last occupation on death.

| Historical income code | min_amount | max_amount |
| --- | ---: | ---: |
| 01 | 1 | 499999 |
| 02 | 500000 | 999999 |
| 03 | 1000000 | 1999999 |
| 04 | 2000000 | 4999999 |
| 05 | 5000000 | 20000000 |
| 06 | 20000001 | NULL |
| 07 | 0 | 0 |

Bounds are project normalization of monthly whole IDR, inclusive and nonoverlapping. Unknown income is a NULL resident FK, not zero. Do not add overlapping alternative income bands from other releases.

Proposed disability seed (13 rows), based on historical needs categories, with normalized respectful labels: 02 Netra (A), 03 Rungu (B), 04 Grahita Ringan (C), 05 Grahita Sedang (C1), 06 Daksa Ringan (D), 07 Daksa Sedang (D1), 08 Laras (E), 09 Wicara (F), 10 Disabilitas Ganda (G), 11 Hiperaktif (H), 14 Kesulitan Belajar (K), 17 Sindrom Down (P), 18 Autisme (Q). Code 08 is visible in the comparison form, missing in the Batang text. Hiperaktif and Kesulitan Belajar are educational reference categories, not automatic proof of disability; use only when relevant documented functional disability is established. Exclude 01 Tidak (absence is not a disability), 12 Cerdas Istimewa, 13 Bakat Istimewa, 15 Narkoba, 16 Indigo. Empty junction is not proof of no disability; assessment policy remains pending. Do not infer diagnoses from labels.

Historical codes are documentation mappings, not local auto-increment IDs. Preserve unrelated seed UUIDs; assign distinct stable UUIDs to new categories. No new source-code column is proposed. Record label normalization and source mapping in seed documentation.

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
- [x] Use `identity_number` (NIK) and `stay_permit_number` (KITAP) as resident field names.
- [x] Place UUID last on all demographic tables; use UUID v4 generated by the model or seed process.
- [x] Use `id`, `title`, `description` as the first three columns of all reference tables.
- [x] Store four direct geographic foreign keys on family and use cascading dropdowns with server-side hierarchy validation.

## Agreed model and Gii architecture

- [x] Do not use Mootensai or add its Composer dependencies. Use native Yii2 Gii with project templates under console/components/generator/_gii.
- [x] Align common/base with yii2-news conceptually: BaseActiveRecord, BaseQuery, BaseController and existing MultiModel; do not copy Mootensai-specific behavior, RelationTrait or optimistic locking (no verlock column).
- [x] Generate schema-only models in common/models/base; create extended models in common/models and queries in common/models/query only when missing. Regeneration must never overwrite existing extended models or query classes.
- [x] Attach UuidBehavior and AuditBehavior once in BaseActiveRecord. Extended behaviors merge parent configuration.
- [x] Centralize soft delete/restore in BaseActiveRecord, not a separate SoftDeleteBehavior. Normal instance delete and deleteSafely use soft delete; no physical-delete fallback. Bulk/raw SQL operations bypass instance lifecycle and are not normal CRUD paths.
- [x] BaseQuery defaults to non-deleted records; active(), deleted(), withDeleted(), byId(), byUuid() provide explicit scopes. Membership activity is a separate domain concept.
- [x] BaseController provides checkAccess(permission, model); preserve existing GlobalAccessBehavior and project RBAC stream.
- [x] Preserve starter-kit models/controllers/templates and MultiModel. Use explicit transactions for multi-model operations, reviewing MultiModel before integrated KK entry.
- [x] Consolidate project Gii classes and templates in console/components/generator/_gii; keep starter-kit Gii separate. Remove obsolete common/templates/mootensai only after replacement works.

## Console generation workflow (agreed)

- The project owner generates all demographic models, query classes, search models, controllers and views locally via console. Do not generate or commit those application files on the owner's behalf.
- Use console/controllers/GeneratorController.php with separate ModelGenerator and CrudGenerator components and central console/components/generator/config/config.php.
- Reuse native Gii and the project templates under console/components/generator/_gii; no Mootensai dependency.
- Commands: generator/model-list, generator/model, generator/model-all, generator/model-group, generator/crud, generator/crud-master, generator/crud-transaction. Support preview, --dryRun=1 and confirmation. Only base models may be overwritten; preserve existing custom models, queries and CRUD files.
- Resolve the table prefix from the configured DB connection. Master and transaction table groups are configured using logical table names. Do not run a permissions script automatically.

## Common columns

| Column | Type | Proposed constraints |
| --- | --- | --- |
| id | INT | NOT NULL, PRIMARY KEY, AUTO_INCREMENT |
| created_at | DATETIME | NOT NULL |
| created_by | INT | Nullable |
| updated_at | DATETIME | Nullable |
| updated_by | INT | Nullable |
| is_deleted | BOOLEAN | NOT NULL DEFAULT 0 |
| deleted_at | DATETIME | Nullable |
| deleted_by | INT | Nullable |
| uuid | CHAR(36) | NOT NULL, UNIQUE |

UUID is a stable public/integration identifier, not an authorization mechanism. A unique index accelerates UUID lookups and enforces integrity but adds write/storage overhead; no redundant ordinary index is needed. Internal relations use INT IDs. Actor foreign keys reference user.id with ON DELETE SET NULL and ON UPDATE RESTRICT; system/import actors may be null. Store audit timestamps in UTC. Death and migration are domain events, not soft deletion.

## Proposed reference data

Tables: religion, education, occupation, nationality, income, disability, province, regency, district, village. Use `title VARCHAR(200) NOT NULL` for labels and `description TEXT NULL` immediately after title. Geographic hierarchy: province -> regency -> district -> village, with required parent foreign keys. Confirm official codes and seed sources.

Helpers: SexCodeHelper, BloodTypeHelper, MaritalStatusHelper, LifeStatusHelper, FamilyRelationshipHelper. Stable numeric codes, translated labels and model validation. Proposed SMALLINT columns without _id suffix. The resident field is sex_code (agreed).

SexCodeHelper contract (agreed): store SMALLINT codes MALE = 1 (Male / Laki-laki) and FEMALE = 2 (Female / Perempuan). Keep persisted codes stable. Provide static getList() with translated labels via Yii::t(), and getLabel(int $code): ?string returning null for unknown codes. Validate non-null resident sex codes against the allowed values 1 and 2; required/nullability policy remains part of schema review.

### Initial helper code mappings

All helpers are under common/helpers/, use Yii::t('common', ...), expose getList(): array and getLabel(int $code): ?string, and return null for unrecognized codes. Database NULL remains separate from an explicit unknown blood type. These are internal application codes, not verified official administrative codes; confirm the three newly proposed mappings before storing data.

- SexCodeHelper: MALE=1, FEMALE=2 (agreed).
- BloodTypeHelper: A=1, B=2, AB=3, O=4, A_POSITIVE=5, A_NEGATIVE=6, B_POSITIVE=7, B_NEGATIVE=8, AB_POSITIVE=9, AB_NEGATIVE=10, O_POSITIVE=11, O_NEGATIVE=12, UNKNOWN=13.
- MaritalStatusHelper: NEVER_MARRIED=1, MARRIED=2, DIVORCED=3, WIDOWED=4.
- LifeStatusHelper: ALIVE=1, DECEASED=2 (agreed; implementation pending).
- FamilyRelationshipHelper: HEAD=1, HUSBAND=2, WIFE=3, CHILD=4, CHILD_IN_LAW=5, GRANDCHILD=6, PARENT=7, PARENT_IN_LAW=8, OTHER_RELATIVE=9, DOMESTIC_WORKER=10, OTHER=11.

Do not renumber persisted codes. Model validation will use the helper code lists.

## Proposed domain schema

All tables below include common columns. Types and constraints other than agreed requirements are provisional.

| resident column | Type |
| --- | --- |
| identity_number | CHAR(16), nullable, unique |
| resident_name | VARCHAR(200) |
| sex_code | SMALLINT |
| birth_place | VARCHAR(100) |
| birth_date | DATE |
| blood_type | SMALLINT |
| religion_id | INT |
| education_id | INT |
| occupation_id | INT |
| income_id | INT NULL |
| marital_status | SMALLINT NULL, persisted derived |
| life_status | SMALLINT NOT NULL DEFAULT 1, persisted derived |
| nationality_id | INT |
| passport_number | VARCHAR(50), nullable |
| stay_permit_number | VARCHAR(50), nullable |
| father_name | VARCHAR(150) |
| mother_name | VARCHAR(150) |
| notes | TEXT NULL |

The identity_number field stores NIK. KITAP identifies an Indonesian permanent stay permit card for eligible foreign nationals. Retain nullable passport_number and stay_permit_number as source-document fields. Defer father_id and mother_id self-references; preserve source names even when parents are not registered.

| family column | Type |
| --- | --- |
| family_card_number | CHAR(16) |
| address | TEXT |
| rt | VARCHAR(3) |
| rw | VARCHAR(3) |
| province_id | INT |
| regency_id | INT |
| district_id | INT |
| village_id | INT |
| postal_code | CHAR(5) |
| issued_date | DATE |
| notes | TEXT NULL |

Current family data; resolve whether issued_date should be derived from family_card rather than duplicated. Store all four geographic IDs directly. Filter dependent dropdowns by parent and validate their hierarchy on the server.

| family_member column | Type |
| --- | --- |
| family_id | INT |
| resident_id | INT |
| family_relationship | SMALLINT |
| start_date | DATE, nullable if unknown |
| end_date | DATE, nullable |
| notes | TEXT NULL |

Family 1:N family_member N:1 resident. Preserve previous membership when residents move. Define date interval semantics, prevent overlapping active memberships and enforce one active head per family where applicable. Do not invent dates from KK issuance. The initial migration requires family_id and resident_id; family_relationship is nullable until known. Period indexes support lookups but do not enforce non-overlap or a single active head; implement transactional validation after the interval rules and relationship codes are agreed.

| family_card column | Type |
| --- | --- |
| family_id | INT |
| family_card_number | CHAR(16) |
| issued_date | DATE |
| document_path | VARCHAR(255), nullable |
| notes | TEXT, nullable |

One family may have many source documents; the card number alone is not unique in this history table. Private file storage is optional; review existing storage facilities before implementation. No complete historical snapshot is proposed yet; without the original document the historical contents cannot be reconstructed. Evaluate whether to retain this table; any removal after data exists requires a safe migration and retention decision.

## Design checklist

- [x] Confirm UUID UNIQUE, UUID v4 generation policy and final column position.
- [x] Confirm sex_code as the resident field name.
- [x] Confirm INT AUTO_INCREMENT PRIMARY KEY id on every demographic table.
- [x] Confirm SexCodeHelper as the helper class name.
- [x] Confirm SexCodeHelper numeric codes: MALE = 1, FEMALE = 2.
- [x] Confirm getList(), getLabel(), translated labels and allowed-code validation.
- [x] Confirm reference tables, title and description naming.
- [ ] Confirm official codes and seed datasets.
- [ ] Verify actual KK fields, including marital/divorce dates and unknown values.
- [x] Confirm NIK and current KK uniqueness and nullable policy.
- [ ] Implement and verify NIK/current KK format validation.
- [ ] Confirm audit nullability, actor references, timezone and soft-delete semantics.
- [x] Defer parent self-references.
- [ ] Define membership interval rules, head changes and concurrent updates.
- [ ] Define family_card ownership of number/issue date, document access and retention.
- [ ] Review ERD, indexes, foreign keys, deletion policies and privacy/RBAC.

## Historical implementation checklist (previous baseline; resume after revision)

### Phase 1 — Database migrations

- [ ] Complete schema review and remaining design decisions for each table before implementation.
- [x] Apply demographic reference migration (initial up/down passed; current tables confirmed by project owner).
- [x] Apply geographic reference migration (tables confirmed by project owner).
- [x] Apply resident migration (table confirmed by project owner).
- [x] Apply family migration with four direct geographic foreign keys (table confirmed by project owner).
- [x] Apply family_member migration (table confirmed by project owner).
- [x] Apply provisional family_card migration (successful local application confirmed by project owner).
- [x] Prepare initial reference seed migration with inline PHP dataset in common/migrations/project/seed, discovered automatically by project-migrate (7 religion, 10 education, 32 occupation, 2 nationality records; starter labels, not official exhaustive codes).
- [x] Add initial owner-specified geographic seed hierarchy: Aceh / Lhokseumawe / Muara Satu / Batuphat Barat; reuse existing active records by title and parent ID.
- [ ] Verify seed migration runtime when owner reports results; obtain verified geographic dataset and official reference code lists separately.
- [x] Confirm existence of the first 11 demographic tables with configured t_ prefix and starter-kit tables (owner screenshot).
- [ ] Verify full project rollback and rebuild when needed on a disposable database; verify indexes, foreign keys and data integrity during model implementation.

### Phase 2 — Shared models and helpers

- [ ] Inspect existing helpers, behaviors, storage and tests on dev.
- [ ] Verify SexCodeHelper (implemented on dev with agreed codes, translations and unit test; runtime verification pending).
- [ ] Review and verify BloodTypeHelper, MaritalStatusHelper and FamilyRelationshipHelper (implemented on dev with proposed internal codes, Indonesian translations and unit test; confirm code mappings before persisting data).
- [ ] Verify UuidBehavior and AuditBehavior (implemented on dev; attach only once; Yii runtime verification pending).
- [ ] Verify BaseActiveRecord, BaseQuery and BaseController (implemented on dev without Mootensai; runtime checks for soft-delete/restore, UTC audit, query aliases, relations and RBAC pending).
- [ ] Review existing MultiModel transaction/error handling before integrated forms.
- [x] Verify native Gii demographic-model generation and console model commands (owner confirmed model-list, Religion dry-run and model-all writing 36 files; reviewed District base, extended and query examples).
- [ ] Verify regeneration preserves extended models and query files; verify persistence and query scopes at runtime.
- [x] Verify initial CRUD preview (owner confirmed District and Resident dry runs, eight files each, before template relocation).
- [x] Consolidate generator classes, config and templates under console/components/generator; document console workflow in its README.md.
- [x] Owner confirmed console CRUD generation after relocation: 64 master and 32 transaction files written (96 CRUD files; 132 total with models).
- [ ] Verify model preview/regeneration after relocation and generated CRUD runtime (internal field filtering, dropdowns, search, relation labels and RBAC).
- [ ] Add scalable resident/family lookup and dependent geographic dropdowns before production use; current reference dropdowns load all active choices. Implement server-side hierarchy, helper and membership validation in canonical models; review privacy and authorization of related records.
- [ ] Review behavior of deleted references, restore workflow and grid column selection for sensitive resident fields.
- [x] Owner generated all 12 CRUD scaffolds locally via console, including Religion.
- [ ] Verify Religion pilot CRUD and soft-delete behavior after applying permissions.
- [ ] Remove unused Mootensai templates after pilot verification; do not install Mootensai.
- [ ] Create and test reference and geographic ActiveRecord models.
- [ ] Create and test Resident, including SexCodeHelper validation and rejection of invalid codes.
- [ ] Create and test Family, FamilyMember and FamilyCard models, including hierarchy and temporal membership validation.

### Phase 3 — Backend

- [ ] Review existing Gii templates.
- [x] Apply project RBAC migration m261201_110000_init_demographic_permissions (owner confirmed successful application and creation of 60 permissions).
- [ ] Verify effective role access in browser for m261201_110000_init_demographic_permissions (implemented on dev; 60 module.action permissions, lower camel case for compound modules). Historical baseline grants: administrator and manager all 60 CRUD permissions, regular user no new grants. Superseded by the revised 85-permission / 48-user-grant project policy above. Project owner may adjust permissions later. Preserve starter-kit role hierarchy; reject existing permission collisions to protect rollback.
- [ ] Implement reference and geographic CRUD, then resident and family CRUD.
- [ ] Implement cascading geographic dropdowns and server-side hierarchy validation.
- [ ] Implement membership and family card management, respecting temporal constraints and document privacy.
- [ ] Verify backend navigation (implemented on dev in backend/views/layouts/common.php: Civil Registration and Master Data sections with permission-based visibility, geographic submenu, English/Indonesian labels; Articles submenu removed, remaining starter-kit menus preserved).
- [ ] Verify access control, soft deletion and CRUD behavior.

### Phase 4 — Population data entry and future development

- [ ] Implement integrated KK entry and transactional persistence.
- [ ] Evaluate family_card implementation before deciding whether to retain it.
- [ ] Implement KK import and demographic reporting in separate increments.
- [ ] Plan resident_birth and resident_migration later; marriage, divorce and deceased are covered by the next-work revision above.
- [ ] Test demographic events without treating them as deletion.
- [ ] Integrate frontend dashboard.
- [ ] Update documentation and mark each completed, verified task.

## Repository implementation rules

Use Yii2 $this->primaryKey() for each demographic id column on MySQL. Use project migrations under common/migrations/project/db/ with safeUp/safeDown, Yii schema builders and prefixed table references. Keep RBAC in its separate stream. Shared canonical models belong in common/models/. Follow AGENTS.md and .agents/se_principle.md; reuse framework behaviors where possible. Work exclusively on dev; keep changes small and reversible. This document tracks design and implementation status; unchecked implementation items are not verified.
