# Forminator Listmonk Addon

A WordPress plugin that integrates [Forminator](https://wordpress.org/plugins/forminator/) forms with [Listmonk](https://listmonk.app/), the open-source newsletter and mailing list manager.

## Features

- ✅ Native Forminator integration (appears in Integrations list)
- ✅ Global configuration (Listmonk URL, API credentials)
- ✅ Per-form settings (select list, map email/name fields)
- ✅ Automatic subscriber creation on form submission
- ✅ Handles existing subscribers (adds them to new lists)
- ✅ Clean isotipo icon

## Requirements

- WordPress 5.0+
- [Forminator](https://wordpress.org/plugins/forminator/) 1.15+
- [Listmonk](https://listmonk.app/) instance with API access

## Installation

1. Download or clone this repository
2. Upload the `forminator-listmonk-addon` folder to `/wp-content/plugins/`
3. Activate the plugin in WordPress
4. Go to **Forminator → Integrations → Listmonk**
5. Enter your Listmonk URL and API credentials

## Configuration

### Global Settings

1. Navigate to **Forminator → Integrations**
2. Click the **+** button next to Listmonk
3. Enter:
   - **Listmonk URL**: Your Listmonk installation URL (e.g., `https://listmonk.example.com`)
   - **API Username**: Your Listmonk API username
   - **API Token**: Your Listmonk API token
4. Click **Connect**

### Per-Form Settings

1. Edit any Forminator form
2. Go to the **Integrations** tab
3. Click on **Listmonk**
4. Select:
   - **Listmonk List**: The list to add subscribers to
   - **Email Field**: The form field containing the email
   - **Name Field** (optional): The form field containing the name
5. Click **Save**

## Creating API Credentials in Listmonk

1. Log in to your Listmonk admin panel
2. Go to **Settings → Users**
3. Create a new user with type **API**
4. Allow the account to read and manage subscribers and to read and manage the lists selected in Forminator.
5. Save and copy the generated API token

## Existing subscribers

If Listmonk reports a duplicate, the add-on looks up the exact email address. It adds only the missing membership and leaves existing memberships, including opt-outs, unchanged. It skips visible blocklisted addresses.

A list-scoped account may receive a conflict without being able to see the subscriber. In that case, the add-on checks the configured list and looks for a previous opt-out. Only active, public lists are eligible for this fallback. It requires public subscriptions to be enabled in Listmonk. The public request sends only the email and list UUID. A failed lookup stops the operation.

The opt-out check and public request are separate API calls. A concurrent change between them is subject to Listmonk's public subscription policy. New subscriptions are never preconfirmed by the plugin. On single opt-in lists, Listmonk can deliver regular campaigns to unconfirmed memberships. On double opt-in lists, enable confirmation emails in Listmonk and tell users to check their inbox. For a duplicate joining a public double opt-in list, the add-on requests confirmation via the public endpoint and checks the reported opt-in result. A duplicate missing a private double opt-in membership requires administrator review. Existing memberships do not trigger another request.

Use forms that explicitly collect consent to receive the newsletter.

## Regression tests

Run `php tests/subscriptions.php` from the plugin directory. The tests simulate WordPress HTTP calls and require no server or credentials.

## File Structure

```
forminator-listmonk-addon/
├── forminator-listmonk.php                    # Main plugin file
├── class-forminator-integration-listmonk.php  # Main integration class
├── class-forminator-listmonk-form-settings.php # Form settings class
├── class-forminator-listmonk-form-hooks.php   # Form submission hooks
├── assets/
│   ├── icon.png                               # Plugin icon
│   └── icon@2x.png                            # Retina icon
├── tests/subscriptions.php                    # Offline regression tests
├── README.md
├── CHANGELOG.md
└── LICENSE
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for version history.

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Author

**Cristian Tala** - [cristiantala.com](https://cristiantala.com)

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## Support

If you encounter any issues or have questions, please [open an issue](https://github.com/ctala/forminator-listmonk-addon/issues) on GitHub.
