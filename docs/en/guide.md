# VediSMM for OpenCart 1.4.1

Create a draft from a saved product. VediSMM receives the name, description, price, stock and product link. Choose destinations and schedule in VediSMM. Requires OpenCart 4.0 or 4.1, PHP 8.1+ with HTTPS and `allow_url_fopen`, and a VediSMM account.

## Setup

1. Upload `vedismm.ocmod.zip` via Extensions → Installer and click Install. Keep the exact filename because OpenCart derives the extension code from it.
2. Under Extensions → Extensions → Modules, install VediSMM, edit it and enable the module.
3. Keep `https://vedismm.ru/api/v1` and enter an [API token](https://vedismm.ru/app/api) with `posts:write`. Save. The token is stored separately from module settings in the OpenCart database. A blank field keeps the current token. Changing the URL requires re-entering the token. Use only a trusted endpoint.
4. Enter a product ID and click **Create draft in VediSMM**. Access is checked on submission. Open the draft and verify price and stock. Saving settings or a product never sends it.

Extension directory — [OpenCart Extension Store](https://www.opencart.com/index.php?route=marketplace/extension).

## Links and UTM tags

Both options start off. Turning off shortening also clears source attribution. The plugin sends URLs unchanged. With both options enabled, VediSMM creates a separate short link for each network. If `utm_source` is absent or empty, VediSMM adds `utm_source=<network>` and preserves the existing `utm_term`. If `utm_source` has a value, VediSMM keeps it and replaces every existing `utm_term` with the network name or adds one if missing.

## Calendar readiness and CSV import

Use the [VediSMM calendar](https://vedismm.ru/app/calendar) to review which scheduled destinations may need attention. Use [CSV import](https://vedismm.ru/app/calendar/import) for full content plans. This integration continues to send individual CMS entries.

If VediSMM reports an inactive social account, open [Connected accounts](https://vedismm.ru/app/accounts), confirm the affected destination, and reconnect it if requested. Then recheck the calendar or recover only copies that VediSMM confirmed were skipped. An invalid integration API token or missing API scope is corrected in the CMS configuration, while a temporary social-network outage should be checked again later. The integration does not retry already delivered posts.

For a custom batch integration, use the [REST API reference](https://vedismm.ru/docs/api) to preview the calendar import and confirm the validated plan separately.

## VK “Message community” button

Opt in when creating a draft. Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM. The button opens the chat of the publishing community. The top-level `vk_message_button` flag is off by default and independent of link tracking. Check the VK preview before publishing.
