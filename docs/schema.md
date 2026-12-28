# Database schema

Every table, from the live local database (MySQL 8.4) after the migration
`2026_12_31_100000`. A fresh database built from the migrations is identical.

- Every `id` is an internal key and is never shown. A `public_id` is a prefix,
  an underscore, 18 random characters and 2 check characters.
- “Refers to” names the foreign key and what happens to this row when the row it
  points to is deleted.
- `author_type` and `author_id` together name a `user` or an `integration`.
  `subject_type` and `subject_id` name the record a change is about. The database
  cannot put a foreign key on either pair.
- “In the same account” means the foreign key also matches `account_id`, so the
  database refuses a row that names a record of another account. That is what the
  unique (`id`, `account_id`) of a parent is for. A link that is emptied has two
  keys: one that empties it, and one that matches the account. The database does
  not check that an issue’s domain or milestone is of its own project or epic.
- Kinds, roles, results and statuses are text, and “Checks” lists the values the
  database takes, compared exactly. A new value needs a migration that changes
  the check. On SQLite the checks are triggers, which are lost when Laravel
  rebuilds the table to change it: a migration that does so must add them again.
- `imported_from` names what `linear:import` made a row from. One account has only
  one copy of each thing. A row made in the app has none.
- The connection’s time zone is UTC, so a `timestamp` holds the time the app wrote.

## How the tables relate

Laravel’s own tables are left out, and so are links from an author or a
subject. Every table of Projectile’s own also has an `account_id`. The diagram
draws it only where the table hangs directly from the account.

```mermaid
erDiagram
    users ||--o{ accounts : "owns"
    users }o--o| accounts : "is working in"
    users ||--o{ account_user : ""
    accounts ||--o{ account_user : ""
    account_roles ||--o{ account_user : ""

    accounts ||--o{ projects : ""
    accounts ||--o{ statuses : ""
    accounts ||--o{ labels : ""
    accounts ||--o{ integrations : ""
    accounts ||--o{ documents : ""
    accounts ||--o{ changes : ""

    projects ||--o{ domains : ""
    projects ||--o{ issues : ""
    projects ||--o{ epics : ""
    projects ||--o{ runs : ""
    projects |o--o{ documents : ""
    projects ||--o{ follow_ups : ""
    projects ||--o| pick_up_lists : ""
    projects ||--o{ pick_up_steps : ""

    statuses ||--o{ issues : ""
    domains |o--o{ issues : ""
    issues ||--o{ comments : ""
    issues ||--o{ issue_label : ""
    labels ||--o{ issue_label : ""
    issues ||--o{ issue_need : "needs"
    issues ||--o{ issue_need : "is needed by"

    epics ||--o{ milestones : ""
    epics ||--o{ epic_issues : ""
    issues ||--o| epic_issues : ""
    milestones |o--o{ epic_issues : ""

    epics |o--o{ runs : "run on"
    issues |o--o{ runs : "run on"
    runs ||--o{ run_entries : ""
    issues ||--o{ run_entries : ""
    runs |o--o{ follow_ups : "noted in"
    issues |o--o{ follow_ups : "noted on"
    issues |o--o{ follow_ups : "made from"

    integrations |o--o{ oauth_auth_codes : ""
    integrations |o--o{ oauth_access_tokens : ""
    oauth_clients ||--o{ oauth_auth_codes : ""
    oauth_clients ||--o{ oauth_access_tokens : ""
    oauth_access_tokens ||--o{ oauth_refresh_tokens : ""
```

## Projectile’s own

### projects

An app or product. Known by its prefix, or by its public ID.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `name` | varchar(255) | no |  |
| `prefix` | varchar(5) | no |  |
| `description` | longtext | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `workflow_facts` | json | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |

- Primary key: `id`
- Unique: (`account_id`, `prefix`); (`id`, `account_id`); (`imported_from`, `account_id`); `public_id`

### domains

A part of a project that an issue can belong to.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | no | `projects.id` in the same account, deleted with it |
| `name` | varchar(50) | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |

- Primary key: `id`
- Unique: (`id`, `account_id`); (`imported_from`, `account_id`); (`project_id`, `name`); `public_id`
- Indexes: `account_id`; (`project_id`, `account_id`)

### statuses

An account’s six issue statuses. The kind is fixed and the name can change.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `kind` | varchar(20) | no |  |
| `name` | varchar(50) | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: (`account_id`, `kind`); (`id`, `account_id`)
- Checks: `kind` is `backlog`, `todo`, `in_progress`, `in_review`, `done` or `canceled`

### labels

