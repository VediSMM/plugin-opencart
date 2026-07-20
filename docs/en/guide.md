# VediSMM for OpenCart

VediSMM for OpenCart sends catalog products and categories to VediSMM as social media drafts. Store managers can keep product copy in OpenCart and move it into VediSMM publishing workflows without copying text by hand.

## Requirements

- OpenCart 4.0 or 4.1.
- PHP 8.1 or newer.
- A VediSMM account and a personal access token with `posts:write`, `posts:publish`, `accounts:read`, and `groups:read` scopes.

## Installation

1. Build or download `vedismm-opencart-1.0.0.ocmod.zip`.
2. In OpenCart admin, open Extensions → Installer and upload the archive.
3. Open Extensions → Extensions → Modules, install VediSMM, then click Edit.
4. Set the API base URL to `https://vedismm.ru/api/v1` and paste the personal access token.

Official marketplace: [OpenCart Extension Store](https://www.opencart.com/index.php?route=marketplace/extension).

## Security notes

The extension stores the VediSMM token separately under `config_vedismm_api_token` and excludes it from exported extension settings. Publish requests include idempotency keys based on the OpenCart source item, source version, and action.
