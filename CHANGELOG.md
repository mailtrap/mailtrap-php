## [3.21.0] - 2026-12-30

<!-- Release notes generated using configuration in .github/release.yml at main -->

## What's Changed
### Changes
* Add contact segments and the contacts list to the Contacts API by @oshchyhol in https://github.com/mailtrap/mailtrap-php/pull/100


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.20.0...3.21.0

## [3.20.0] - 2026-12-18

<!-- Release notes generated using configuration in .github/release.yml at main -->

## What's Changed
### Changes
* Add EU data region support by @gaalferov in https://github.com/mailtrap/mailtrap-php/pull/101


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.19.1...3.20.0

## [3.19.1] - 2026-12-16

<!-- Release notes generated using configuration in .github/release.yml at main -->

## What's Changed
### Changes
* fix(transport): respect Envelope recipients in MailtrapSdkTransport by @pcbeingused33 in https://github.com/mailtrap/mailtrap-php/pull/99

## New Contributors
* @pcbeingused33 made their first contribution in https://github.com/mailtrap/mailtrap-php/pull/99

**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.19.0...3.19.1

## [3.19.0] - 2026-12-07

<!-- Release notes generated using configuration in .github/release.yml at main -->

## What's Changed
### Changes
* Symfony bridge: send TagHeader and MetadataHeader as category and custom variables by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/93
* Add Subscription Topics and topic fields on campaigns, contacts, imports, suppressions, email logs and webhooks by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/92
* Fix the PHPUnit 13 test failure and the Symfony version pins in CI by @gaalferov in https://github.com/mailtrap/mailtrap-php/pull/97
### Dependencies
* Bump the actions group across 1 directory with 2 updates by @dependabot[bot] in https://github.com/mailtrap/mailtrap-php/pull/94
* Update vimeo/psalm requirement from ^5.0|^6.0 to ^5.0|^6.0|^7.0 by @dependabot[bot] in https://github.com/mailtrap/mailtrap-php/pull/95
* Update phpunit/phpunit requirement from ^9 to ^9 || ^13 by @dependabot[bot] in https://github.com/mailtrap/mailtrap-php/pull/96

## New Contributors
* @dependabot[bot] made their first contribution in https://github.com/mailtrap/mailtrap-php/pull/94

**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.18.1...3.19.0

## [3.18.1] - 2026-11-12

## What's Changed
* Add release workflow by @IgorDobryn in https://github.com/mailtrap/mailtrap-php/pull/90


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.18.0...3.18.1

## [3.18.0] - 2026-11-09

## What's Changed
* Drop EOL PHP 8.0 and Laravel 9-11 from CI matrix by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/87
* Add deleteSubAccount for organization sub-accounts by @oshchyhol in https://github.com/mailtrap/mailtrap-php/pull/80
* Add Sandbox and Domain names; deprecate the Inbox and SendingDomain names by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/88


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.17.0...3.18.0

## [3.17.0] - 2026-10-29

## What's Changed
* Add marketing stats API for GET /api/marketing/stats by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/85


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.16.0...3.17.0

## [3.16.0] - 2026-10-07

## What's Changed
* Release 3.15.0 by @github-actions[bot] in https://github.com/mailtrap/mailtrap-php/pull/79
* Add Template API for the paginated /api/templates endpoints by @izikaj in https://github.com/mailtrap/mailtrap-php/pull/82
* Add inbound forward rules and threads search by @mklocek in https://github.com/mailtrap/mailtrap-php/pull/81

## New Contributors
* @izikaj made their first contribution in https://github.com/mailtrap/mailtrap-php/pull/82

**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.15.0...3.16.0

## [3.15.0] - 2026-08-28

## What's Changed
* Add tracking opt-outs and create-suppression endpoints by @mklocek in https://github.com/mailtrap/mailtrap-php/pull/78


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.14.0...3.15.0

## [3.14.0] - 2026-08-14

## What's Changed
* MT-22401: Add Email Campaigns API by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/72


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.13.0...3.14.0

## [3.13.0] - 2026-08-04

## What's Changed
* MT-22678: Add name search filter to getAllContactLists by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/71
* Add Inbound Email API support by @mklocek in https://github.com/mailtrap/mailtrap-php/pull/73


**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.12.1...3.13.0

## [3.12.1] - 2026-07-09

## What's Changed
* MT-22022: Add webhook signature verification helper by @Rabsztok in https://github.com/mailtrap/mailtrap-php/pull/66
* Add draft-release workflow placeholder by @IgorDobryn in https://github.com/mailtrap/mailtrap-php/pull/67
* Implement draft release job by @IgorDobryn in https://github.com/mailtrap/mailtrap-php/pull/68

## New Contributors
* @Rabsztok made their first contribution in https://github.com/mailtrap/mailtrap-php/pull/66

**Full Changelog**: https://github.com/mailtrap/mailtrap-php/compare/3.12.0...3.12.1