An account’s issue labels, some of them in a group that allows one per issue.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `name` | varchar(50) | no |  |
| `group` | varchar(50) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |

- Primary key: `id`
- Unique: (`account_id`, `name`); (`id`, `account_id`); (`imported_from`, `account_id`); `public_id`

### issues

One unit of work. Known by its project’s prefix and its number, such as CB-24,
or by its public ID.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | no | `projects.id` in the same account, deleted with it |
| `number` | int unsigned | no |  |
| `title` | varchar(255) | no |  |
| `description` | longtext | yes |  |
| `agent_notes` | longtext | yes |  |
| `status_id` | bigint unsigned | no | `statuses.id` in the same account, blocks its deletion |
| `domain_id` | bigint unsigned | yes | `domains.id` in the same account, emptied when it is deleted |
| `is_ready` | boolean, default false | no |  |
| `author_type` | varchar(255) | no |  |
| `author_id` | bigint unsigned | no | the author, by `author_type`, no foreign key |
| `author_model` | varchar(100) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |

- Primary key: `id`
- Unique: (`id`, `account_id`); (`imported_from`, `account_id`); (`project_id`, `number`); `public_id`
- Indexes: `account_id`; (`author_type`, `author_id`); (`domain_id`, `account_id`); (`project_id`, `account_id`); (`status_id`, `account_id`)

### issue_label

Which labels an issue has.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `account_id` | bigint unsigned | no | the account of both, by the keys below |
| `issue_id` | bigint unsigned | no | `issues.id` in the same account, deleted with it |
| `label_id` | bigint unsigned | no | `labels.id` in the same account, deleted with it |

- Primary key: (`issue_id`, `label_id`)
- Indexes: (`issue_id`, `account_id`); (`label_id`, `account_id`)

### issue_need

Which issues an issue needs finished first.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `account_id` | bigint unsigned | no | the account of both, by the keys below |
| `issue_id` | bigint unsigned | no | `issues.id` in the same account, deleted with it |
| `needed_issue_id` | bigint unsigned | no | `issues.id` in the same account, deleted with it |

- Primary key: (`issue_id`, `needed_issue_id`)
- Indexes: (`issue_id`, `account_id`); (`needed_issue_id`, `account_id`)
- Checks: `issue_id` is not `needed_issue_id`

### comments

A comment on an issue.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `issue_id` | bigint unsigned | no | `issues.id` in the same account, deleted with it |
| `author_type` | varchar(255) | no |  |
| `author_id` | bigint unsigned | no | the author, by `author_type`, no foreign key |
| `author_model` | varchar(100) | yes |  |
| `body` | longtext | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |

- Primary key: `id`
- Unique: (`imported_from`, `account_id`)
- Indexes: `account_id`; (`author_type`, `author_id`); (`issue_id`, `account_id`)

### documents

A Markdown page of a project, or of the whole account when it has no project.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | yes | `projects.id` in the same account, deleted with it |
| `author_type` | varchar(255) | no |  |
| `author_id` | bigint unsigned | no | the author, by `author_type`, no foreign key |
| `author_model` | varchar(100) | yes |  |
| `title` | varchar(255) | no |  |
| `body` | longtext | yes |  |
| `is_featured` | boolean, default false | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |

- Primary key: `id`
- Unique: (`imported_from`, `account_id`); `public_id`
- Indexes: `account_id`; (`author_type`, `author_id`); (`project_id`, `account_id`)

### epics

Several issues with one outcome, and the settings for running them.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | no | `projects.id` in the same account, deleted with it |
| `author_type` | varchar(255) | no |  |
| `author_id` | bigint unsigned | no | the author, by `author_type`, no foreign key |
| `author_model` | varchar(100) | yes |  |
| `name` | varchar(100) | no |  |
| `slug` | varchar(255) | no |  |
| `summary` | varchar(255) | no |  |
| `status` | varchar(20) | no |  |
| `outcome` | longtext | yes |  |
| `done_means` | longtext | yes |  |
| `not_included` | longtext | yes |  |
| `after_run` | longtext | yes |  |
| `repository` | varchar(255) | yes |  |
| `branch` | varchar(255) | yes |  |
| `commit_message_form` | varchar(255) | yes |  |
| `time_cap_hours` | smallint unsigned | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |

- Primary key: `id`
- Unique: (`id`, `account_id`); (`imported_from`, `account_id`); (`project_id`, `slug`); `public_id`
- Indexes: `account_id`; (`author_type`, `author_id`); (`project_id`, `account_id`)
- Checks: `status` is `planned`, `in_progress`, `completed` or `canceled`

### milestones

