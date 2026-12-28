# Projectile design

How every page of Projectile looks and behaves. The HTML files beside this one are mockups to compare against. They are references for look and layout only: do not copy their markup, inline styles or sample content into the app.

| Mockup | Shows |
| --- | --- |
| `project-home.html` | The project home, both sidebars open, Copper light |
| `project-home-dark.html` | The same page, Copper dark |
| `sidebars-minimized.html` | Both sidebars minimized, with the project list open |
| `appearance-menu.html` | The Appearance menu open |
| `epic-run-order.html` | The epic page, with needs shown and one finished group open |
| `epic-plan.html` | The epic page's Plan tab |

Where a mockup and this file disagree, this file is right. Where the app has something neither one shows, keep it working and style it to match.

## Principles

1. **One big card.** The main content sits on a single large rounded card. Both sidebars sit directly on the page background, with no panel of their own.
2. **One reading column.** Content reads straight down. Do not put sections side by side inside the card.
3. **One large thing per page.** Only the current step, or the next issue, is large. Everything else is one size.
4. **Color means something.** The accent marks links, the main button and the current step. The warning color marks what is at risk or waiting on the user. Nothing else is colored.
5. **Show a status only when it changes what the user does.** An issue that is ready needs no label. One that is blocked says what it waits on.
6. **Lines and space, not boxes.** Separate rows with thin lines and sections with space. Do not nest cards.

## Color

Four themes, each with light and dark. Every value is a token, and no page uses a raw color.

| Token | Used for |
| --- | --- |
| `ground` | Page background, both sidebars |
| `card` | The main card, menus, the selected sidebar row |
| `ink` | Main text |
| `ink2` | Sidebar text, secondary paragraphs |
| `muted` | Bylines, group labels, supporting lines, placeholders |
| `accent` | Links, main button, current step, progress |
| `line` | Thin lines between rows |
| `field` | Borders of inputs and menus, outlines of upcoming steps, the path line |
| `code` | Background of command boxes and callouts |
| `track` | Empty part of a progress bar, hover background, finished step circle |
| `btnfg` | Text on `accent` |
| `warn` | At risk, waiting on the user |

All text has a contrast of at least 7:1 against its background. Keep that for any new pairing.

### Copper (default)

| Token | Light | Dark |
| --- | --- | --- |
| `ground` | `#e6e8ea` | `#151618` |
| `card` | `#ffffff` | `#242628` |
| `ink` | `#191a1b` | `#eeeeec` |
| `ink2` | `#36383a` | `#d5d6d5` |
| `muted` | `#484b4e` | `#babcbd` |
| `accent` | `#7c350a` | `#f2b48a` |
| `line` | `#d1d4d6` | `#414447` |
| `field` | `#7c8084` | `#8c9094` |
| `code` | `#f3f4f5` | `#1a1b1d` |
| `track` | `#d8dadc` | `#45494c` |
| `btnfg` | `#ffffff` | `#2a1405` |
| `warn` | `#861b29` | `#f5b0b4` |

### Blue

| Token | Light | Dark |
| --- | --- | --- |
| `ground` | `#e2e8f0` | `#12161c` |
| `card` | `#ffffff` | `#1f262f` |
| `ink` | `#151a22` | `#ebeef2` |
| `ink2` | `#2e3744` | `#d0d6de` |
| `muted` | `#3f4a5a` | `#b3bcc8` |
| `accent` | `#1f487f` | `#a8c6f2` |
| `line` | `#cbd4df` | `#3a4451` |
| `field` | `#748092` | `#8390a0` |
| `code` | `#f0f3f8` | `#161b22` |
| `track` | `#d3dbe6` | `#3e4957` |
| `btnfg` | `#ffffff` | `#101a28` |
| `warn` | `#7a3109` | `#f0b98e` |

### Plum

| Token | Light | Dark |
| --- | --- | --- |
| `ground` | `#ebe4ea` | `#181318` |
| `card` | `#ffffff` | `#282128` |
| `ink` | `#1d161c` | `#f1ecf0` |
| `ink2` | `#3c313a` | `#dad1d8` |
| `muted` | `#52454f` | `#c2b5bf` |
| `accent` | `#743063` | `#e6b4d8` |
| `line` | `#d9ced7` | `#483d47` |
| `field` | `#8a7a87` | `#978894` |
| `code` | `#f7f2f6` | `#1c171c` |
| `track` | `#dfd4dc` | `#4d414b` |
| `btnfg` | `#ffffff` | `#2a1024` |
| `warn` | `#733800` | `#f0bf8e` |

