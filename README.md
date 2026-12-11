# Mailtrap PHP client - Official

![GitHub Actions](https://github.com/railsware/mailtrap-php/actions/workflows/ci-phpunit.yml/badge.svg)
![GitHub Actions](https://github.com/railsware/mailtrap-php/actions/workflows/ci-psalm.yaml/badge.svg)

[![PHP version support](https://img.shields.io/packagist/dependency-v/railsware/mailtrap-php/php?style=flat)](https://packagist.org/packages/railsware/mailtrap-php)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/railsware/mailtrap-php.svg?style=flat)](https://packagist.org/packages/railsware/mailtrap-php)
[![Total Downloads](https://img.shields.io/packagist/dt/railsware/mailtrap-php.svg?style=flat)](https://packagist.org/packages/railsware/mailtrap-php)

## Prerequisites

To get the most of this official Mailtrap.io PHP SDK:
- [Create a Mailtrap account](https://mailtrap.io/signup)
- [Verify your domain](https://mailtrap.io/sending/domains)

## Installation
You can install the package via [composer](http://getcomposer.org/)

The Mailtrap API Client is not hard coupled to Guzzle, React, Zend, Symfony HTTP or any other library that sends
HTTP messages. Instead, it uses the [PSR-18](https://www.php-fig.org/psr/psr-18/) client abstraction.

This will give you the flexibility to choose what [HTTP client](https://docs.php-http.org/en/latest/clients.html) you want to use.

If you just want to get started quickly you should run one of the following command (depends on which HTTP client you want to use):
```bash
# With symfony http client (recommend)
composer require railsware/mailtrap-php symfony/http-client nyholm/psr7

# Or with guzzle http client
composer require railsware/mailtrap-php guzzlehttp/guzzle php-http/guzzle7-adapter
```

## Framework integration
If you use a framework, install a bridge package for seamless configuration:

* [Symfony](src/Bridge/Symfony)
* [Laravel](src/Bridge/Laravel)

These provide service registration and allow you to inject the client where needed with minimal manual bootstrapping.

## Usage
You should use Composer autoloader in your application to automatically load your dependencies. 

### Minimal usage (Transactional sending)
The quickest way to send a single transactional email with only the required parameters:

```php
<?php

use Mailtrap\Helper\ResponseHelper;
use Mailtrap\MailtrapClient;
use Mailtrap\Mime\MailtrapEmail;
use Symfony\Component\Mime\Address;

require __DIR__ . '/vendor/autoload.php';

$mailtrap = MailtrapClient::initSendingEmails(
    apiKey: getenv('MAILTRAP_API_KEY') // your API key here https://mailtrap.io/api-tokens
);

$email = (new MailtrapEmail())
    ->from(new Address('sender@example.com'))
    ->to(new Address('recipient@example.com'))
    ->subject('Hello from Mailtrap PHP')
    ->text('Plain text body');

$response = $mailtrap->send($email);

// Access response body as array (helper optional)
var_dump(ResponseHelper::toArray($response));
```

### Sandbox vs Production (easy switching)
Mailtrap lets you test safely in the Email Sandbox and then switch to Production (Sending) with one flag.

Example `.env` variables (or export in shell):
```
MAILTRAP_API_KEY=your_api_token # https://mailtrap.io/api-tokens
MAILTRAP_USE_SANDBOX=true       # true/false toggle
MAILTRAP_SANDBOX_ID=123456      # Only needed for sandbox
```

Bootstrap logic:
```php
<?php

use Mailtrap\Helper\ResponseHelper;
use Mailtrap\MailtrapClient;
use Mailtrap\Mime\MailtrapEmail;
use Symfony\Component\Mime\Address;

require __DIR__ . '/vendor/autoload.php';

$apiKey    = getenv('MAILTRAP_API_KEY');
$isSandbox = filter_var(getenv('MAILTRAP_USE_SANDBOX'), FILTER_VALIDATE_BOOL);
$sandboxId = $isSandbox ? getenv('MAILTRAP_SANDBOX_ID') : null; // required only for sandbox

$client = MailtrapClient::initSendingEmails(
    apiKey: $apiKey,
    isSandbox: $isSandbox,
    sandboxId: $sandboxId // null is ignored for production
);

$email = (new MailtrapEmail())
    ->from(new Address($isSandbox ? 'sandbox@example.com' : 'no-reply@your-domain.com'))
    ->to(new Address('recipient@example.com'))
    ->subject($isSandbox ? '[SANDBOX] Demo email' : 'Welcome onboard')
    ->text('This is a minimal body for demonstration purposes.');

$response = $client->send($email);

// Access response body as array (helper optional)
var_dump(ResponseHelper::toArray($response));
```

Bulk stream example (optional) differs only by setting `isBulk: true`:
```php
$bulkClient = MailtrapClient::initSendingEmails(apiKey: $apiKey, isBulk: true);
```

Recommendations:
- Toggle sandbox with `MAILTRAP_USE_SANDBOX`.
- Use separate API tokens for Production and Sandbox.
- Keep initialisation in a single factory object/service so that switching is centralised.

### EU data region
An account registered in Mailtrap's EU data region works only with the EU hosts: its API token is rejected by the global hosts, and a global token is rejected by the EU ones. Pass the region and the SDK picks the EU host of every API:

| API | Global | EU |
|-----|--------|----|
| Transactional sending | `send.api.mailtrap.io` | `send.api.eu.mailtrap.io` |
| Bulk sending | `bulk.api.mailtrap.io` | `bulk.api.eu.mailtrap.io` |
| Sandbox sending | `sandbox.api.mailtrap.io` | `sandbox.api.eu.mailtrap.io` |
| General API (accounts, domains, contacts, sandbox management, inbound...) | `mailtrap.io` | `eu.mailtrap.io` |

```php
<?php

use Mailtrap\Config;
use Mailtrap\MailtrapClient;
use Mailtrap\RegionAwareConfigInterface;

// Sending only
$mailtrap = MailtrapClient::initSendingEmails(apiKey: $apiKey, region: RegionAwareConfigInterface::REGION_EU);
$bulk     = MailtrapClient::initSendingEmails(apiKey: $apiKey, isBulk: true, region: RegionAwareConfigInterface::REGION_EU);
$sandbox  = MailtrapClient::initSendingEmails(apiKey: $apiKey, isSandbox: true, sandboxId: $sandboxId, region: RegionAwareConfigInterface::REGION_EU);

// The whole client: general, sending, bulk sending, sandbox and inbound
$client = new MailtrapClient((new Config($apiKey))->setRegion(RegionAwareConfigInterface::REGION_EU));
$client->general()->accounts()->getList();   // https://eu.mailtrap.io/api/accounts
$client->sending()->emails()->send($email);  // https://send.api.eu.mailtrap.io/api/send
```

The region is `RegionAwareConfigInterface::REGION_GLOBAL` by default. A host set with `Config::setHost()` takes precedence over the region.
A custom config class that implements only `ConfigInterface` (a wrapper around `Config`, for example) stays in the global region: implement `RegionAwareConfigInterface` too.
For Symfony and Laravel, set the EU host in the DSN or `MAILTRAP_HOST`: see the [Symfony](src/Bridge/Symfony/README.md#eu-data-region) and [Laravel](src/Bridge/Laravel/README.md#eu-data-region) bridge docs.

Examples that show the EU client next to the global one: [`sending/all.php`](examples/sending/all.php) (sending and template), [`bulk/bulk.php`](examples/bulk/bulk.php), [`sandbox/send-mail.php`](examples/sandbox/send-mail.php), [`batch/transactional.php`](examples/batch/transactional.php), [`batch/bulk.php`](examples/batch/bulk.php) and, for the general API, [`general/accounts.php`](examples/general/accounts.php). [`config/all.php`](examples/config/all.php) shows the region among the other `Config` options. In any other example, an EU account passes `region: RegionAwareConfigInterface::REGION_EU` to `MailtrapClient::initSendingEmails()`, or calls `->setRegion(RegionAwareConfigInterface::REGION_EU)` on the `Config` it builds. The Symfony examples that send through the Mailer (`symfony/transactional.php`, `symfony/sandbox.php`, `symfony/bulk.php`) take the EU host in `MAILER_DSN` instead, see the [Symfony bridge docs](src/Bridge/Symfony/README.md#eu-data-region).

### Full-featured usage example

```php
<?php

use Mailtrap\Helper\ResponseHelper;
use Mailtrap\MailtrapClient;
use Mailtrap\Mime\MailtrapEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Header\UnstructuredHeader;

require __DIR__ . '/vendor/autoload.php';

// Init Mailtrap client depending on your needs
$mailtrap = MailtrapClient::initSendingEmails(
    apiKey: getenv('MAILTRAP_API_KEY'), # your API token
    isBulk: false,                      # set to true for bulk email sending (false by default)
    isSandbox: false,                   # set to true for sandbox mode       (false by default)
    sandboxId: null                     # required only for sandbox mode     (null by default)
);

$email = (new MailtrapEmail())
    ->from(new Address('example@your-domain-here.com', 'Mailtrap Test'))
    ->replyTo(new Address('reply@your-domain-here.com'))
    ->to(new Address('email@example.com', 'Jon'))
    ->priority(Email::PRIORITY_HIGH)
    ->cc('mailtrapqa@example.com')
    ->addCc('staging@example.com')
    ->bcc('mailtrapdev@example.com')
    ->subject('Best practices of building HTML emails')
    ->text('Hey! Learn the best practices of building HTML emails and play with ready-to-go templates. Mailtrap\'s Guide on How to Build HTML Email is live on our blog')
    ->html(
        '<html>
        <body>
        <p><br>Hey</br>
        Learn the best practices of building HTML emails and play with ready-to-go templates.</p>
        <p><a href="https://mailtrap.io/blog/build-html-email/">Mailtrap\'s Guide on How to Build HTML Email</a> is live on our blog</p>
        <img src="cid:logo">
        </body>
    </html>'
    )
    ->embed(fopen('https://mailtrap.io/wp-content/uploads/2021/04/mailtrap-new-logo.svg', 'r'), 'logo', 'image/svg+xml')
    ->category('Integration Test')
    ->customVariables([
        'user_id' => '45982',
        'batch_id' => 'PSJ-12'
    ])
;

// Custom email headers (optional)
$email->getHeaders()
    ->addTextHeader('X-Message-Source', 'domain.com')
    ->add(new UnstructuredHeader('X-Mailer', 'Mailtrap PHP Client')) // the same as addTextHeader
;

try {
    $response = $mailtrap->send($email);

    var_dump(ResponseHelper::toArray($response)); // body (array)
} catch (Exception $e) {
    echo 'Caught exception: ',  $e->getMessage(), "\n";
}


// OR Template email sending

$email = (new MailtrapEmail())
    ->from(new Address('example@your-domain-here.com', 'Mailtrap Test'))
    ->replyTo(new Address('reply@your-domain-here.com'))
    ->to(new Address('example@gmail.com', 'Jon'))
    ->templateUuid('bfa432fd-0000-0000-0000-8493da283a69')
    ->templateVariables([
        'user_name' => 'Jon Bush',
        'next_step_link' => 'https://mailtrap.io/',
        'get_started_link' => 'https://mailtrap.io/',
        'onboarding_video_link' => 'some_video_link',
        'company' => [
            'name' => 'Best Company',
            'address' => 'Its Address',
        ],
        'products' => [
            [
                'name' => 'Product 1',
                'price' => 100,
            ],
            [
                'name' => 'Product 2',
                'price' => 200,
            ],
        ],
        'isBool' => true,
        'int' => 123
    ])
;

try {
    $response = $mailtrap->send($email);

    var_dump(ResponseHelper::toArray($response)); // body (array)
} catch (Exception $e) {
    echo 'Caught exception: ',  $e->getMessage(), "\n";
}
```

## Supported functionality & Examples

Email API:
- Send an email (Transactional stream) – [`sending/minimal.php`](examples/sending/minimal.php)
- Send an email (Bulk stream) – [`bulk/bulk.php`](examples/bulk/bulk.php)
- Send an email with a Template (Transactional) – [`sending/template.php`](examples/sending/template.php)
- Send an email with a Template (Bulk) – [`bulk/bulk_template.php`](examples/bulk/bulk_template.php)
- Batch send (Transactional) – [`batch/transactional.php`](examples/batch/transactional.php)
- Batch send (Bulk) – [`batch/bulk.php`](examples/batch/bulk.php)
- Batch send with Template (Transactional) – [`batch/transactional_template.php`](examples/batch/transactional_template.php)
- Batch send with Template (Bulk) – [`batch/bulk_template.php`](examples/batch/bulk_template.php)
- Domain management CRUD – [`domains/all.php`](examples/domains/all.php)
- Domain company info – [`domains/company-info.php`](examples/domains/company-info.php)
- Suppressions (create, find & delete) – [`sending/suppressions.php`](examples/sending/suppressions.php)
- Tracking Opt-outs (list, create & delete) – [`sending/tracking-opt-outs.php`](examples/sending/tracking-opt-outs.php)
- Email Logs (list & get by message ID) – [`sending/email-logs.php`](examples/sending/email-logs.php)

Email Sandbox:
- Send an email (Sandbox) – [`sandbox/send-mail.php`](examples/sandbox/send-mail.php)
- Send an email with a Template (Sandbox) – [`sandbox/template.php`](examples/sandbox/template.php)
- Batch send (Sandbox) – [`batch/sandbox.php`](examples/batch/sandbox.php)
- Batch send with Template (Sandbox) – [`batch/sandbox_template.php`](examples/batch/sandbox_template.php)
- Message management CRUD – [`sandbox/messages.php`](examples/sandbox/messages.php)
- Sandbox management CRUD – [`sandbox/sandboxes.php`](examples/sandbox/sandboxes.php)
- Project management CRUD – [`sandbox/projects.php`](examples/sandbox/projects.php)
- Attachments operations – [`sandbox/attachments.php`](examples/sandbox/attachments.php)

Inbound Email API:
- Folder management CRUD – [`inbound/folders.php`](examples/inbound/folders.php)
- Inbox management CRUD – [`inbound/inboxes.php`](examples/inbound/inboxes.php)
- Message management (list / get / reply / reply-all / forward / delete) – [`inbound/messages.php`](examples/inbound/messages.php)
- Thread management (list / search / get / delete) – [`inbound/threads.php`](examples/inbound/threads.php)
- Forward rule management CRUD – [`inbound/forward-rules.php`](examples/inbound/forward-rules.php)

Contact management:
- Contacts CRUD & listing (filter by list, segment, status or email) – [`contacts/all.php`](examples/contacts/all.php)
- Contact lists CRUD – [`contact-lists/all.php`](examples/contact-lists/all.php)
- Contact segments CRUD & listing – [`contact-segments/all.php`](examples/contact-segments/all.php)
- Custom fields CRUD – [`contact-fields/all.php`](examples/contact-fields/all.php)
- Import/Export – (no example yet) ← add in future
- Events – (no example yet) ← add in future

Email marketing:
- Email campaigns CRUD, listing, lifecycle & stats – [`email-campaigns/all.php`](examples/email-campaigns/all.php)
- Email marketing stats (campaigns & automations) – [`marketing-stats/all.php`](examples/marketing-stats/all.php)
- Subscription topics (list & get) – [`subscription-topics/all.php`](examples/subscription-topics/all.php)

General API:
- Templates CRUD, paginated (experimental) – [`templates/templates.php`](examples/templates/templates.php)
- Email templates CRUD – [`templates/all.php`](examples/templates/all.php)
- API tokens CRUD – [`api-tokens/all.php`](examples/api-tokens/all.php)
- Sub-accounts (list, create, delete) – [`sub-accounts/all.php`](examples/sub-accounts/all.php)
- Billing info – [`general/billing.php`](examples/general/billing.php)
- Accounts info – [`general/accounts.php`](examples/general/accounts.php)
- Permissions listing – [`general/permissions.php`](examples/general/permissions.php)
- Users listing – [`general/users.php`](examples/general/users.php)

Framework-specific (quick starts):
- Laravel transactional send – [`laravel/transactional.php`](examples/laravel/transactional.php)
- Laravel sandbox send – [`laravel/sandbox.php`](examples/laravel/sandbox.php)
- Laravel template send – [`laravel/template.php`](examples/laravel/template.php)
- Laravel bulk send – [`laravel/bulk.php`](examples/laravel/bulk.php)
- Symfony transactional send – [`symfony/transactional.php`](examples/symfony/transactional.php)
- Symfony sandbox send – [`symfony/sandbox.php`](examples/symfony/sandbox.php)
- Symfony template send – [`symfony/template.php`](examples/symfony/template.php)
- Symfony bulk send – [`symfony/bulk.php`](examples/symfony/bulk.php)

See the full indexed list at [`examples/README.md`](examples/README.md).

Webhooks:
- Verifying webhook signatures – [`webhooks/verify_signature.php`](examples/webhooks/verify_signature.php)

## Renamed APIs

The Email Sandbox's testing inboxes are now called **sandboxes**, and sending domains are now called **domains**.
The SDK follows these names. The old ones still work: they call the same API endpoints, and each emits an
`E_USER_DEPRECATED` notice the first time it is used. Symfony and Laravel log these notices; plain PHP ignores them.
The old names will be removed in a future major release.

| Old name (deprecated) | New name |
|---|---|
| `MailtrapSandboxClient::inboxes($accountId)` | `MailtrapSandboxClient::sandboxes($accountId)` |
| `Mailtrap\Api\Sandbox\Inbox` | `Mailtrap\Api\Sandbox\Sandbox` |
| `Inbox::getInboxAttributes($inboxId)` | `Sandbox::getSandboxAttributes($sandboxId)` |
| `Mailtrap\DTO\Request\Inbox` | `Mailtrap\DTO\Request\Sandbox` |
| `inboxId:` argument of `MailtrapClient::initSendingEmails()` and of the sandbox `emails()`, `messages()` and `attachments()` | `sandboxId:` |
| `getInboxId()` of the sandbox `Emails`, `Message` and `Attachment` APIs | `getSandboxId()` |
| Symfony DSN option `?inboxId=` | `?sandboxId=` |
| Laravel `services.mailtrap-sdk.inboxId` config key | `services.mailtrap-sdk.sandboxId` (`MAILTRAP_SANDBOX_ID`) |
| `Domain::getSendingDomains()` | `Domain::getDomains()` |
| `Domain::createSendingDomain($domainName)` | `Domain::createDomain($domainName)` |
| `Domain::updateSendingDomain($domainId, $domain)` | `Domain::updateDomain($domainId, $domain)` |
| `Domain::deleteSendingDomain($domainId)` | `Domain::deleteDomain($domainId)` |

Names that mirror an API field keep the old term, for example `inbox_id` in message responses,
`User::getList($inboxIds)`, `PermissionInterface::TYPE_INBOX` and the `sendingDomainIds` stats filters.

## Contributing

Bug reports and pull requests are welcome on [GitHub](https://github.com/railsware/mailtrap-php). This project is intended to be a safe, welcoming space for collaboration, and contributors are expected to adhere to the [code of conduct](CODE_OF_CONDUCT.md).

## License

The package is available as open source under the terms of the [MIT License](https://opensource.org/licenses/MIT).

## Code of Conduct

Everyone interacting in the Mailtrap project's codebases, issue trackers, chat rooms and mailing lists is expected to follow the [code of conduct](CODE_OF_CONDUCT.md).