A named part of an epic.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `epic_id` | bigint unsigned | no | `epics.id` in the same account, deleted with it |
| `name` | varchar(100) | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `imported_from` | varchar(100) | yes | what it is a copy of, such as `linear:issue:…` |
| `description` | longtext | yes | Markdown |

- Primary key: `id`
- Unique: (`epic_id`, `name`); (`id`, `account_id`); (`imported_from`, `account_id`); `public_id`
- Indexes: `account_id`; (`epic_id`, `account_id`)

### epic_issues

An issue’s place in its epic: a row in the run order when it has a position, or left out of the run with a reason.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `epic_id` | bigint unsigned | no | `epics.id` in the same account, deleted with it |
| `issue_id` | bigint unsigned | no | `issues.id` in the same account, deleted with it |
| `milestone_id` | bigint unsigned | yes | `milestones.id` in the same account, emptied when it is deleted |
| `position` | int unsigned | yes |  |
| `delivers` | varchar(255) | yes |  |
| `left_out_reason` | varchar(255) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: (`epic_id`, `position`); `issue_id`
- Indexes: `account_id`; (`epic_id`, `account_id`); (`issue_id`, `account_id`); (`milestone_id`, `account_id`)

### runs

One session of work on an epic or on a single issue.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | no | `projects.id` in the same account, deleted with it |
| `epic_id` | bigint unsigned | yes | `epics.id` in the same account, deleted with it |
| `issue_id` | bigint unsigned | yes | `issues.id` in the same account, deleted with it |
| `author_type` | varchar(255) | no |  |
| `author_id` | bigint unsigned | no | the author, by `author_type`, no foreign key |
| `model` | varchar(100) | no |  |
| `effort` | varchar(50) | yes |  |
| `starting_commit` | varchar(64) | yes |  |
| `time_cap_hours` | smallint unsigned | yes |  |
| `result` | varchar(20) | no |  |
| `left_rows_waiting` | boolean, default false | no |  |
| `summary` | longtext | yes |  |
| `started_at` | datetime | no |  |
| `ended_at` | datetime | yes |  |
| `pick_up_written_at` | datetime | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: (`id`, `account_id`); `public_id`
- Indexes: `account_id`; (`author_type`, `author_id`); (`epic_id`, `account_id`); (`issue_id`, `account_id`); (`project_id`, `account_id`)
- Checks: exactly one of `epic_id` and `issue_id` is set; `result` is `running`, `finished`, `reached_time_cap` or `stopped`

### run_entries

What a run did on one issue.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `run_id` | bigint unsigned | no | `runs.id` in the same account, deleted with it |
| `issue_id` | bigint unsigned | no | `issues.id` in the same account, deleted with it |
| `outcome` | varchar(20) | yes |  |
| `commit` | varchar(64) | yes |  |
| `checks_passed` | boolean | yes |  |
| `question` | text | yes |  |
| `note` | text | yes |  |
| `deviations` | longtext | yes |  |
| `noticed` | longtext | yes |  |
| `deploy_notes` | longtext | yes |  |
| `draft_copy` | longtext | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: (`run_id`, `issue_id`)
- Indexes: `account_id`; (`issue_id`, `account_id`); (`run_id`, `account_id`)
- Checks: `outcome` is empty, or `closed`, `needs_review`, `set_aside` or `stopped`

### follow_ups

Something to do later, noted in a project. Open until closed_at is set.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | no | `projects.id` in the same account, deleted with it |
| `run_id` | bigint unsigned | yes | `runs.id` in the same account, emptied when it is deleted |
| `issue_id` | bigint unsigned | yes | `issues.id` in the same account, emptied when it is deleted |
| `became_issue_id` | bigint unsigned | yes | `issues.id` in the same account, emptied when it is deleted |
| `author_type` | varchar(255) | no |  |
| `author_id` | bigint unsigned | no | the author, by `author_type`, no foreign key |
| `author_model` | varchar(100) | yes |  |
| `text` | text | no |  |
| `closed_at` | datetime | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: `became_issue_id`; `public_id`
- Indexes: `account_id`; (`author_type`, `author_id`); (`became_issue_id`, `account_id`); (`issue_id`, `account_id`); (`project_id`, `account_id`); (`project_id`, `closed_at`); (`run_id`, `account_id`)

### pick_up_lists

Who last wrote a project’s Pick up here, and when.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | no | `projects.id` in the same account, deleted with it |
| `author_type` | varchar(255) | no |  |
| `author_id` | bigint unsigned | no | the author, by `author_type`, no foreign key |
| `author_model` | varchar(100) | yes |  |
| `written_at` | datetime | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: `project_id`
- Indexes: `account_id`; (`author_type`, `author_id`); (`project_id`, `account_id`)