### Teal

| Token | Light | Dark |
| --- | --- | --- |
| `ground` | `#dfe9ea` | `#101819` |
| `card` | `#ffffff` | `#1c2728` |
| `ink` | `#141b1c` | `#eaefef` |
| `ink2` | `#2b393b` | `#cfd8d9` |
| `muted` | `#3c4c4e` | `#b2bfc1` |
| `accent` | `#0a4f5a` | `#8ed6e0` |
| `line` | `#c8d6d8` | `#36464a` |
| `field` | `#6f8587` | `#80969a` |
| `code` | `#eff5f5` | `#141d1e` |
| `track` | `#cfdcde` | `#3a4b4e` |
| `btnfg` | `#ffffff` | `#06262b` |
| `warn` | `#7a3109` | `#f0b98e` |

## Type

- Figtree for everything (400, 500, 600, 700). DM Mono for commands only. Issue identifiers are in Figtree with tabular figures.
- No serif fonts, and no small capital-letter labels.

| Use | Size and weight |
| --- | --- |
| Page title | 38px, 700, line height 1.15 |
| Section heading | 24px, 700 |
| Current step | 24px, 700. The next issue on the epic page is 22px, 700 |
| Main text and rows in the card | 18px, 500 for row titles |
| Supporting lines, identifiers, commands | 16px |
| Sidebar rows | 16px, 500 |
| Right sidebar headings | 17px, 700 |
| Smallest text anywhere | 15px |

## Layout

- Left sidebar 280px, or 68px minimized. Right sidebar 292px, or 68px minimized.
- The card fills the space between them, with 12px above and below, an 18px corner radius, and padding of 40px by 52px.
- Content inside the card is at most 800px wide and centered. When the sidebars are minimized the card grows and the text does not.
- Sections are 48 to 52px apart. Controls have a 10px corner radius and are at least 44px tall. Sidebar rows are 40px.
- The page scrolls. Each sidebar stays in view and scrolls on its own when it is taller than the window. Its toggle always stays visible.
- Under 1280px wide, the right sidebar starts minimized. Under 1024px it moves below the main content, inside the page flow. Under 768px the left sidebar becomes a drawer opened from a top bar.

## Left sidebar

Top row: the logo mark and "Projectile" at the left, linking to All projects, and the toggle at the far right beside the card.

Then "Projects" with an add button, and the projects in alphabetical order, each with its prefix at the right. The project being viewed is open and shows a tree:

- Home, Issues, Epics, Runs, Follow-ups, Documents. Follow-ups shows its open count. No other row has a count.
- Under Epics, the epics in progress and then the planned ones, five at most, then "N more" linking to all epics.

The arrow beside the current project minimizes it to its own row, and opens it again. Each project's state is remembered in the browser, like a sidebar's, and applies before the page is painted. While it is minimized, its row has the `card` background. The project's name still links to its home. The arrow has no tooltip, which would cover the name.

Selecting another project goes to its home, which opens it. The row for the current page has the `card` background and heavier text.

At the bottom: Appearance (showing the current color), Integrations, Settings, and a row with the user's name that opens the account menu with profile and sign out.

### Minimized

From the top: the toggle, the project button, a short line, icons for Home, Issues, Epics, Runs, Follow-ups and Documents, and at the bottom Appearance, Integrations, Settings and the account.

- The project button shows the current project's prefix. It opens a list of every project with a search field at the top and New project at the bottom. Projects are never listed as separate icons.
- Follow-ups shows its count as a small badge on the icon.
- Every icon has a tooltip with its name on hover and keyboard focus. A tooltip does not show while its own menu is open.

## Right sidebar

For secondary information about the current page, never for anything the user has to act on. The toggle is at its left, beside the card, followed by the word "Details". A page with no secondary information has no right sidebar.

Minimized, it shows the toggle and one icon per section. Selecting an icon opens the sidebar.

## Toggles

- The icon is a window with a side panel, mirrored for the right sidebar. The panel is filled when the sidebar is open and empty when it is minimized.
- The tooltip and accessible name say what a click does: "Minimize sidebar" or "Open sidebar", "Minimize details" or "Open details". Set `aria-expanded`. Keyboard focus stays on the toggle after it is used.
- Each sidebar's state is remembered in the browser, not on the account, and applies before the page is painted so nothing jumps on load.

## Appearance

The menu has two parts: Mode (Light, Dark, System) and Color (Copper, Blue, Plum, Teal, with Copper marked "Default"). A choice applies at once and the menu stays open.

