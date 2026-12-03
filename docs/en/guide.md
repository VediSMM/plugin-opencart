# VediSMM for OpenCart

VediSMM for OpenCart sends catalog products and categories to VediSMM as social media drafts. Store managers can keep product copy in OpenCart and move it into VediSMM publishing workflows without copying text by hand.

## Requirements

- OpenCart 4.0 or 4.1.
- PHP 8.1 or newer.
- A VediSMM account and a personal access token with `posts:write`, `posts:publish`, `accounts:read`, and `groups:read` scopes.

## Installation

1. Build or download `vedismm-opencart-1.1.0.ocmod.zip`.
2. In OpenCart admin, open Extensions → Installer and upload the archive.
3. Open Extensions → Extensions → Modules, install VediSMM, then click Edit.
4. Set the API base URL to `https://vedismm.ru/api/v1` and paste the personal access token.

Official marketplace: [OpenCart Extension Store](https://www.opencart.com/index.php?route=marketplace/extension).

## Security notes

The extension stores the VediSMM token separately under `config_vedismm_api_token` and excludes it from exported extension settings. Publish requests include idempotency keys based on the OpenCart source item, source version, and action.

## Tracking Links

The module page also has an explicit **Create VediSMM draft** action. Enter a
saved product ID to load that product through OpenCart's catalog model and send
one draft. The POST action checks the native `user_token` and module modify
permission; products are never sent automatically.

The VediSMM module settings contain native **Shorten links** and **Add network
source** checkboxes. Both default to off. The source control is disabled and
cleared while shortening is off, and settings persistence plus catalog mapping
repeat that dependency check. Values are sent only under `options.tracking`;
the extension neither rewrites product or category URLs nor stores
generated-link state. Settings use OpenCart's native modify permission and
`user_token` flow.

VediSMM creates a separate short link for each target network. With source
attribution enabled, if a non-empty `utm_source` is absent, VediSMM adds
`utm_source=<network>` and preserves an existing `utm_term`. If `utm_source`
exists, VediSMM preserves it and replaces every existing `utm_term` (or adds
one) with exactly one `utm_term=<network>`. Other query parameters, encoded
values, their order, and the fragment remain unchanged.

## Calendar readiness and CSV import

Use the [VediSMM calendar](https://vedismm.ru/app/calendar) to review which scheduled destinations may need attention. Use [CSV import](https://vedismm.ru/app/calendar/import) for full content plans. This integration continues to send individual CMS entries.

If VediSMM reports an inactive social account, open [Connected accounts](https://vedismm.ru/app/accounts), confirm the affected destination, and reconnect it if requested. Then recheck the calendar or recover only copies that VediSMM confirmed were skipped. An invalid integration API token or missing API scope is corrected in the CMS configuration, while a temporary social-network outage should be checked again later. The integration does not retry already delivered posts.

For a custom batch integration, use the [REST API reference](https://vedismm.ru/docs/api) to preview the calendar import and confirm the validated plan separately.
