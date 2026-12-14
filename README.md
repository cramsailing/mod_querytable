# Query Table (`mod_querytable`)

A small Joomla site module that shows the results of a read-only SQL query as a searchable, sortable table.

**Status:** version 1.0.0 is the [first release](https://github.com/cramsailing/mod_querytable/releases/tag/v1.0.0). The code comes from a module in use on a Joomla 6.2.1 site. This renamed version passes its automated tests and has been tested on a Joomla 6.2.1 test site. Since the ARI conversion tools below were changed for this version, they have not converted a real module.

## Using the module

Each table is a "Query Table" site module with three settings: the SQL query, rows per page and the search box.

- The query must be a single `SELECT`. Only Super Users can add or change it.
- Column headings are the column names in the query, which must be unique.
- Use `#__` for the table prefix.
- Visitors never see database errors; they are written to `mod_querytable.log.php` in Joomla's log folder.

### Adding a table

1. Download `mod_querytable-1.0.0.zip` from the [release](https://github.com/cramsailing/mod_querytable/releases/tag/v1.0.0) (or build it with `sh scripts/build.sh`) and install it in Joomla.
2. System → Site Modules → New → **Query Table**.
3. Enter a title and the query. Set rows per page and the search box.
4. Publish the module in a template position. To show it inside an article instead, leave Position empty, assign it to all pages, and put `{loadmoduleid N}` (the module ID) in the article.

## Security

**Anyone who can see the module can see every row it returns.** Set the module's access level, or that of the article that embeds it, to match the data.

The query checks catch mistakes. They are not a security boundary: whoever can edit a query can read any table the site's database user can read.

## Moving from ARI Data Tables

These tools convert `mod_aridatatables` modules that use a SQL query on the Joomla database. Module IDs stay the same, so `{loadmoduleid N}` keeps working. **Try this on a copy of the site first, and take a full backup.**

Install `mod_querytable`, then copy `scripts/` and `src/` to the server. `NAME` is the database in the site's `configuration.php`; every command requires it.

```bash
php scripts/preflight.php /path/to/joomla --database=NAME           # read only
php scripts/convert.php /path/to/joomla --database=NAME             # dry run
php scripts/convert.php /path/to/joomla --database=NAME --apply
php scripts/verify-conversion.php /path/to/joomla ~/querytable-backups/FILE.json --database=NAME
```

Then clear the Joomla cache. Original settings are saved to `~/querytable-backups/`. **Do not uninstall ARI Data Tables before converting**, or `mod_querytable` afterwards: uninstalling a module deletes its module records.

## Development

```bash
php tests/run.php                       # PHP tests
sh scripts/test-remote.sh HOST          # PHP tests on another machine, over SSH
node --test tests/js/table.test.js      # JavaScript tests
sh scripts/build.sh                     # build the installable zip into dist/
```

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md). Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md). Changes are listed in the [changelog](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