Color and mode are saved on the user, so they follow the user to every device. A new user has Copper and System. Signed-out pages use Copper and System. The right theme is there on first paint, with no flash of another one.

## Shared pieces

- **Path.** A vertical list of 36px circles joined by a line, solid between finished steps and dashed after. Finished: `track` background with a check. Current: filled with `accent`. Upcoming: outlined with its number. Waiting on the user: outlined in `warn` with its number.
- **Command box.** DM Mono on `code`, with a Copy button that says "Copied" for two seconds. In a row with no room for the box, the Copy button stands alone.
- **Waiting callout.** On `code`, with "Waiting on your answer" in `warn`, the question, and Answer. Without a question it says "Check the work". The epic page and the issue page use the same one.
- **Markdown.** It looks the same wherever it appears: 18px with a line height of 1.65, headings of 22px at most, so they stay below the page's own section headings, and code in DM Mono on `code`. A long line of code and a wide table scroll inside their own box, and never the page.
- **Row.** Title at the left, issue identifier in its own column at the right, a thin line between rows, and an optional supporting line below the title.
- **Progress bar.** `accent` on `track`, always with the numbers in words, such as "2 of 11 finished". With nothing to count, it is one line in `muted`: "No issues yet".
- **What counts as progress.** It is the same on every page and in the tools. Only a Done issue is finished. One In Review is not, even when its checks passed, although an issue that needs it can then go ahead. A canceled issue counts neither as finished nor as left to go, so it is not in the total either.
- **Byline.** "Written by Claude Code (Fable 5.2), 2 hours ago".
- **Empty section.** One plain sentence in `muted`, such as "Nothing is waiting on you."

## Project home

1. **Title** with a New issue button, and one sentence below it. With one epic in progress: "Pre-launch is in progress, with 2 of 11 issues finished." With more: "3 epics are in progress." With none: the project's description, if it has one.
2. **Pick up here.** The byline, then the steps as a path. The first step not yet done is the current one. Selecting a circle ticks or unticks its step. Keep the existing way to edit the steps.
3. **Waiting on you**, with its total. Rows are grouped by what the user has to do, in this order, with the group's name in a 96px column at the left:

   | Group | What is in it |
   | --- | --- |
   | Answer | Issues In Review that have a question, showing the question |
   | Decide | Open follow-ups |
   | Do by hand | Unfinished issues labeled Manual |
   | Review | Issues In Review without a question, with the supporting line "Check the work", then Found issues not yet dealt with |

   A line separates groups, not rows. Leave out empty groups. A group shows five rows, then "Show all 12".
4. **Next up**, linking to the run order. Issues in progress come first, with "Now" in the left column. If the latest run set one aside or stopped on it, its supporting line says so with the run's note, in `warn`: "Stopped: There are no test keys". Then come four issues at most, as Next, 2nd, 3rd, 4th. "Next" is the issue the `get_next_issue` tool gives, and it goes ahead of the others. When nothing can start, there is no "Next" and the first is 1st. One of these has a supporting line only when something blocks it: "Waiting on CB-63" or "Not ready yet". Issues In Review are left out, since they are in Waiting on you. With several epics in progress, give each its own short list under the epic's name.

Right sidebar: Epics (in progress and planned, with health, a progress bar, and a link to all epics), Latest run, Featured documents.

## Epic page

1. **A trail** back to the project and its epics, the title, and the summary.
2. **Progress**: "16 of 33 finished", with "1 waiting on you" at the right in `warn` when there is any, over a bar that shows both. Waiting on you counts the run order's issues In Review. Leave this row out while the run order is empty.
3. **The command** to start or continue the run, `/epic-run local-demo`, under "To start the run" before the first run and "To continue the run" after it. Leave it out when nothing is left to run: when no issue is in Backlog or Todo.
4. **Two tabs**, Run order and Plan. The address remembers the tab.

Milestones count progress like the epic, and include the issues not in this run.

**Run order tab.** The heading counts what is left: "17 to go". When everything is finished it says "All 33 are finished". Beside it are "Show needs" and "Edit order".

