# Security policy

## Reporting a vulnerability

Please report security problems **privately**, not in a public issue:

- GitHub: <https://github.com/se7enxweb/exp_attribute_validation/security/advisories/new> (private vulnerability report), or
- email: info@se7enx.com, subject starting with `[exp_attribute_validation security]`.

Include the version, a description, steps to reproduce and the impact you see.

## What happens next

| Step | Target time |
|---|---|
| Acknowledgement of your report | 3 working days |
| First assessment (confirmed or not, severity) | 10 working days |
| Fix released for a confirmed high or critical issue | 30 days |
| Fix released for a confirmed low or medium issue | next regular release, at most 90 days |

A fix is published as a new version (never by changing an existing tag) together with a GitHub security advisory.

## Supported versions

| Version | Security fixes |
|---|---|
| 1.x (latest minor) | Yes |

## Design notes

- The extension adds no module view, no endpoint and no form of its own; it only runs inside the kernel's content
  edit, with the kernel's access checks already done.
- Values typed by editors are never put into SQL unescaped: the unique rule escapes strings and casts ids, and
  compares the text itself in PHP.
- Regular expressions come from the site's settings, never from editors. A broken pattern is reported in the debug
  log and the rule is skipped, so a typo cannot block every edit.
- Messages are printed by the kernel templates through `|wash`.