## [Unreleased]
- Add Stats API with get, byDomain, byCategory, byEmailServiceProvider, byDate endpoints
- Add API Tokens API: list, get, create, delete and reset account API tokens
- Add Sub-Accounts API (organization-scoped): list and create organization sub-accounts via `MailtrapGeneralClient->organization($organizationId)->subAccounts()`
- Add Sandbox Message endpoints: `forward` and `getMailHeaders`
- Add Webhooks API: list, get, create, update and delete account webhooks

## [3.9.1] - 2025-10-27
- Improve README

## [3.9.0] - 2025-10-14
- Add Contact Export functionality

## [3.8.0] - 2025-09-22
- Add Create Contact event API functionality

## [3.7.0] - 2025-09-15
- Add Sending Domains API functionality
- Add current billing cycle usage

## [3.6.0] - 2025-07-15
- Add Contact Imports API functionality

## [3.5.0] - 2025-07-12
- Add Contact Fields API functionality

## [3.4.0] - 2025-07-04
- Add Batch sending functionality (transactional, bulk and sandbox)

## [3.3.0] - 2025-06-17
- Add Email Sending Suppressions API

## [3.2.0] - 2025-06-13
- Add Contact Lists API functionality
- Add Email Templates API functionality

## [3.1.0] - 2025-05-27
- Add Contacts API functionality

## [3.0.0] - 2025-05-15

- [BC BREAK] Change Symfony&Laravel integration naming from `mailtrap+api` to `mailtrap+sdk` ([reason](https://symfony.com/packages/MailtrapMailer))
- Rollback Psalm library because now they support PHP 8.4

## [2.1.0] - 2025-01-28

- Use psr/http-factory instead of php-http/message-factory
- Remove a Psalm library from dependencies which can break installation on PHP 8.4

## [2.0.4] - 2025-01-22

- Add name prefix into custom EmailHeaders to avoid conflicts with reserved names Symfony\Component\Mime\Header\Headers::HEADER_CLASS_MAP

## [2.0.3] - 2024-11-01

- Add more template examples in Laravel/Symfony docs

## [2.0.2] - 2024-10-04

- Remove an expected message from the `testUnsupportedSchemeException` method ([reason](https://github.com/symfony/mailer/commit/a098a3fe7f42a30235b862162090900cbf787ff6))


## [2.0.1] - 2024-08-16

- Support mixed types in template_variables (array, string, int, float, bool)

## [2.0.0] - 2024-06-12
- [BC BREAK] PHP 7.4 will no longer be supported (PHP 8.0+).
- [BC BREAK] Rebuild `Emails` layers to use the `inboxId` at the client level ([examples](examples/testing/emails.php))
- [BC BREAK] Rebuild SANDBOX `Projects` & `Messages` & `Attachments` & `Inboxes`  layers ([examples](examples/testing))
- [BC BREAK] Rebuild GENERAL `Accounts` & `Permissions` & `Users` layers ([examples](examples/general))
- Added a short method to get the Email layer depending on config params `MailtrapClient::initSendingEmails()`
- Added MailtrapEmail wrapper (MIME) for easy add category, custom variables, template uuid, etc.

## [1.9.0] - 2024-05-06

- Support templates in testing
- Refactoring of examples
  - sandbox -> [testing](examples/testing)
  - bulkSending -> [sending](examples/sending)

## [1.8.1] - 2024-04-25

- Use real value for template headers (should not be encoded as it is not a real header) 

## [1.8.0] - 2024-04-19

- Support new functionality [Bulk Stream](https://help.mailtrap.io/article/113-sending-streams)

## [1.7.4] - 2024-03-20

- Add PHP 8.3 support (GitHub Actions)
- Support new Symfony packages v7 (mime, http-client, etc)

## [1.7.3] - 2024-01-30

- Use Psr18ClientDiscovery instead of deprecated HttpClientDiscovery

## [1.7.0] - 2023-05-16

- Support sandbox message endpoints. Examples [here](examples/sandbox/messages.php)


## [1.6.0] - 2023-05-05

- Support sandbox attachment endpoints. Examples [here](examples/sandbox/attachments.php)

## [1.5.0] - 2023-05-04

- Support sandbox inbox endpoints. Examples [here](examples/sandbox/inboxes.php)


## [1.4.0] - 2023-04-20

- Support general permission endpoints. Examples [here](examples/general/permissions.php)

## [1.3.0] - 2023-04-13

- Support sandbox project endpoints. Examples [here](examples/sandbox/projects.php) 

## [1.2.0] - 2023-04-10

- Support general account users endpoints. Examples [here](examples/general/users.php)

## [1.1.0] - 2023-04-07

- Breaking changes:
    - move `accounts()` functions from the `sandbox & sending` layers to the `general`
- Add the new `general` layer to mailtrapClient

## [1.0.0] - 2023-03-28

- The initial release of the official mailtrap.io PHP client
