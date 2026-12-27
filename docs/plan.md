# Projectile plan

Dec 26, 2026 · @James

## Purpose

Projectile replaces Linear in James’s AI-driven development workflow. Planning happens in Claude chat, Claude Code builds from issues, and Projectile holds everything that passes between them.

It is built on six principles:

- **Only what the workflow uses.** It does what Linear does for this workflow today, and nothing James doesn’t use.
- **A new project takes a name and a prefix.** Nothing else is required to start.
- **Settings belong to the account.** Statuses, labels and defaults apply to every project. A project overrides only what differs.
- **Built for AI from the start.** Every feature works both on a page and through a tool. It can be used without AI, but James will use it with AI.
- **Projectile enforces the rules.** Rules that live in skills and CLAUDE.md files today move into the app, so they are not set up again for each project.
- **A new Laravel app.** It starts from scratch, with accounts and users from the Auth package so it can grow later. It is hosted on Laravel Cloud, where Claude chat can reach it. It uses the same stack as CodeBearing (Livewire, Blade, Pest, Pint and PHPStan), and its connector is built the way TurtleDo’s is.

## Terms

Each thing has one name, used everywhere in the app and its tools.

| Term | What it is | What Linear calls it |
| --- | --- | --- |
| Project | An app or product with its own issue prefix, such as CodeBearing (CB) | Team |
| Epic | A multi-issue effort with an outcome and a run order | Project |
| Issue | One unit of work | Issue |
| Run order | The ordered list of an epic’s issues, with what each needs | A Markdown table in the project’s description |
| Run | One session of AI work on an issue or an epic, with its report | A project update, plus a comment on each issue |
| Follow-up | Something a run or planning leaves for James to decide or do | A line in the Follow-ups document |
| Pick up here | The steps James should take next on a project | Nothing |
| Integration | A named AI connection to the account | The Linear connector |
| Domain | An optional area of a project, used to label its issues | A label group on a team |
| Document | A Markdown page | Document |

## What Projectile holds

A project holds epics, issues, documents, runs and follow-ups. An issue may sit in one epic or in none.

### Projects

- A project needs a name and a prefix. A description is optional.
- Its domains are an optional list that starts empty. A simple project never uses them.
- It can feature documents, which appear on its home page.

### Epics and the run order

- An epic has an outcome, what “done” means, what is not part of it, and what comes after the run. These are written in Markdown.
- Its run settings are fields: repository, branch, commit message form and time cap.
- Its run order is a real list. Each row has a position, the issue, one line on what it delivers and the issues it needs.
- Issues that are in the epic but left out of the run are listed separately, each with a reason.
- The order and the “needs” cannot disagree: an issue cannot be placed ahead of one it needs.

### Issues

- An issue has a number with the project’s prefix, a title, a Markdown description, a status, labels and an optional domain.
- The description includes an “Agent notes” part that tools can add a line to without resending the rest.
- An issue is marked ready for Claude Code only by James or the planner.

### Statuses and labels

- Statuses are the same for every project: Backlog, Todo, In Progress, In Review, Done and Canceled.
- Labels are the same for every project: Found, Manual, and the type labels Bug, Feature, Improvement and Idea.

### Documents

- A document is a Markdown page that belongs to a project or to the whole account.
- The decisions log is a document. The Issue and Epic templates are not, because Projectile builds them in.

### Runs

- A run is one session of AI work, on a single issue or on an epic. It is its own record, not a comment.
- It records the integration, the model and effort, the start and end times, the starting commit and the result.
- It has one entry per issue worked: the outcome (Closed, Needs review, Set aside or Stopped), the commit, whether the checks passed, and the question if there is one.
- The written parts sit under fixed headings: deviations, noticed, deploy notes and draft copy.
- A run is saved as it goes, so one that dies part-way still leaves a record.

### Follow-ups

- A follow-up is an item with its text, where it came from and whether it is open.
- A run or the planner creates it. James closes it by marking it handled or turning it into an issue.

### Pick up here

- Each project has a short ordered list of the steps James should take next, each with the exact command or prompt to copy where there is one.
- A run writes it when it ends. The planner writes it when a next step is agreed in chat. James can edit it and ticks steps off.
- It shows who wrote it and when.

## AI integration

An account can have any number of AI integrations, each named by James, such as “My Claude” and “Their Claude”.

### Integrations

- Each integration has its own credentials and can be switched off without touching the others.
- Each has one role, which limits what it can change.
- Every change records who made it: an integration or James.

### Roles

| Role | Meant for | Can do | Cannot do |
| --- | --- | --- | --- |
| Planner | Claude chat | Everything | Nothing is held back |
| Builder | Claude Code | Update the issues it works, file Found issues, write runs, follow-ups and Pick up here | Change documents, an epic’s description or the run order |
| Reviewer | A second model used for verification | Read everything and add a review | Change anything else |

### Which model said what

- Everything an AI writes carries a byline with the integration and the model, such as “My Claude · Fable 5.2”.
- Projectile cannot detect the model itself. An integration either has a fixed model in its settings, or states its model when it starts a run.

### How the tools behave

- **Built with each feature.** A feature is not finished until it works through a tool as well as on a page.
- **Shaped to the workflow.** Besides plain reading and writing, there are tools such as “the next issue in this epic’s run order”, “add a line to this issue’s Agent notes” and “end this issue as Needs review with this question”.
- **Small replies.** A change is confirmed in one line unless more is asked for, which keeps the cost of a run down.
- **Partial edits.** One part of a long description can be changed without resending all of it.

