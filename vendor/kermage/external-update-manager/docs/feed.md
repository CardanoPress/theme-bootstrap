# Feed

The `update URL` given to `EUM_Handler::run()` serves a JSON document describing the release the requesting site should be offered.

## Request

* Method: `GET`, with a 10 second timeout (change either through the third `EUM_Handler::run()` argument or the `eum_<type>_<slug>_api_request_options` filter)
* Query arguments added to the `update URL`, replacing any of the same name already on it (other query arguments are kept as given):
  * `php`: the site's full PHP version, e.g. `8.2.12`
  * `wp`: the site's full WordPress version, e.g. `6.8.1`

  They are already on the URL the `eum_<type>_<slug>_api_update_url` filter receives, so a callback there keeps or removes them. Remove them there when the `update URL` cannot take extra arguments, such as a pre-signed URL whose signature covers the query string.
* User agent: the WordPress default, `WordPress/<version>; <site URL>`

The response is cached for an hour by default (change it through the `eum_<type>_<slug>_remote_data_expiration` filter), and requested again sooner when the site's PHP or WordPress version changes.

## Response

A single release, using the field names of the WordPress.org update API:

| Field            | Description                                                                        |
|------------------|------------------------------------------------------------------------------------|
| `new_version`    | Version number of the release (required)                                           |
| `download_link`  | URL of the release's zip file (required; a plugin may send `package` instead, but the details modal then shows no install button) |
| `requires`       | Minimum WordPress version the release needs, e.g. `6.2` (omit or `false` for none) |
| `requires_php`   | Minimum PHP version the release needs, e.g. `8.1` (omit or `false` for none)       |
| `tested`         | Highest WordPress version the release was tested with                              |
| `upgrade_notice` | Short note shown below the plugin's update message                                 |
| `homepage`       | URL of the plugin or theme's page (required for themes)                            |
| `sections`       | Plugin details tabs, keyed by name (`description`, `changelog`, ...)               |
| `banners`        | Plugin details banners, keyed `low` and `high`                                     |
| `icons`          | Plugin icons, keyed `1x`, `2x` and `svg`                                           |
| `author`         | Author name                                                                        |
| `author_profile` | Author URL, linked from the name                                                   |

`requires` and `requires_php` take plain version numbers. Any other value, such as `8.1+` or `>=8.1`, counts as unmet, so no site installs the release.

```json
{
	"new_version": "2.1.0",
	"download_link": "https://example.com/my-plugin-2.1.0.zip",
	"requires": "6.2",
	"requires_php": "8.1",
	"tested": "6.8",
	"homepage": "https://example.com/my-plugin",
	"sections": {
		"changelog": "<h4>2.1.0</h4><ul><li>New feature</li></ul>"
	}
}
```

## Supporting older PHP or WordPress

A server that keeps older releases available can read `php` and `wp` and return the newest release whose `requires_php` and `requires` those versions meet, with both fields set. `wp` may carry a prerelease suffix such as `6.8-beta1`; compare it without the suffix, as WordPress does. A site that cannot run the newest release is then offered one it can run instead of nothing.

When the returned release needs a newer PHP or WordPress than the site has, it is not installed.
