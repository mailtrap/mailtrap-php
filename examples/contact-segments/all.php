<?php

declare(strict_types=1);

use Mailtrap\Config;
use Mailtrap\DTO\Request\Contact\CreateContactSegment;
use Mailtrap\DTO\Request\Contact\UpdateContactSegment;
use Mailtrap\Helper\ResponseHelper;
use Mailtrap\MailtrapGeneralClient;

require __DIR__ . '/../../vendor/autoload.php';

$accountId = (int) $_ENV['MAILTRAP_ACCOUNT_ID'];
$config = new Config($_ENV['MAILTRAP_API_KEY']); // your API token from https://mailtrap.io/api-tokens
$contacts = (new MailtrapGeneralClient($config))->contacts($accountId);

/**
 * Get a page of contact segments, oldest first, without contact counts.
 * Optional: $perPage (max 100, default 50) and $token (page number).
 *
 * The response is wrapped in `{ data: [...], pagination }`.
 *
 * GET https://mailtrap.io/api/accounts/{account_id}/contacts/segments
 */
try {
    $segments = ResponseHelper::toArray($contacts->getAllContactSegments(perPage: 50));

    var_dump($segments);

    // pass `pagination.next_token` with the same $perPage to get the next page
    $nextToken = $segments['pagination']['next_token'] ?? null;
    if ($nextToken !== null) {
        var_dump(ResponseHelper::toArray($contacts->getAllContactSegments(perPage: 50, token: $nextToken)));
    }
} catch (Exception $e) {
    echo 'Caught exception: ', $e->getMessage(), PHP_EOL;
}

/**
 * Create a contact segment (wrapped in `data`). The conditions are a list of groups, each a list
 * of conditions with `name`, `operator` and `value`: a contact matches when it matches every
 * condition of at least one group. The Contact Segments section of the API docs lists the names,
 * operators and values. Leave the conditions out to create a segment without them.
 *
 * POST https://mailtrap.io/api/accounts/{account_id}/contacts/segments
 */
try {
    $response = $contacts->createContactSegment(
        new CreateContactSegment(
            name: 'Acme customers',
            conditions: [
                [
                    ['name' => 'email', 'operator' => 'ends_with', 'value' => '@acme.com'],
                ],
            ]
        )
    );
    $segmentId = ResponseHelper::toArray($response)['data']['id'];

    var_dump(ResponseHelper::toArray($response));
} catch (Exception $e) {
    // an invalid name or condition gets a 422 that says what is wrong, and nothing is saved
    echo 'Caught exception: ', $e->getMessage(), PHP_EOL;

    exit(1);
}

/**
 * Get a contact segment by ID (wrapped in `data`), with its contact counts in `stats`:
 * `contacts_count` (unsubscribed contacts included) and `subscribed_contacts_count`.
 * To get the contacts themselves, pass the segment ID to $contacts->getAllContacts(segmentId: ...).
 *
 * GET https://mailtrap.io/api/accounts/{account_id}/contacts/segments/{segment_id}
 */
try {
    $response = $contacts->getContactSegment($segmentId);

    var_dump(ResponseHelper::toArray($response)['data']['stats']);
} catch (Exception $e) {
    echo 'Caught exception: ', $e->getMessage(), PHP_EOL;
}

/**
 * Update only the name of a contact segment. A field left null is not sent, so the conditions
 * stay as they are.
 *
 * PATCH https://mailtrap.io/api/accounts/{account_id}/contacts/segments/{segment_id}
 */
try {
    $response = $contacts->updateContactSegment($segmentId, new UpdateContactSegment(name: 'Acme customers (all)'));

    var_dump(ResponseHelper::toArray($response));
} catch (Exception $e) {
    echo 'Caught exception: ', $e->getMessage(), PHP_EOL;
}

/**
 * Remove all conditions of a contact segment: `[]` clears them.
 *
 * PATCH https://mailtrap.io/api/accounts/{account_id}/contacts/segments/{segment_id}
 */
try {
    $response = $contacts->updateContactSegment($segmentId, new UpdateContactSegment(conditions: []));

    var_dump(ResponseHelper::toArray($response));
} catch (Exception $e) {
    echo 'Caught exception: ', $e->getMessage(), PHP_EOL;
}

/**
 * Delete a contact segment. Returns `204 No Content`. A segment can't be deleted while a campaign
 * that uses it is scheduled, under review, queued or sending: that gets a 422.
 *
 * DELETE https://mailtrap.io/api/accounts/{account_id}/contacts/segments/{segment_id}
 */
try {
    $response = $contacts->deleteContactSegment($segmentId);

    // print the response status code
    var_dump($response->getStatusCode());
} catch (Exception $e) {
    echo 'Caught exception: ', $e->getMessage(), PHP_EOL;
}