### pick_up_steps

The steps of a project’s Pick up here.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `project_id` | bigint unsigned | no | `projects.id` in the same account, deleted with it |
| `position` | smallint unsigned | no |  |
| `text` | text | no |  |
| `command` | text | yes |  |
| `is_done` | boolean, default false | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: (`project_id`, `position`); `public_id`
- Indexes: `account_id`; (`project_id`, `account_id`)

### integrations

An AI that connects to an account, with its role and fixed model.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `name` | varchar(50) | no |  |
| `role` | varchar(20), default builder | no |  |
| `model` | varchar(100) | yes |  |
| `is_active` | boolean, default true | no |  |
| `last_used_at` | datetime | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: (`account_id`, `name`); `public_id`
- Checks: `role` is `planner` or `builder`

### changes

The change history: one line for each change.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `author_type` | varchar(255) | yes |  |
| `author_id` | bigint unsigned | yes | the author, by `author_type`, no foreign key |
| `author_model` | varchar(100) | yes |  |
| `subject_type` | varchar(255) | no |  |
| `subject_id` | bigint unsigned | no | what changed, by `subject_type`, no foreign key |
| `what` | text | no |  |
| `created_at` | datetime | no |  |

- Primary key: `id`
- Indexes: `account_id`; (`author_type`, `author_id`); (`subject_type`, `subject_id`)

## The Auth package’s

`users` is Laravel’s table. The package adds `public_id` and `current_account_id` to it. Fortify adds the two-factor columns. Projectile adds the theme columns to it, and the last three columns of `accounts`.

### users

A person who signs in, with the color and mode they have the app in.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `current_account_id` | bigint unsigned | yes | `accounts.id`, emptied when it is deleted |
| `name` | varchar(255) | no |  |
| `email` | varchar(255) | no |  |
| `email_verified_at` | timestamp | yes |  |
| `password` | varchar(255) | no |  |
| `two_factor_secret` | text | yes |  |
| `two_factor_recovery_codes` | text | yes |  |
| `two_factor_confirmed_at` | timestamp | yes |  |
| `remember_token` | varchar(100) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `theme_color` | varchar(20) | no |  |
| `theme_mode` | varchar(20) | no |  |

- Primary key: `id`
- Unique: `email`; `public_id`
- Indexes: `current_account_id`

### accounts

What owns all data. Holds the issue template and the account’s workflow facts.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `name` | varchar(255) | no |  |
| `owner_id` | bigint unsigned | no | `users.id`, blocks its deletion |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `deleted_at` | timestamp | yes |  |
| `issue_template` | longtext | yes |  |
| `issue_headings` | json | yes |  |
| `workflow_facts` | json | yes |  |

- Primary key: `id`
- Unique: `public_id`
- Indexes: `owner_id`

### account_user

Who belongs to an account, and in which role.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `account_id` | bigint unsigned | no | `accounts.id`, deleted with it |
| `user_id` | bigint unsigned | no | `users.id`, deleted with it |
| `account_role_id` | bigint unsigned | no | `account_roles.id`, blocks its deletion |
| `joined_at` | timestamp | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: (`account_id`, `user_id`)
- Indexes: `account_role_id`; `user_id`

### account_roles

The roles a member can have, the same for every account.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `key` | varchar(255) | no |  |
| `name` | varchar(255) | no |  |
| `description` | text | yes |  |
| `system` | boolean, default false | no |  |
| `sort_order` | int unsigned, default 0 | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: `key`
- Indexes: `sort_order`

## Connection sign-in

Laravel Passport’s tables, through which an integration connects. Projectile adds `integration_id` to two of them.

### oauth_clients

An app that has registered to connect, such as Claude.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | char(36) | no |  |
| `owner_type` | varchar(255) | yes |  |
| `owner_id` | bigint unsigned | yes | the owner, no foreign key |
| `name` | varchar(255) | no |  |
| `secret` | varchar(255) | yes |  |
| `provider` | varchar(255) | yes |  |
| `redirect_uris` | text | no |  |
| `grant_types` | text | no |  |
| `revoked` | boolean | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Indexes: (`owner_type`, `owner_id`)

### oauth_auth_codes

A code given at consent, exchanged once for tokens.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | char(80) | no |  |
| `user_id` | bigint unsigned | no | `users.id`, no foreign key |
| `client_id` | char(36) | no | `oauth_clients.id`, no foreign key |
| `integration_id` | bigint unsigned | yes | `integrations.id`, deleted with it |
| `scopes` | text | yes |  |
| `revoked` | boolean | no |  |
| `expires_at` | datetime | yes |  |

