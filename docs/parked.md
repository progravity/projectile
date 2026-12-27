# Parked

Things set aside, to decide or do later.

- Delete account was removed. Decide what happens to the account when its
  owner leaves, then put it back.
- The GitHub test workflow runs on SQLite while local runs on MySQL.
- Labels can be added but not renamed or deleted. The app finds the Found and
  Manual labels by name, so protect those two before allowing either.
- Comments cannot be edited or deleted.
- Projects and documents cannot be deleted, and a document cannot move between
  a project and the account.
- Epics and runs cannot be deleted. Cancel an epic instead.
- The run order checks an issue's own needs only. If one row needs another
  through an issue outside the run order, the order between those two rows is
  not checked, though a row still waits on its own needs.
- A canceled issue never counts as finished, so a row that needs one waits
  until the need is removed.
- A run that dies stays Running until its own integration writes Pick up here
  and ends it. There is no button for a user to end one.
- Rows in the run order are reordered by dragging only, so not by keyboard.
- An integration cannot be deleted, and one connection of an integration
  cannot be disconnected by itself. Switch the integration off instead.
- Changes to projects, domains, labels, statuses and integrations are recorded,
  but no page shows them.
- A history shows its latest 50 changes. Older ones are kept but not shown.
- A changed long text is recorded as changed, without what it said before.
- An app can register itself without signing in, as Claude requires. Apps that
  never connect are not cleaned up.
- An issue marked ready stays ready when its description later loses a required
  heading. Only marking it ready checks.
- The check for headings does not look for text under them.
- When an integration has several runs going and no fixed model, what it writes
  outside a run's own tools takes the model of the run it started last.
- A follow-up's text cannot be changed, and a closed one cannot be opened again.
- Featured documents are listed by title, not in an order of your choosing.
- The database checks that an issue's domain, milestone and epic are of its
  account, but not of its project or epic. Only the actions check that.
- The database cannot check the account of an author, or of what a change is
  about, since either can be in one of several tables.
- The database checks on SQLite are triggers, which are lost when a migration
  has Laravel rebuild their table. Such a migration must add them again.
- An epic named in a tool, such as CB/online-booking, takes the project's prefix
  only, not its public ID.
- Timestamps written before the connection's time zone was set to UTC were not
  converted. Where MySQL's own time zone is not UTC, they read off by the
  difference.
- linear:import runs once per team. It never updates or adds to a project that
  is already there, whatever has changed in Linear since. Once Linear is closed,
  the command can go; the imported_from columns say where each thing came from.
- It does not copy priorities, estimates, assignees, due dates, sub-issues, links
  to pull requests, or who wrote what in Linear.
