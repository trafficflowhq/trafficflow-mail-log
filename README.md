# TrafficFlow Mail Log

[![Test](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/test.yml/badge.svg?branch=trunk)](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/test.yml?query=branch%3Atrunk)
[![Lint](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/lint.yml/badge.svg?branch=trunk)](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/lint.yml?query=branch%3Atrunk)
[![Build](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/build.yml/badge.svg?branch=trunk)](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/build.yml?query=branch%3Atrunk)
[![Release](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/release.yml/badge.svg)](https://github.com/trafficflowhq/trafficflow-mail-log/actions/workflows/release.yml)

Keeps test sites from mailing real people. Outside production, every mail WordPress sends is stored in `Tools` → `Mail Log` instead of being sent, with a safe preview. On request it forwards every mail to one team inbox. On production it can keep a copy of every mail sent.

Plugin folder, text domain and release zip: `trafficflow-mail-log`.

## Requirements

- WordPress 6.5+
- PHP 7.4+

## Modes

| Mode | What happens | Default when |
| --- | --- | --- |
| `block` | Every mail is stored and none is sent. With a forwarding inbox, the mail goes to that inbox only. | The environment type is not `production` |
| `log` | Every mail is sent as usual, and a copy is stored. | Never: set it on purpose |
| `off` | The plugin does nothing. | The environment type is `production` |

Set the mode in `wp-config.php`:

```php
define( 'TRAFFICFLOW_MAIL_LOG_MODE', 'log' );
```

Forward the mails of a blocked site to one inbox. Cc and Bcc are dropped, and the subject starts with the original recipients:

```php
define( 'TRAFFICFLOW_MAIL_LOG_REDIRECT_TO', 'team@example.com' );
```

A site without `WP_ENVIRONMENT_TYPE` counts as `production` in WordPress, so a copy of a live site that loses its `wp-config.php` would send mail. Set `WP_ENVIRONMENT_TYPE` on every test site, or decide the mode with the filter, for example by host:

```php
add_filter(
	'trafficflow_mail_log_mode',
	fn( $mode ) => 'www.example.ch' === wp_parse_url( home_url(), PHP_URL_HOST ) ? $mode : 'block'
);
```

## What it covers

- **Every `wp_mail()` call**, at priority 1 of `pre_wp_mail`, before any SMTP plugin gets the mail.
- **WP Mail SMTP:** its queue sends mails with every `pre_wp_mail` filter removed. In `block` mode its «Do not send» setting reads as on and nothing is queued, except a mail the log forwards.
- **The log:** subject, recipients, headers, attachment names and the message. HTML is stored as sent and shown in a sandboxed frame without scripts. Attachments themselves are not stored.
- **Retention:** a daily job deletes entries older than 30 days, because the log holds personal data.
- **Access:** users with `manage_woocommerce` (with WooCommerce) or `manage_options` (without) read and delete entries. Nobody creates them by hand.
- **Languages:** English, German (`de_DE`, `de_CH`).

Mail sent with PHP's `mail()` directly, outside WordPress, is not covered.

## Filters

| Filter | Default |
| --- | --- |
| `trafficflow_mail_log_mode` | from `TRAFFICFLOW_MAIL_LOG_MODE` and the environment type |
| `trafficflow_mail_log_redirect_to` | `TRAFFICFLOW_MAIL_LOG_REDIRECT_TO` |
| `trafficflow_mail_log_retention_days` | `30` |
| `trafficflow_mail_log_capability` | `manage_woocommerce` or `manage_options` |

## Development

Lint rules, tests and the release come from the [TrafficFlow Dev Toolbox](https://github.com/trafficflowhq/trafficflow-dev-toolbox) at `2.2.0`.

```bash
composer install
```

```bash
composer lint:php && composer phpstan && composer test:php
```

The code started from the mail log in the Lenn & Lucy staging guards (`ll-staging-guards.php`, post type `ll_mail_log`). After a string change, update the `.po` files in `languages/` and compile them:

```bash
msgfmt -c -o languages/trafficflow-mail-log-de_DE.mo languages/trafficflow-mail-log-de_DE.po
```

## Release

1. Raise `Version:` in the plugin header and `TRAFFICFLOW_MAIL_LOG_VERSION` in a PR.
2. After the merge, tag the merge commit with the same version:

    ```bash
    git tag 1.0.1
    ```

    ```bash
    git push origin 1.0.1
    ```

3. The release workflow builds `trafficflow-mail-log.zip` and attaches it to the GitHub release. Each shop takes it in its own update PR. Never change the plugin inside a shop repo.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
