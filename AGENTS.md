# AGENTS.md — Repository Instructions

**Role: HOW TO WORK.** This document guides coding agents working on the `yii2-demographic` repository. It defines repository-specific development instructions, architecture conventions, and workflow expectations. It does not replace project documentation, functional specifications, or describe unimplemented features as current behavior.

## Repository workflow

- Work only on the `dev` branch unless explicitly instructed otherwise.
- Read the relevant documentation and existing implementation before modifying code.
- Preserve existing behavior and starter-kit structure unless a change is required by the task.
- Prefer small, focused, reversible changes over broad refactors.
- Do not modify unrelated files.
- Preserve existing uncommitted or remote work.
- Run targeted verification after each logical change, then broader checks when appropriate.
- Use English for source code, comments, docblocks, tests, and commit messages.
- Keep commits focused on one logical purpose.

## Core architecture

- This is a Yii2 advanced-style multi-application repository.
- Application-specific code lives in `frontend/`, `backend/`, `api/`, and `console/`.
- Shared domain and infrastructure code belongs in `common/`.
- File serving and storage-related runtime code lives in `storage/`.
- Environment configuration comes from `.env` through the existing Yii2 environment helpers. Prefer `env()` over direct `getenv()` calls in application code.
- Respect the existing Yii2 bootstrapping and configuration hierarchy rather than introducing parallel configuration systems.

## Database provisioning and migrations

Database creation and schema migration are intentionally separate responsibilities.

- Create the configured application database explicitly with:

  ```bash
  php console/yii db/create main
  ```

- `db/create main` is responsible only for ensuring that the database named by `DB_DSN` exists.
- Do not move database creation into `app/setup`.
- `app/setup` remains responsible for the existing application setup flow, including writable/executable paths, generated keys, database migrations, and RBAC migrations.
- Existing starter-kit migrations in `common/migrations/db` and `common/migrations/rbac` are historical project infrastructure and should be preserved.
- Do not rewrite old migrations merely to introduce demographic functionality.
- Demographic-specific schema changes must be introduced later as new migrations.
- Use Yii2 migration APIs for table, index, and foreign-key changes instead of maintaining a separate schema implementation.
- Keep migration changes incremental and reversible when practical.
- The test database remains a separate target configured by `TEST_DB_*` values.

## MVC and project conventions

### Structural boundary

- Shared business rules and reusable domain behavior belong under `common/`.
- Keep application-specific presentation and request handling inside the relevant application.
- Avoid duplicating the same canonical domain entity across frontend, backend, and API applications.

### Models — "Fat Models" with limits

"Fat Models" does **not** mean that all application logic must be placed in ActiveRecord classes.

The intent is to keep domain behavior close to the domain model while respecting cohesion and Yii2 MVC boundaries.

Models and ActiveRecord classes should normally own:

- domain state;
- validation rules;
- relations;
- query behavior;
- domain operations that naturally belong to the entity;
- model lifecycle behavior when it is genuinely part of the model.

Do not turn ActiveRecord into a dumping ground for:

- unrelated orchestration;
- multi-system workflows;
- external integrations;
- infrastructure concerns;
- large cross-model operations that have no natural owning entity.

When logic coordinates several domain models, represents an external system, or forms a meaningful reusable operation, a dedicated service or Yii component may be more appropriate.

Canonical cross-application ActiveRecord domain models should live in `common/models`.

Search models, form models, API resources, and presentation helpers may adapt canonical models for their specific application concern but must not duplicate the full domain implementation.

Check existing relations, validators, behaviors, events, and query classes before adding manual duplicate logic.

### Controllers — lean, not artificially empty

Controllers should primarily:

1. receive and validate request-level input;
2. load or construct the appropriate models;
3. invoke model, service, or component behavior;
4. return a View, redirect, or API response.

Keep substantial business rules out of controller actions.

However, do not create a service class merely to move a few obvious orchestration lines out of a controller. The goal is cohesion and readability, not the smallest possible controller by line count.

### Views — passive presentation

