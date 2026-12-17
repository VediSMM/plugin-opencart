# VediSMM for OpenCart 1.3.0

Create a draft from a saved product. VediSMM receives the name, description, price, stock and product link. Choose destinations and schedule in VediSMM. Requires OpenCart 4.0 or 4.1, PHP 8.1+ with HTTPS and `allow_url_fopen`, and a VediSMM account.

1. Upload `vedismm.ocmod.zip` via Extensions → Installer and click Install. Keep the exact filename because OpenCart derives the extension code from it.
2. Under Extensions → Extensions → Modules, install VediSMM, edit it and enable the module.
3. Keep `https://vedismm.ru/api/v1` and enter an [API token](https://vedismm.ru/app/api) with `posts:write`. Save. The token is stored separately from module settings in the OpenCart database. A blank field keeps the current token. Changing the URL requires re-entering the token. Use only a trusted endpoint.
4. Enter a product ID and click **Create draft in VediSMM**. Access is checked on submission. Open the draft and verify price and stock. Saving settings or a product never sends it.

Extension directory — [OpenCart Extension Store](https://www.opencart.com/index.php?route=marketplace/extension).
