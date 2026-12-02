# Send2Api for WordPress

Send form entries from your WordPress site to [Send2Api](https://send2api.com), which passes them on to your CRM, a spreadsheet, your inbox or your own API.

Works with Gravity Forms 2.5 or newer and Contact Form 7. Requires WordPress 6.0, PHP 8.1 and a Send2Api account.

## Install

1. Download [send2api.zip](https://github.com/send2api/wordpress/releases/latest/download/send2api.zip).
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, upload the zip and activate it.

WordPress offers updates like it does for any other plugin.

## Set up a form

- [Gravity Forms guide](https://send2api.com/docs/guides/gravity-forms)
- [Contact Form 7 guide](https://send2api.com/docs/guides/contact-form-7)

More help is in the [Send2Api docs](https://send2api.com/docs).

## For developers

- `send2api_gf_payload` changes a Gravity Forms entry before it is sent.
- `send2api_cf7_payload` changes the fields of a Contact Form 7 submission before they are sent.
- `send2api_webhook_hosts` adds webhook hostnames. The default is `hooks.send2api.com`.

Run `composer install`, then `composer test` and `composer format`. To release, set `Version` in `send2api.php`, add it to `CHANGELOG.md` and push to `main`.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