Views should remain presentation-focused.

Do not:

- execute application database queries;
- mutate domain state;
- implement business rules;
- perform request orchestration.

Prepare required data in the controller, model, service, or presentation helper before rendering the view.

### Services and components

Create a service or Yii component when the logic:

- coordinates multiple domain models;
- integrates with an external system;
- performs a substantial reusable operation;
- does not naturally belong to one model;
- needs a meaningful testing or substitution boundary.

Do not introduce a generic service layer by default.

## Software design: SOLID guided by DRY, KISS, and YAGNI

This repository follows SOLID principles when they solve real maintainability problems, but SOLID must be guided by **DRY, KISS, and YAGNI** and by Yii2's existing MVC architecture.

Do not apply SOLID mechanically.

Yii2 already provides architectural boundaries through Models, ActiveRecord, Controllers, Views, Components, Behaviors, Events, Modules, configuration, and Dependency Injection. Prefer those framework conventions before introducing additional architectural layers.

Over-applying SOLID can produce unnecessary interfaces, repositories, services, factories, adapters, inheritance hierarchies, and indirection that make a Yii2 application harder to understand without delivering practical value.

### DRY — Don't Repeat Yourself

A piece of business knowledge or logic should have one clear authoritative implementation.

In Yii2:

- do not duplicate business rules between controllers, models, console commands, API resources, or backend modules;
- keep shared domain rules in the appropriate canonical model or shared service;
- reuse ActiveRecord relations, query scopes, validators, behaviors, components, and helpers where appropriate;
- extract duplication when it represents the same responsibility or business knowledge;
- do not create an abstraction merely because two small pieces of code look similar.

DRY applies to knowledge and behavior, not to eliminating every repeated line.

### KISS — Keep It Simple

Prefer the simplest design that clearly solves the current requirement.

In Yii2:

- use framework conventions before custom infrastructure;
- prefer a straightforward Model or ActiveRecord method over a service hierarchy for trivial domain behavior;
- prefer built-in validation, relations, behaviors, events, components, and DI facilities over custom replacements;
- avoid deep inheritance trees and unnecessary base classes;
- prefer explicit, readable PHP over clever indirection.

Do not automatically introduce a chain such as:

```text
Controller
  -> ApplicationService
  -> DomainService
  -> RepositoryInterface
  -> Repository
  -> ActiveRecord
```

unless there is a concrete reason for those layers.

### YAGNI — You Aren't Gonna Need It

Implement extensibility when there is an actual requirement for it, not merely because it may be useful later.

In Yii2:

- do not create interfaces for every class;
- do not introduce repositories around ActiveRecord by default;
- do not add factories where normal construction or Yii DI is sufficient;
- do not add extension points for hypothetical features;
- do not generalize a domain model before multiple real use cases require it;
- do not restructure working Yii2 conventions for speculative future needs.

Build for current requirements while keeping the code understandable enough to refactor when real pressure appears.

## Balancing SOLID with Yii2 MVC

SOLID, KISS, and YAGNI can conflict when applied mechanically.

Strict interpretations of the Open-Closed Principle or Dependency Inversion Principle can encourage premature interfaces and layers. In Yii2 this is especially risky because the framework already supplies many abstractions.

Use this order of preference:

1. Respect existing Yii2 conventions and MVC boundaries.
2. Prefer KISS.
3. Apply YAGNI.
4. Keep business knowledge DRY.
5. Introduce additional SOLID abstractions when actual complexity, reuse, substitution, or change pressure justifies them.

Refactor toward stronger SOLID boundaries when there is evidence such as:

- the same business rule is duplicated across applications;
- a class has several unrelated reasons to change;
- testing requires replacing an external dependency;
- multiple implementations of the same capability genuinely exist;
- conditional logic repeatedly grows when new implementations are added;
- infrastructure details are leaking into domain behavior.

Do not introduce an abstraction only because a SOLID principle could theoretically justify it.

## SOLID principles in Yii2

### Single Responsibility Principle — SRP

