# Parked

Things set aside, to decide or do later.

- Delete account was removed. Decide what happens to the account when its
  owner leaves, then put it back.
- The GitHub test workflow runs on SQLite while local runs on MySQL.
- Fortify's unused passkey delete route takes an integer ID.
- Labels can be added but not renamed or deleted. Later code will look for the
  Found label, so decide which labels are protected first.
- Comments cannot be edited or deleted.
- Projects and documents cannot be deleted, and a document cannot move between
  a project and the account.
- Epics and runs cannot be deleted. Cancel an epic instead.
- The run order checks an issue's own needs only. If one row needs another
  through an issue outside the run order, the order between those two rows is
  not checked, though a row still waits on its own needs.
- A canceled issue never counts as finished, so a row that needs one waits
  until the need is removed.
- A run can start an entry on any issue in the run order, not only the next
  one. Decide whether to refuse the others when the tools are built.
- A run that dies stays Running until something ends it.
- Rows in the run order are reordered by dragging only, so not by keyboard.
