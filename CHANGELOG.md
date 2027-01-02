# Changelog

## 1.7.0

Open RSS and Atom setup in the owner workspace and check for duplicate submissions.

## [1.6.0] - 2026-12-28

- Document client-bound agency credentials for server publishing.

## [1.5.1] - 2026-12-23

- Support draft creation with a VediSMM token scoped to one VK community. Reject conflicting selections before sending a request.

## [1.5.0] - 2026-12-20

- Open the VediSMM audience report and optionally read workspace audience data on the server with analytics:read.

## 1.4.1 - 2026-12-19

- The plugin identifies the CMS in authenticated requests and reports HTTP 429.

## 1.4.0 - 2026-12-17

- Add an optional VK community message button to new drafts.

## [1.3.0] - 2026-12-17

- Package the native OpenCart 4 directory structure, persist the first token, exclude the store key from API headers and normalize encoded product descriptions. Add localised setup feedback, draft status and a direct edit link.

## [1.2.0] - 2026-12-03

- Link to the VediSMM calendar, CSV import and connected accounts in the CMS documentation.
- Explain inactive social connections, API token problems, and transient provider failures without exposing raw upstream error bodies.

## 1.1.0 - 2026-08-15

- Add explicit nested tracking options with strict OpenCart setting normalization.
- Add accessible dependent link-shortening settings with server-side clamping.
- Apply saved tracking settings to outbound submissions through the OpenCart configuration-aware service factory.
- Add an explicit native product-draft POST action protected by OpenCart's
  `user_token` and modify permission.
- Document the unchanged-input guarantee and exact UTM precedence in English and Russian.
- Initialize the independent OpenCart plugin repository boundary.
- Add distribution, contribution, and security documents.
