# Opening hours, ordering cut-off and store closures: tests

`php tests/hours-unit-tests.php` (from the plugin folder; `-v` lists every passed check, `H03 C02` runs some).
29 tests. The stores live in memory for the run only: nothing is read from or saved to the database, Square is
not called and no email is sent. Test mode is switched off for the run, so a site that has it on still tests properly.

| Test | What it proves |
|---|---|
| H01 | Ordering stops 15 minutes before closing (17:44 open, 17:45 stopped); the doors stay open until 18:00 |
| H02 | The cut-off can be changed (30), and 0 means ordering runs to closing time |
| H03 | Each store uses its own timezone: Sydney and Adelaide differ by half an hour |
| H04 | Daylight saving (both directions) does not move the cut-off |
| H05 | A split day (morning and afternoon) has a cut-off before each closing |
| H06 | An overnight store has no cut-off at midnight, only at its real closing time (the bug fixed in this phase) |
| H07 | A store closing at midnight stops ordering at 23:45 |
| H08 | A period shorter than the cut-off never takes online orders |
| H09 | A store with no hours is always open |
| H10 | The closed message names the store |
| C01 | Close now with no end: orders stop, the message and badge give the reason, Reopen now opens it |
| C02 | Close now until a time: closed before it, open after it, and the next opening is that time |
| C03 | Closed days: the whole day is shut, the days around it are not, the next opening skips them |
| C04 | A single day needs only the first day |
| C05 | Bad input (no date, not a date, last day before first, a day that has passed, reopening in the past) is refused and nothing is saved |
| C06 | A closure is for one store only; the reason is cleaned of markup and kept to 80 characters |
| C07 | The sync from Square and a normal store save keep the closures, and the Square hours stay as Square sent them |
| C08 | A closure also stops a store that keeps no hours |
| C09 | Overlapping closures: the one that lasts longest decides when the store reopens |
| P01 | Catering: a closed day offers no pickup times, other days do |
| P02 | Catering: a closure ending mid-day leaves only the later times |
| P03 | Catering: a store closed with no end offers no pickup times and no "today" |
| P04 | Catering: the cut-off does not apply to pickup times (the last one is the slot before closing) |
| S01 | Square sync: a store is read again once its hours are half a minute old, at once if never read or if the last read failed, and never if it is not connected to Square |
| S02 | The backup check runs every 5 minutes, and the age limit is under that, so every run finds a store due |
| S05 | A visitor or the admin screen refreshes a due store; a fresh store is left alone; after a failed read the last good hours are kept and the store is left alone for a while |
| S06 | The "store saved" hook runs only when the hours really changed (a day switched off in Square is a change; the same hours again is not) |
| S03 | A location notice from Square is read whichever way it names the location |
| S04 | A notice for a location no store uses changes nothing |

## Not covered by these tests (check by hand on staging)

- The Store closures screen itself (Close store now, Close on a day, Reopen now, Remove) on the admin store card and
  on the store owner's My Store screen.
- The customer-facing messages on the store chooser, the cart and the checkout while a closure is in force.
- Hours following Square by themselves: change the weekly hours in Square (Account & Settings, Business, Locations), do NOT press Sync now,
  then reload the website (store chooser, cart) and the store's Opening hours screen. After about half a minute they match.
  A page that was already open updates when it is reloaded. If the live site has a full-page cache, check that the store
  status is not served from it. With the plugin's
  logging on, WooCommerce > Status > Logs shows "synced from Square (webhook)", "(visit)", "(admin)" or "(cron)", which tells which path did it; if "(webhook)" never appears, the `location.updated`
  webhook is not reaching the site (check the subscription in the Square developer dashboard).
- Test mode on: closures are saved but do not stop orders (a note says so on the screen).
