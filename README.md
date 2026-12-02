# Send2Api for WordPress

Send form entries from WordPress to a [Send2Api](https://send2api.com) webhook. Send2Api records each entry under Events and runs the steps you published.

Works with Gravity Forms 2.5 or newer and Contact Form 7. Each integration loads only when its form plugin is active.

Free for Send2Api customers. No licence key. Updates come from GitHub.

## Requirements

- WordPress 6.0 or newer
- PHP 8.1 or newer
- Gravity Forms 2.5 or newer, or Contact Form 7
- A Send2Api account

## Install

Download `send2api.zip` from [Releases](https://github.com/send2api/wordpress/releases). In WordPress, open Plugins, Add New, Upload Plugin.

Install that zip. The Source code archive GitHub adds to a release is a different package, and WordPress will not treat it as this plugin.

From a git checkout:

```bash
composer install --no-dev --prefer-dist
```

Copy the folder to `wp-content/plugins/send2api/`.

## Gravity Forms

1. In Send2Api, create a webhook and copy its URL.
2. On the form, open Settings, Send2Api, Add New, and paste the URL.
3. Choose named fields or the full entry, save, and submit a test entry.
4. In Send2Api, map the fields and publish.

File uploads are sent as the URL Gravity Forms stored. JSON is limited to 1 MB. Spam entries are not sent. With a payment add-on, the feed can wait until payment is received. A note on the entry records the result, with the Send2Api event id.

Guide: https://send2api.com/docs/guides/gravity-forms

## Contact Form 7

1. In Send2Api, create a webhook and copy its URL.
2. Open the form, then the Send2Api tab, paste the URL and save.
3. Submit a test entry, then map the fields in Send2Api and publish.

Fields arrive under their Contact Form 7 names, such as `your-name`. Checkboxes arrive as a list. Uploaded files are sent along with the submission. Spam is not sent. A request Send2Api does not accept is written to the PHP error log.

Guide: https://send2api.com/docs/guides/contact-form-7

## Only accept requests from your site

In Send2Api, set Only accept requests from to WordPress (Send2Api plugin) and click Generate a secret. In Gravity Forms, turn on Sign requests in the feed and paste the secret. In Contact Form 7, paste it under Secret in the Send2Api tab. A 401 means the secret is not the one Send2Api generated for this webhook.

## Hooks

- `send2api_gf_payload` changes a Gravity Forms entry before it is encoded. Return an associative array.
- `send2api_cf7_payload` changes a Contact Form 7 submission's fields before they are sent.
- `send2api_webhook_hosts` adds ingest hostnames. The default is `hooks.send2api.com`.

## Updates

WordPress checks [this repository](https://github.com/send2api/wordpress/) and installs `send2api.zip` from the latest release.

To publish, set `Version` in `send2api.php`, add it to `CHANGELOG.md` and push to `main`. The release workflow builds the zip. A tag must be `v` plus that version. Build the same zip locally with `bash bin/build-release.sh`.

Another repository URL can be set with `SEND2API_GITHUB_REPOSITORY` in `wp-config.php`, or the `send2api_github_repository` filter. A private repository needs `SEND2API_GITHUB_TOKEN`. Do not commit the token.

## Development

Classes live in `src/` under the `Send2Api` namespace and load through Composer, with the [Jetpack autoloader](https://github.com/Automattic/jetpack-autoloader) so the newest copy of a shared package wins when other plugins bundle it too.

```bash
composer install
composer test
composer format
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