- Primary key: `id`
- Indexes: `integration_id`; `user_id`

### oauth_access_tokens

A token a connection calls the tools with.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | char(80) | no |  |
| `user_id` | bigint unsigned | yes | `users.id`, no foreign key |
| `client_id` | char(36) | no | `oauth_clients.id`, no foreign key |
| `integration_id` | bigint unsigned | yes | `integrations.id`, deleted with it |
| `name` | varchar(255) | yes |  |
| `scopes` | text | yes |  |
| `revoked` | boolean | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |
| `expires_at` | datetime | yes |  |

- Primary key: `id`
- Indexes: `integration_id`; `user_id`

### oauth_refresh_tokens

A token that renews an access token.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | char(80) | no |  |
| `access_token_id` | char(80) | no | `oauth_access_tokens.id`, no foreign key |
| `revoked` | boolean | no |  |
| `expires_at` | datetime | yes |  |

- Primary key: `id`
- Indexes: `access_token_id`

## Framework

Laravel’s tables, and those of two packages: `passkeys` (Laravel Passkeys) and `hold_signups` (the Hold package).

### passkeys

A passkey a user signs in with.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `public_id` | varchar(28) | no |  |
| `user_id` | bigint unsigned | no | `users.id`, deleted with it |
| `name` | varchar(255) | no |  |
| `credential_id` | varchar(255) | no |  |
| `credential` | json | no |  |
| `last_used_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: `credential_id`; `public_id`
- Indexes: `user_id`

### hold_signups

An email address left on the Hold page.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `email` | varchar(255) | no |  |
| `context` | varchar(255) | no |  |
| `ip_address` | varchar(45) | yes |  |
| `user_agent` | text | yes |  |
| `requested_at` | datetime | no |  |
| `notified_at` | timestamp | yes |  |
| `unsubscribed_at` | timestamp | yes |  |
| `verified_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

- Primary key: `id`
- Unique: `email`
- Indexes: `context`; `notified_at`; `verified_at`

### password_reset_tokens

A password reset that was asked for.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `email` | varchar(255) | no |  |
| `token` | varchar(255) | no |  |
| `created_at` | timestamp | yes |  |

- Primary key: `email`

### sessions

A browser session.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | varchar(255) | no |  |
| `user_id` | bigint unsigned | yes | `users.id`, no foreign key |
| `ip_address` | varchar(45) | yes |  |
| `user_agent` | text | yes |  |
| `payload` | longtext | no |  |
| `last_activity` | int | no |  |

- Primary key: `id`
- Indexes: `last_activity`; `user_id`

### cache

Cached values.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `key` | varchar(255) | no |  |
| `value` | mediumtext | no |  |
| `expiration` | bigint | no |  |

- Primary key: `key`
- Indexes: `expiration`

### cache_locks

Locks held through the cache.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `key` | varchar(255) | no |  |
| `owner` | varchar(255) | no |  |
| `expiration` | bigint | no |  |

- Primary key: `key`
- Indexes: `expiration`

### jobs

Jobs waiting in the queue.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `queue` | varchar(255) | no |  |
| `payload` | longtext | no |  |
| `attempts` | smallint unsigned | no |  |
| `reserved_at` | int unsigned | yes |  |
| `available_at` | int unsigned | no |  |
| `created_at` | int unsigned | no |  |

- Primary key: `id`
- Indexes: `queue`

### job_batches

Batches of jobs.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | varchar(255) | no |  |
| `name` | varchar(255) | no |  |
| `total_jobs` | int | no |  |
| `pending_jobs` | int | no |  |
| `failed_jobs` | int | no |  |
| `failed_job_ids` | longtext | no |  |
| `options` | mediumtext | yes |  |
| `cancelled_at` | int | yes |  |
| `created_at` | int | no |  |
| `finished_at` | int | yes |  |

- Primary key: `id`

### failed_jobs

Jobs that failed.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | bigint unsigned | no |  |
| `uuid` | varchar(255) | no |  |
| `connection` | varchar(255) | no |  |
| `queue` | varchar(255) | no |  |
| `payload` | longtext | no |  |
| `exception` | longtext | no |  |
| `failed_at` | timestamp, default CURRENT_TIMESTAMP | no |  |

- Primary key: `id`
- Unique: `uuid`
- Indexes: (`connection`, `queue`, `failed_at`)

### migrations

Which migrations have run.

| Column | Type | Null | Refers to |
| --- | --- | --- | --- |
| `id` | int unsigned | no |  |
| `migration` | varchar(255) | no |  |
| `batch` | int | no |  |

- Primary key: `id`
