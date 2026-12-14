# Security policy

## Supported versions

Only the latest release receives security fixes.

| Version | Supported |
| ------- | --------- |
| 1.0.x   | Yes       |

## Reporting a vulnerability

Please **do not open a public issue** for a security problem.

Report it privately through GitHub: on the repository's **Security** tab, choose
**Report a vulnerability**
(<https://github.com/cramsailing/mod_querytable/security/advisories/new>).

Please include the Joomla and PHP versions, what you did, and what happened. You
should get a reply within a week. Fixes are released as a new version and
credited in the [changelog](CHANGELOG.md) unless you prefer otherwise.

## Scope

The module runs SQL written by Super Users, so reading data the site's database
user can read is the intended behaviour and is described in the
[README](README.md#security). Reports about that alone are not vulnerabilities.
In scope: bypassing the query guard to write or change data, running more than
one statement, cross-site scripting in the output, access-control bypasses, and
problems in the ARI conversion scripts.