## Rules Projectile enforces

These rules live in skills, templates and CLAUDE.md files today. Projectile holds them once for the account.

- **Who may change what.** An integration’s role decides it. Claude Code cannot edit a planning document however a prompt is worded.
- **The templates are built in.** An epic’s parts and run settings are fields. An issue cannot be marked ready for Claude Code until it has the required sections.
- **Outcomes set statuses.** When a run records an issue as Closed, Needs review, Set aside or Stopped, Projectile sets the issue’s status and the epic’s health.
- **Found issues label themselves.** An issue filed by a Builder gets the Found label and lands in the project’s backlog.
- **The run order polices itself.** A run is only handed an issue that is ready and whose needs are finished.
- **A run ends with a next step.** A run cannot be finished until it has written Pick up here.
- **Repo facts have account defaults.** The check commands, the migrate command and the skills to use are set once for the account. A project overrides only what differs, and a skill reads them from Projectile when it starts.

## Pages

The pages are mostly for reading, with simple editing. Everything on them is also reachable through a tool.

| Page | What it shows |
| --- | --- |
| All projects | Each project with its first Pick up here step and how much is waiting on James |
| Project home | Pick up here, featured documents, Next up, Waiting on you, the project’s epics with their progress, and the latest run |
| Epic | The outcome and other written parts, the run settings, the run order as a list with the next issue marked, and the epic’s runs |
| Issue | The description, status, labels and domain, where it sits in its epic’s run order, and its runs |
| Run | The facts about the run, the outcome for each issue, and the written parts |
| Document | The page, with a switch to feature it on the project home |
| Settings | Statuses, labels, account defaults and integrations |

Two lists on the project home are worked out, not kept by hand:

- **Next up** is the next few issues from the run order of the epics in progress.
- **Waiting on you** is every issue that ended as Needs review with its question, every open follow-up, and the Manual and Found issues not yet dealt with.

## Phases

Projectile is built in four phases. James keeps working in Linear until the end of phase 3, when Projectile takes over.

One rule decides what goes in phase 1: nothing is built the way Linear does it if it would be replaced or changed before it gets any real use. Those parts are built once, in their final form.

Phases 1 and 2 are built directly, without the issue and epic workflow. There is no epic in Linear for Projectile and no run reports. This plan is the only planning record until phase 3, when Projectile starts tracking its own work.

| Phase | Goal | Done when |
| --- | --- | --- |
| 1 | Projectile does what Linear does for the workflow today | Every part of the workflow has a place in Projectile and a tool to reach it |
| 2 | The new features already agreed | Each one works on a page and through a tool |
| 3 | Linear’s data is copied over and the workflow switches | A real issue has been run from Projectile, and Linear can be closed |
| 4 and beyond | New features | Decided when it comes |

### Phase 1: what Linear does today

| Part | What is in it |
| --- | --- |
| Projects | Name, prefix, description and optional domains. A project replaces a Linear team. |
| Statuses and labels | The six statuses and the labels, set once for the account |
| Issues | Number, title, Markdown description with Agent notes, status, labels, domain, the issues it needs, and comments |
| Epics | The written parts, the run settings as fields, a status, milestones and the epic’s issues |
| Run order | A real list from the start: position, what each issue delivers and what it needs, with the next issue marked |
| Runs | Records from the start: the facts about the run, and an outcome per issue that sets the issue’s status and the epic’s health |
| Documents | Markdown pages for a project or for the whole account |
| Integrations | Integrations that are named and record who made each change. One is enough to begin with. |
| Tools | A tool for everything above, including the next issue in a run order and ending an issue with an outcome. Replies are small, and part of a long description can be changed on its own. |
| Pages | Project, epic, issue, run, document and settings |

### Phase 2: the new features already agreed

Each of these adds to phase 1 without replacing any of it.

| Feature | What it adds |
| --- | --- |
| Follow-ups as items | Open or handled, in place of a document |
| Project home | Featured documents, Next up and Waiting on you |
| Pick up here | The next steps per project, and the All projects page that shows each project’s first step |
| Roles and bylines | The Planner and Builder roles, and the byline with the model on everything an AI writes |
| Rules | The check that a ready issue has its sections, Found issues labeling themselves, and a run ending with a next step |
| Account defaults | The repo facts set once, with a project overriding what differs |

### Phase 3: move over

1. Copy what is in Linear into Projectile: the projects, epics, issues, documents and run reports.
2. Change the five global skills, and each repo’s workflow facts, to use Projectile in place of Linear.
3. Run one real issue from Projectile from start to finish.
4. Stop using Linear.

The skills change once, here, after phase 2 has settled the shape of the tools.

### Phase 4 and beyond

Nothing is committed. Two ideas are already on the list:

- The Reviewer role, with verdicts from several models shown side by side.
- Statuses and labels of a project’s own, if a project ever needs them.

## Left out, and settled questions

### Left out

Projectile has none of these: cycles, triage, initiatives, roadmaps, customers, releases, saved views, estimates, priorities, assignees, due dates, notifications, links to outside services, or anything for several people working together beyond what the Auth package provides.

### Settled questions

- Pick up here is built in phase 2, under that name.
- An integration can have a fixed model. If it has none, it states its model when it starts a run.
- Next up comes only from the run orders of epics in progress. Issues that sit in no epic are not in it.
- The Reviewer role waits for phase 4. Phase 2 has the Planner and Builder roles only.