A class should have one coherent primary responsibility.

Interpret SRP together with Yii2 MVC:

- Models own domain state and behavior that naturally belongs to the model.
- Controllers orchestrate requests and responses.
- Views present prepared data.
- Search models own filtering and listing concerns.
- Form models own input scenarios that do not naturally belong to a persisted entity.
- Services/components own substantial reusable operations or integrations.
- Behaviors encapsulate reusable Yii component behavior.
- Console controllers orchestrate command-line workflows.

SRP does not mean every method needs its own class.

### Open-Closed Principle — OCP

Software should be reasonably extensible without repeatedly modifying stable code.

Apply OCP when variations are real and recurring.

Prefer Yii2's existing extension mechanisms:

- behaviors;
- events;
- modules;
- configurable components;
- dependency injection;
- focused interfaces when interchangeable implementations genuinely exist.

Do not create plugin architectures or interfaces for hypothetical future variants.

### Liskov Substitution Principle — LSP

Subclasses must preserve the behavioral contract expected from their parent type.

This is especially important when extending Yii2 classes such as:

- `yii\db\ActiveRecord`;
- `yii\base\Model`;
- `yii\web\Controller`;
- `yii\console\Controller`;
- `yii\base\Component`.

Do not override framework lifecycle methods in ways that violate their documented expectations.

If a subclass requires fundamentally different semantics, prefer composition or a separate class instead of forcing incompatible inheritance.

### Interface Segregation Principle — ISP

Consumers should depend only on behavior they actually need.

Keep interfaces focused when interfaces are justified, but do not create many tiny interfaces merely to satisfy ISP.

A concrete class is often the simpler choice when there is only one implementation and no genuine substitution boundary.

### Dependency Inversion Principle — DIP

High-level business logic should not be tightly coupled to volatile infrastructure details when a meaningful abstraction boundary exists.

Use Yii2 application components and the DI container where practical.

Introduce interfaces when there is a concrete reason, for example:

- multiple implementations exist;
- tests need a substitute;
- external infrastructure varies independently from business logic;
- the dependency forms a stable domain boundary.

A repository interface is not automatically required for ordinary ActiveRecord usage. Yii2 ActiveRecord remains the project's persistence abstraction unless a concrete requirement justifies another layer.

## Practical design decision order

When adding logic, ask in this order:

1. Can an existing Yii2 feature solve the problem cleanly?
2. Does the behavior naturally belong to an existing Model or ActiveRecord?
3. Is it request orchestration that belongs in a Controller?
4. Is it presentation-only behavior?
5. Is it a reusable cross-model or infrastructure operation that justifies a Service or Component?
6. Is there real duplication that should be extracted?
7. Is there real variation that justifies an interface or abstraction?
8. Is the proposed abstraction required by today's requirements?

If the final questions are answered with "no", prefer the simpler implementation.

## Testing and verification

- Start with the smallest relevant test or command.
- Verify existing behavior remains intact.
- Do not remove or weaken tests merely to make a change pass.
- Use the existing Codeception suites and Yii console commands.
- For database-related work, verify command bootstrap first with commands such as:

  ```bash
  php console/yii help
  php console/yii help db
  ```

- Run broader project checks when the change warrants them.
- If a verification step cannot be run, document that limitation clearly.

## Documentation

- Keep `README.md` focused on project usage and developer onboarding.
- Keep this `AGENTS.md` focused on instructions for how coding agents should work.
- Update documentation when behavior, configuration, commands, or architecture changes.
- Do not document planned or hypothetical functionality as if it already exists.

## Core rule

**Use SOLID to improve real design problems, not to manufacture architecture.**

For this Yii2 repository:

> Prefer Yii2 conventions, MVC boundaries, KISS, and YAGNI first. Keep business knowledge DRY. Introduce additional SOLID abstractions only when actual complexity, reuse, substitution, or change pressure justifies them.

The goal is not the maximum number of abstractions. The goal is code that is simple, cohesive, testable, maintainable, and consistent with Yii2.