- The run order is a path. Each stretch of finished issues folds into one line, such as "1 to 10 are finished", that opens to list them.
- An issue waiting on the user stays at its place in the order, with its question and an Answer button in a callout. Answer opens the issue at its comments. One without a question says "Check the work" in place of the question and has no Answer button.
- The next issue is large and marked "Next". An issue in progress is the same size, marked "Now", with the same supporting line as in Next up. Nothing else is large.
- Every other issue is one line. "Show needs" adds what each issue needs and, where there is one, what it delivers. An issue that is not ready for a run says "Not ready yet" after its title.
- A canceled issue stays at its place in `muted`, marked "Canceled".
- When issues are left but none can start, a line under the heading says what is left, in the words of the `get_next_issue` tool: "Nothing is left to run. Waiting for review: CB-38, CB-50." Its groups are Waiting for review, In progress, Not ready and Waiting on another issue.
- **Not in this run** follows, with a reason for each. Issues with the same reason share one line that opens.
- **Edit order** turns the path into a plain list of every issue. Each can be dragged or moved with its up and down buttons, and has an Edit button for what it delivers, its milestone, leaving it out and removing it. An issue cannot go ahead of one it needs; the reason shows on its row. The form to add an issue is below the list. With no run order yet, the form shows without Edit order.

**Plan tab.** Outcome, Done means, Not included and After the run, each as a section with its own Edit. Leave out a part that is empty, except for an "Add" link.

"Edit epic" beside the title changes the name, summary, status, run settings and milestones. The epic's history is a closed line at the end of the card.

Right sidebar: Milestones with progress, Latest run with the epic's health and a link to all of the epic's runs, Run settings, and About with the status and who wrote it. Leave out Milestones when there are none.

## Issue page

1. **A trail** to its project and, if it is in one, its epic. Then the identifier, the title and Edit issue.
2. **The waiting callout**, only while the issue is In Review.
3. **The command**, `/issue-run CB-24`, only when a run could start the issue now: it is in Todo, ready, and everything it needs is finished. When it is still to come but cannot start, one line says why: "Waiting on CB-63" or "Not ready yet".
4. **The description**, then **Agent notes**. Leave out an empty one.
5. **Runs.** One row per run that worked on it, as on the run page. Leave it out when there are none.
6. **Comments**, with the form to add one, and the history as a closed line.

Right sidebar: Facts (status, ready, labels, domain) with Edit facts; Run order, such as "18 of 33 in Local demo", with what it delivers and its milestone; Needs, with Edit needs; Needed by; and About, with who wrote it and the dates. The place in the run order counts every issue in it, canceled ones too, so it matches the numbers on the epic page's path.

## Run page

1. **A trail** to the project and its runs, a title that says what it worked on and when, "Run on Local demo, Jan 2, 2027", and one sentence with the result: "It closed 5 issues and left 1 for review." It ends in "then reached its time cap" or "then stopped early" when it did not finish, and a run still going says so.
2. **Issues.** One row for each: its title and identifier, the outcome, checks and commit, and any question or note. An outcome that waits on the user is in `warn`. The written parts, such as Deviations and Noticed, fold into one line that names them.
3. **Summary**, as the run wrote it, and the history as a closed line.

Right sidebar: Facts (what it worked on, result, integration, model, effort), Times, and Starting commit. Commits are in Figtree, since DM Mono is for commands.

## Document page

A trail, the title with Edit document, the byline, and the text. The history is a closed line at the end. Right sidebar: the switch that features it on the project home, and About with the dates.

## Lists

Issues, Epics, Runs, Follow-ups and Documents each have a trail, a title with one button that leads to the form to add one, the filters in one line, and rows. The form is below the rows.

- **Issues** are grouped by status, in the order In Review, In Progress, Todo, Backlog, Done, Canceled, each heading with its count. Done and Canceled are folded until they are opened or filtered for. A group shows 50, then "Show all 120".
- **Epics** show the summary and the progress bar, with the status and health at the right.
- **Runs** show who ran it and when, with the result and how many issues it worked on at the right.
- **Follow-ups** show the text, the byline and where it came from. A closed one says how it was closed. An open one is dealt with on the project home.
- **Documents** show the title, and "Featured" at the right when it is.

## All projects

One row per project: its name and prefix, its first Pick up here step not yet done with a Copy button if the step has a command, and at the right how much is waiting on the user, in `warn`, or "Nothing waiting". The documents that belong to the account follow, then the forms.

## Settings and forms

One column of fields. A label is above its field, with any help between them in `muted`. A page has one main button, for its first form; the buttons of its other forms are plain. The settings pages share the title "Settings" and a line of tabs.

A form for editing opens in place of what it edits, and has Save and Cancel.

## Signed-out and error pages

One card of at most 448px in the middle of `ground`, with the logo above it. The title is 28px. The main button is as wide as the card.

An error page says in plain words what happened and what to do, links back to Projectile, and gives the error's number last. It has the user's colors when they are known, and never looks for them, since the database may be what failed. The page shown during maintenance is the same card with an email field.
