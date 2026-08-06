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
- `repository_peertubeoauth` plugin installed and configured
- PHP 8.3 or later

## Installation

1. Place the plugin folder in `local/peertubeupload/`
2. Run Moodle upgrade (`/admin/upgrade.php`)
3. No additional configuration required – the plugin reads its settings from `repository_peertubeoauth`

## Usage

Teachers with the `local/peertubeupload:upload` capability (granted by default to `editingteacher` and `manager`) will find a link in their user profile under "Verschiedenes".

## License

GNU GPL v3 or later – see [LICENSE](LICENSE)

## Maintainer

Moodle in Niedersachsen e. V.
