# VediSMM for OpenCart 1.7.0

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

## Audience

Choose “View audience report” in the VediSMM panel and sign in to your [workspace](https://vedismm.ru/app/audience). Review followers or members by network and account, 1/7/30-day changes, history and Excel export. Opening the link requires no token changes.

For server integrations, use `getAudienceReport` with `days` (7, 30 or 90), optional `accountId` and `page` (starting at 1). `GET /api/v1/analytics/audience-report` requires `analytics:read`. Keep the token on the server and restrict report access to the workspace owner. Request the next page when `has_more` is true. `null` means a measurement is unavailable.

<!-- vedismm:begin -->
## Agency client sites

Ask the owner to enable ChatGPT and API under agency access. In the agency client list choose Site token. Use it as the server-side Bearer token for this site only. Isolate configuration per client. Check destinations and start with a draft. Reset stored destination, project and post IDs when switching clients. Stop queued retries after revocation and obtain a new token after renewed consent. Never send credentials to chat or browser code.

## Drafts for one VK community

Create a community-scoped VediSMM token in [API settings](https://vedismm.ru/app/api). Set `VEDISMM_VK_ACCOUNT_ID` on the CMS server to the VediSMM connection ID shown there, for example `42`. Restart the CMS process. Keep the VK community key in VediSMM. Use only the VediSMM token in this plugin.

Create a draft and check its destination in VediSMM. This setting fills an empty selection for drafts only. A conflicting account, an account group or an invalid ID stops the request. Change both the ID and the token when switching communities. For multiple networks, remove the setting and use a suitable workspace token. A community token cannot read analytics.

All integration sessions and tokens in a workspace share 120 requests per minute and 3000 per hour. On HTTP 429, wait for `Retry-After`. [Access rules and examples](https://vedismm.ru/docs/api#vk-community-token)

For Threads, check the individual destination in VediSMM. If sign-in has expired, reconnect through OAuth. Verify uncertain delivery in the profile before retrying.

## RSS and Atom

Open RSS setup in the plugin and sign in as the workspace owner. Verify the public HTTPS feed URL, destinations and examples. Start in draft mode. Disable automatic plugin submissions for the same content to prevent duplicates. Manage feeds at https://vedismm.ru/app/rss.
<!-- vedismm:end -->
