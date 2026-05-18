# EWEB CF7 Google Sheets

WordPress plugin to send Contact Form 7 and Elementor Pro form submissions to Google Sheets using a Google Apps Script webhook.

## Features

- Supports CF7 and Elementor Pro Forms.
- Dynamic routing by form and profile.
- Multiple destination spreadsheets (master, country, individual).
- Admin settings page for endpoint, secret, mappings, and destination config.
- Error logging through `WP_DEBUG`.

## Requirements

- WordPress 6.0+
- PHP 8.1+
- Contact Form 7 (optional)
- Elementor Pro Forms (optional)
- Google Apps Script Web App endpoint

## Installation

1. Upload to `/wp-content/plugins/eweb-cf7-google-sheets/`.
2. Activate the plugin.
3. Go to Settings and configure endpoint, secret, and mappings.

## Security

Never commit real endpoint URLs, webhook secrets, or spreadsheet IDs.
Use environment variables or WordPress options set in production.
