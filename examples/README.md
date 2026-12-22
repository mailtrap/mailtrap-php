# Examples Index

Central index of runnable example scripts demonstrating Mailtrap PHP SDK features. Each script is intentionally minimal; open the file to inspect parameters. Run examples from project root (adjust env vars first).

## Prerequisites
* Export or place inside the file your ENV variables (MAILTRAP_API_KEY, MAILTRAP_SANDBOX_ID, etc)
* Some examples require a verified domain (production / bulk / templates).

## Contents

### Sending (Transactional / Bulk Streams)

| Purpose | File |
|---------|------|
| Minimal transactional send | [`sending/minimal.php`](sending/minimal.php) |
| Full featured send (headers, vars, attachments) | [`sending/all.php`](sending/all.php) |
| Send using a template (transactional stream) | [`sending/template.php`](sending/template.php) |
| Suppressions API usage | [`sending/suppressions.php`](sending/suppressions.php) |
| Tracking Opt-outs API usage | [`sending/tracking-opt-outs.php`](sending/tracking-opt-outs.php) |
| Bulk API single send (stream selection) | [`bulk/bulk.php`](bulk/bulk.php) |
| Bulk API template send | [`bulk/bulk_template.php`](bulk/bulk_template.php) |

### Batch Sending (multiple messages in one call)

| Purpose | File |
|---------|------|
| Transactional batch send | [`batch/transactional.php`](batch/transactional.php) |
| Transactional batch send (template) | [`batch/transactional_template.php`](batch/transactional_template.php) |
| Bulk batch send | [`batch/bulk.php`](batch/bulk.php) |
| Bulk batch send (template) | [`batch/bulk_template.php`](batch/bulk_template.php) |
| Sandbox batch send | [`batch/sandbox.php`](batch/sandbox.php) |
| Sandbox batch send (template) | [`batch/sandbox_template.php`](batch/sandbox_template.php) |

### Email Sandbox

| Purpose | File |
|---------|------|
| Sandbox transactional send | [`sandbox/send-mail.php`](sandbox/send-mail.php) |
| Sandbox send with template | [`sandbox/template.php`](sandbox/template.php) |
| Manage attachments of a message | [`sandbox/attachments.php`](sandbox/attachments.php) |
| Sandbox CRUD / listing | [`sandbox/sandboxes.php`](sandbox/sandboxes.php) |
| Message CRUD / listing | [`sandbox/messages.php`](sandbox/messages.php) |
| Project CRUD / listing | [`sandbox/projects.php`](sandbox/projects.php) |

### Inbound Email

| Purpose | File |
|---------|------|
| Folder CRUD / listing | [`inbound/folders.php`](inbound/folders.php) |
| Inbox CRUD / listing | [`inbound/inboxes.php`](inbound/inboxes.php) |
| Message list / get / reply / reply-all / forward / delete | [`inbound/messages.php`](inbound/messages.php) |
| Thread list / search / get / delete | [`inbound/threads.php`](inbound/threads.php) |
| Forward rule CRUD / listing | [`inbound/forward-rules.php`](inbound/forward-rules.php) |

### Contact Management

| Purpose | File |
|---------|------|
| Contacts CRUD + list (filter by list, segment, status or email) | [`contacts/all.php`](contacts/all.php) |
| Contact lists CRUD | [`contact-lists/all.php`](contact-lists/all.php) |
| Contact segments CRUD + list | [`contact-segments/all.php`](contact-segments/all.php) |
| Custom fields CRUD | [`contact-fields/all.php`](contact-fields/all.php) |
| Email campaigns CRUD + list + lifecycle + stats | [`email-campaigns/all.php`](email-campaigns/all.php) |
| Email marketing stats (campaigns + automations) | [`marketing-stats/all.php`](marketing-stats/all.php) |
| Subscription topics list + get | [`subscription-topics/all.php`](subscription-topics/all.php) |

### Templates & Domains

| Purpose | File |
|---------|------|
| Templates CRUD + paginated list (experimental) | [`templates/templates.php`](templates/templates.php) |
| Email templates CRUD | [`templates/all.php`](templates/all.php) |
| Domains CRUD | [`domains/all.php`](domains/all.php) |
| Domain company info | [`domains/company-info.php`](domains/company-info.php) |

### General API

| Purpose | File |
|---------|------|
| API tokens CRUD | [`api-tokens/all.php`](api-tokens/all.php) |
| Sub-accounts (list, create, delete) | [`sub-accounts/all.php`](sub-accounts/all.php) |
| Accounts info | [`general/accounts.php`](general/accounts.php) |
| Billing info | [`general/billing.php`](general/billing.php) |
| Permissions listing | [`general/permissions.php`](general/permissions.php) |
| Users listing | [`general/users.php`](general/users.php) |

### Framework Bridges

| Framework | Files |
|-----------|-------|
| Laravel (transactional, sandbox, template, bulk) | [`laravel/transactional.php`](laravel/transactional.php), [`laravel/sandbox.php`](laravel/sandbox.php), [`laravel/template.php`](laravel/template.php), [`laravel/bulk.php`](laravel/bulk.php) |
| Symfony (transactional, sandbox, template, bulk) | [`symfony/transactional.php`](symfony/transactional.php), [`symfony/sandbox.php`](symfony/sandbox.php), [`symfony/template.php`](symfony/template.php), [`symfony/bulk.php`](symfony/bulk.php) |

### Configuration Utilities

| Purpose | File |
|---------|------|
| Showcase of combined config usage / initialization patterns | [`config/all.php`](config/all.php) |

## Running an Example
From project root:
```
php examples/sending/minimal.php
```
For batch examples, ensure the stream (bulk vs transactional vs sandbox) matches your API token and domain verification status.

## Tips
- Keep secrets out of committed files; rely on environment variables.
- Template examples require existing template UUIDs in your Mailtrap account.
- Sandbox examples need `MAILTRAP_SANDBOX_ID`.
- EU data region accounts work only with the EU hosts. [`sending/all.php`](sending/all.php) (sending and template), [`bulk/bulk.php`](bulk/bulk.php), [`sandbox/send-mail.php`](sandbox/send-mail.php), [`batch/transactional.php`](batch/transactional.php), [`batch/bulk.php`](batch/bulk.php) and, for the general API, [`general/accounts.php`](general/accounts.php) show the EU client next to the global one. [`config/all.php`](config/all.php) shows the region among the other `Config` options. In any other example, pass `region: RegionAwareConfigInterface::REGION_EU` to `MailtrapClient::initSendingEmails()`, or call `->setRegion(RegionAwareConfigInterface::REGION_EU)` on the `Config` it builds. The Symfony examples that send through the Mailer (`symfony/transactional.php`, `symfony/sandbox.php`, `symfony/bulk.php`) take the EU host in `MAILER_DSN` instead, see the [Symfony bridge docs](../src/Bridge/Symfony/README.md#eu-data-region).

---
