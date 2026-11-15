# local_peertubeupload

Moodle local plugin – allows teachers to upload videos directly from Moodle to a PeerTube instance without needing a separate PeerTube login.

## Features

- Upload page accessible from the user profile ("PeerTube-Video hochladen")
- Automatic personal PeerTube channel creation on first use
- Videos are uploaded as **Unlisted** (embeddable in Moodle, not publicly discoverable)
- Inline video preview and embed URL after successful upload
- Depends on `repository_peertubeoauth` for OAuth2 configuration

## Requirements

- Moodle 5.1 or later
- PHP 8.2, 8.3 or 8.4
- `repository_peertubeoauth` installed and configured, in a version that
  provides `build_channel_displayname_for_user()`

## Installation

1. Place the plugin folder in `local/peertubeupload/`
2. Run Moodle upgrade (`/admin/upgrade.php`)
3. No additional configuration required – the plugin reads its settings from `repository_peertubeoauth`

## Channel naming

This plugin does not define channel names itself. Both the technical channel
handle and the display name shown on PeerTube are produced by
`repository_peertubeoauth`:

| Value | Source |
|---|---|
| Channel handle, e.g. `moodle_531_mueller_maria` | `repository_peertubeoauth::build_channel_handle_for_user()` |
| Display name, e.g. `Maria Müller (MOODLE_531)` | `repository_peertubeoauth::build_channel_displayname_for_user()` |

If the administrator enables pseudonymous channels in the
`repository_peertubeoauth` settings, the display name becomes a pseudonym such
as `Lehrkraft 4711 (HUB)`. That setting takes effect here automatically – no
configuration is needed in this plugin.

Channels that already exist keep their stored name. Changing the setting only
affects channels created afterwards.

## Usage

Teachers with the `local/peertubeupload:upload` capability (granted by default to `editingteacher` and `manager`) will find a link in their user profile under "Verschiedenes".

## License

GNU GPL v3 or later

## Maintainer

Moodle in Niedersachsen e. V.
