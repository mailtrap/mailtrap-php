<?php

namespace Mailtrap\Tests\Api\General;

use Mailtrap\Api\AbstractApi;
use Mailtrap\Api\General\Contact;
use Mailtrap\Config;
use Mailtrap\ConfigInterface;
use Mailtrap\DTO\Request\Contact\CreateContact;
use Mailtrap\DTO\Request\Contact\CreateContactEvent;
use Mailtrap\DTO\Request\Contact\CreateContactSegment;
use Mailtrap\DTO\Request\Contact\ContactExportFilter;
use Mailtrap\DTO\Request\Contact\ContactSubscriptionTopic;
use Mailtrap\DTO\Request\Contact\UpdateContact;
use Mailtrap\DTO\Request\Contact\UpdateContactSegment;
use Mailtrap\DTO\Request\Contact\ImportContact;
use Mailtrap\Exception\HttpClientException;
use Mailtrap\Exception\HttpServerException;
use Mailtrap\Exception\InvalidArgumentException;
use Mailtrap\Exception\RuntimeException;
use Mailtrap\Tests\MailtrapTestCase;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Mailtrap\Helper\ResponseHelper;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;

/**
 * @covers Contact
 *
 * Class ContactTest
 */
class ContactTest extends MailtrapTestCase
{
    private const FAKE_SUBSCRIPTION_TOPIC_ID = 17;
    private const FAKE_DOMAIN_ID = 3938;
    private const FAKE_SEGMENT_ID = 12;
    private const FAKE_CONTACTS_NEXT_TOKEN = 'WzE3NDI5MDY5OTkxMjMsIjAxOGRkNWUzLWY2ZDItN2MwMC04ZjliLTAwMDAwMDAwMDAwMiJd';

    /**
     * @var Contact|null
     */
    private ?Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();

        $this->contact = $this->getMockBuilder(Contact::class)
            ->onlyMethods(['httpGet', 'httpPost', 'httpPatch', 'httpDelete'])
            ->setConstructorArgs([$this->getConfigMock(), self::FAKE_ACCOUNT_ID])
            ->getMock();
    }

    protected function tearDown(): void
    {
        $this->contact = null;

        parent::tearDown();
    }

    public function testGetAllContactLists(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists')
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactLists())));

        $response = $this->contact->getAllContactLists();
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertCount(2, $responseData);
        $this->assertArrayHasKey('id', $responseData[0]);
    }

    public function testGetAllContactListsWithSearch(): void
    {
        $search = 'news';

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists',
                ['search' => $search]
            )
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactLists())));

        $response = $this->contact->getAllContactLists($search);
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertCount(2, $responseData);
        $this->assertArrayHasKey('id', $responseData[0]);
    }

    public function testGetContactList(): void
    {
        $contactListId = 1;

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists/' . $contactListId)
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactLists()[0])));

        $response = $this->contact->getContactList($contactListId);
        $responseData = ResponseHelper::toArray($response);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($contactListId, $responseData['id']);
    }

    public function testGetContactListNotFound(): void
    {
        $contactListId = 999; // Non-existent ID for testing

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists/' . $contactListId)
            ->willReturn(
                new Response(404, ['Content-Type' => 'application/json'], json_encode(['error' => 'Not Found']))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Not Found.');

        $this->contact->getContactList($contactListId);
    }

    public function testCreateContactList(): void
    {
        $contactListName = 'List 1';

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists',
                [],
                ['name' => $contactListName]
            )
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactLists()[0])));

        $response = $this->contact->createContactList($contactListName);
        $responseData = ResponseHelper::toArray($response);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($contactListName, $responseData['name']);
    }

    public function testCreateContactListRateLimitExceeded(): void
    {
        $contactListName = 'List 1';

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists',
                [],
                ['name' => $contactListName]
            )
            ->willReturn(
                new Response(429, ['Content-Type' => 'application/json'], json_encode(['errors' => 'Rate limit exceeded']))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Rate limit exceeded.');

        $this->contact->createContactList($contactListName);
    }

    public function testUpdateContactList(): void
    {
        $contactListId = 2;
        $newContactListName = 'List 2';

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists/' . $contactListId,
                [],
                ['name' => $newContactListName]
            )
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactLists()[1])));

        $response = $this->contact->updateContactList($contactListId, $newContactListName);
        $responseData = ResponseHelper::toArray($response);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($newContactListName, $responseData['name']);
    }

    public function testDeleteContactList(): void
    {
        $contactListId = 1;

        $this->contact->expects($this->once())
            ->method('httpDelete')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/lists/' . $contactListId)
            ->willReturn(new Response(204));

        $response = $this->contact->deleteContactList($contactListId);

        $this->assertEquals(204, $response->getStatusCode());
    }

    public function testGetContactSegments(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments', [])
            ->willReturn(
                new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    json_encode([
                        'data' => [
                            $this->getExpectedContactSegment(),
                            $this->getExpectedContactSegment(id: 13, name: 'Spring sale audience', conditions: []),
                        ],
                        'pagination' => $this->getExpectedContactSegmentsPagination(),
                    ])
                )
            );

        $response = $this->contact->getContactSegments();
        $responseData = ResponseHelper::toArray($response);

        $this->assertCount(2, $responseData['data']);
        $this->assertSame(self::FAKE_SEGMENT_ID, $responseData['data'][0]['id']);
        $this->assertSame($this->getContactSegmentConditions(), $responseData['data'][0]['conditions']);
        $this->assertSame('2026-11-20T10:15:30.123Z', $responseData['data'][0]['created_at']);
        // the list has no contact counts
        $this->assertArrayNotHasKey('stats', $responseData['data'][0]);
        $this->assertSame([], $responseData['data'][1]['conditions']);
        $this->assertSame(1, $responseData['pagination']['token']);
        $this->assertSame(2, $responseData['pagination']['next_token']);
    }

    public function testGetContactSegmentsWithPagination(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments',
                ['per_page' => 20, 'token' => 2]
            )
            ->willReturn(
                new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    json_encode([
                        'data' => [$this->getExpectedContactSegment()],
                        'pagination' => $this->getExpectedContactSegmentsPagination(),
                    ])
                )
            );

        $response = $this->contact->getContactSegments(perPage: 20, token: 2);
        $responseData = ResponseHelper::toArray($response);

        $this->assertCount(1, $responseData['data']);
    }

    public function testGetAllContactSegmentsWalksEveryPage(): void
    {
        $path = AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments';
        // expected query, segment on the page, next_token
        $pages = [
            [['per_page' => 20], 12, 2],
            [['per_page' => 20, 'token' => 2], 13, 3],
            [['per_page' => 20, 'token' => 3], 14, null],
        ];

        $this->contact->expects($this->exactly(3))
            ->method('httpGet')
            ->willReturnCallback(function (string $calledPath, array $parameters) use ($path, &$pages): Response {
                [$expectedParameters, $segmentId, $nextToken] = array_shift($pages);
                $this->assertSame($path, $calledPath);
                $this->assertSame($expectedParameters, $parameters);

                return new Response(200, ['Content-Type' => 'application/json'], json_encode([
                    'data' => [$this->getExpectedContactSegment(id: $segmentId)],
                    'pagination' => ['next_token' => $nextToken],
                ]));
            });

        $segments = iterator_to_array($this->contact->getAllContactSegments(perPage: 20));

        $this->assertSame([12, 13, 14], array_column($segments, 'id'));
    }

    public function testGetContactSegment(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments/' . self::FAKE_SEGMENT_ID
            )
            ->willReturn(
                new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    json_encode([
                        'data' => $this->getExpectedContactSegment() + [
                            'stats' => ['contacts_count' => 340, 'subscribed_contacts_count' => 310],
                        ],
                    ])
                )
            );

        $response = $this->contact->getContactSegment(self::FAKE_SEGMENT_ID);
        $responseData = ResponseHelper::toArray($response)['data'];

        $this->assertSame(self::FAKE_SEGMENT_ID, $responseData['id']);
        $this->assertSame('Engaged Acme customers', $responseData['name']);
        $this->assertSame(['contacts_count' => 340, 'subscribed_contacts_count' => 310], $responseData['stats']);
    }

    public function testGetContactSegmentNotFound(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments/999')
            ->willReturn(
                new Response(404, ['Content-Type' => 'application/json'], json_encode(['error' => 'Not Found']))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionCode(404);
        $this->expectExceptionMessage('The requested entity has not been found. Errors: Not Found.');

        $this->contact->getContactSegment(999);
    }

    public function testCreateContactSegment(): void
    {
        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments',
                [],
                // the body is flat: no `segment` wrapper key
                [
                    'name' => 'Engaged Acme customers',
                    'conditions' => $this->getContactSegmentConditions(),
                ]
            )
            ->willReturn(
                new Response(
                    201,
                    ['Content-Type' => 'application/json'],
                    json_encode(['data' => $this->getExpectedContactSegment()])
                )
            );

        $response = $this->contact->createContactSegment(
            new CreateContactSegment(
                name: 'Engaged Acme customers',
                conditions: $this->getContactSegmentConditions()
            )
        );
        $responseData = ResponseHelper::toArray($response);

        $this->assertEquals(201, $response->getStatusCode());
        $this->assertSame(self::FAKE_SEGMENT_ID, $responseData['data']['id']);
    }

    public function testCreateContactSegmentWithoutConditions(): void
    {
        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments',
                [],
                ['name' => 'Spring sale audience']
            )
            ->willReturn(
                new Response(
                    201,
                    ['Content-Type' => 'application/json'],
                    json_encode(['data' => $this->getExpectedContactSegment(name: 'Spring sale audience', conditions: [])])
                )
            );

        $response = $this->contact->createContactSegment(CreateContactSegment::init('Spring sale audience'));

        $this->assertEquals(201, $response->getStatusCode());
    }

    public function testCreateContactSegmentSendsConditionsAsGiven(): void
    {
        $request = $this->sendThroughHttpClient(
            fn (Contact $contact) => $contact->createContactSegment(
                new CreateContactSegment(
                    name: 'Engaged Acme customers',
                    conditions: $this->getContactSegmentConditions()
                )
            )
        );

        $this->assertSame('POST', $request->getMethod());
        $this->assertSame(
            'https://' . AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments',
            (string) $request->getUri()
        );
        // nested values, `null` included, go out as they are
        $this->assertSame(
            ['name' => 'Engaged Acme customers', 'conditions' => $this->getContactSegmentConditions()],
            json_decode((string) $request->getBody(), true)
        );
    }

    public function testCreateContactSegmentSendsListsWithKeyGapsAsLists(): void
    {
        $request = $this->sendThroughHttpClient(
            fn (Contact $contact) => $contact->createContactSegment(
                new CreateContactSegment(name: 'Gaps', conditions: $this->getContactSegmentConditionsWithKeyGaps())
            )
        );

        $this->assertSame(
            '{"name":"Gaps","conditions":' . $this->getContactSegmentConditionsWithKeyGapsJson() . '}',
            (string) $request->getBody()
        );
    }

    public function testCreateContactSegmentLeavesConditionsWithoutGroupsAsGiven(): void
    {
        // a condition has string keys, so a list of conditions without groups goes out unchanged,
        // and the API's error still says that the group level is missing
        $request = $this->sendThroughHttpClient(
            fn (Contact $contact) => $contact->createContactSegment(
                new CreateContactSegment(
                    name: 'No groups',
                    conditions: [['name' => 'email', 'operator' => 'ends_with', 'value' => '@acme.com']]
                )
            )
        );

        $this->assertSame(
            '{"name":"No groups","conditions":[{"name":"email","operator":"ends_with","value":"@acme.com"}]}',
            (string) $request->getBody()
        );
    }

    public function testCreateContactSegmentWithInvalidConditions(): void
    {
        $this->contact->expects($this->once())
            ->method('httpPost')
            ->willReturn(
                new Response(
                    422,
                    ['Content-Type' => 'application/json'],
                    json_encode([
                        'errors' => [
                            'name' => ['has already been taken'],
                            'conditions' => ['group 1, condition 2: operator is not allowed for this field'],
                        ],
                    ])
                )
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionCode(422);
        $this->expectExceptionMessage(
            'Errors: name -> has already been taken. '
            . 'conditions -> group 1, condition 2: operator is not allowed for this field.'
        );

        $this->contact->createContactSegment(
            new CreateContactSegment(
                name: 'Engaged Acme customers',
                conditions: [[['name' => 'email', 'operator' => 'within_last_day', 'value' => 30]]]
            )
        );
    }

    public function testUpdateContactSegment(): void
    {
        $conditions = [[['name' => 'list_ids', 'operator' => 'equal', 'value' => [3229]]]];

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments/' . self::FAKE_SEGMENT_ID,
                [],
                ['name' => 'Acme customers', 'conditions' => $conditions]
            )
            ->willReturn(
                new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    json_encode(['data' => $this->getExpectedContactSegment(name: 'Acme customers', conditions: $conditions)])
                )
            );

        $response = $this->contact->updateContactSegment(
            self::FAKE_SEGMENT_ID,
            new UpdateContactSegment(name: 'Acme customers', conditions: $conditions)
        );
        $responseData = ResponseHelper::toArray($response);

        $this->assertSame('Acme customers', $responseData['data']['name']);
        $this->assertSame($conditions, $responseData['data']['conditions']);
    }

    public function testUpdateContactSegmentWithNameOnlyLeavesConditionsOut(): void
    {
        // a key left out keeps its value; `"conditions": null` would get a 422
        $request = $this->sendThroughHttpClient(
            fn (Contact $contact) => $contact->updateContactSegment(
                self::FAKE_SEGMENT_ID,
                new UpdateContactSegment(name: 'Acme customers')
            )
        );

        $this->assertSame('PATCH', $request->getMethod());
        $this->assertSame(
            'https://' . AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID
            . '/contacts/segments/' . self::FAKE_SEGMENT_ID,
            (string) $request->getUri()
        );
        $this->assertSame('{"name":"Acme customers"}', (string) $request->getBody());
    }

    public function testUpdateContactSegmentWithEmptyConditionsSendsEmptyList(): void
    {
        // `[]` removes all conditions, so it must go out as an empty list
        $request = $this->sendThroughHttpClient(
            fn (Contact $contact) => $contact->updateContactSegment(
                self::FAKE_SEGMENT_ID,
                new UpdateContactSegment(conditions: [])
            )
        );

        $this->assertSame('PATCH', $request->getMethod());
        $this->assertSame('{"conditions":[]}', (string) $request->getBody());
    }

    public function testUpdateContactSegmentSendsListsWithKeyGapsAsLists(): void
    {
        $request = $this->sendThroughHttpClient(
            fn (Contact $contact) => $contact->updateContactSegment(
                self::FAKE_SEGMENT_ID,
                new UpdateContactSegment(conditions: $this->getContactSegmentConditionsWithKeyGaps())
            )
        );

        $this->assertSame(
            '{"conditions":' . $this->getContactSegmentConditionsWithKeyGapsJson() . '}',
            (string) $request->getBody()
        );
    }

    public function testUpdateContactSegmentRejectsEmptyPayload(): void
    {
        $this->contact->expects($this->never())->method('httpPatch');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('At least one attribute must be provided to update a contact segment.');

        $this->contact->updateContactSegment(self::FAKE_SEGMENT_ID, new UpdateContactSegment());
    }

    public function testDeleteContactSegment(): void
    {
        $this->contact->expects($this->once())
            ->method('httpDelete')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments/' . self::FAKE_SEGMENT_ID
            )
            ->willReturn(new Response(204));

        $response = $this->contact->deleteContactSegment(self::FAKE_SEGMENT_ID);

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEmpty($response->getBody()->__toString());
    }

    public function testDeleteContactSegmentUsedByOngoingCampaign(): void
    {
        $this->contact->expects($this->once())
            ->method('httpDelete')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments/' . self::FAKE_SEGMENT_ID
            )
            ->willReturn(
                new Response(
                    422,
                    ['Content-Type' => 'application/json'],
                    json_encode([
                        'errors' => ['base' => ['There must be no ongoing email campaigns using this contact segment.']],
                    ])
                )
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionCode(422);
        $this->expectExceptionMessage(
            'Errors: base -> There must be no ongoing email campaigns using this contact segment.'
        );

        $this->contact->deleteContactSegment(self::FAKE_SEGMENT_ID);
    }

    public function testGetContacts(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts', [])
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactsPage()))
            );

        $response = $this->contact->getContacts();
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertCount(2, $responseData['data']);
        $this->assertSame('john.smith@example.com', $responseData['data'][0]['email']);
        $this->assertSame('subscribed', $responseData['data'][0]['status']);
        $this->assertSame([1, 2], $responseData['data'][0]['list_ids']);
        $this->assertSame(1742820600230, $responseData['data'][0]['created_at']);
        $this->assertSame('unsubscribed', $responseData['data'][1]['status']);
        // the cursor is an opaque string, not a page number
        $this->assertNull($responseData['pagination']['token']);
        $this->assertNull($responseData['pagination']['prev_token']);
        $this->assertSame(self::FAKE_CONTACTS_NEXT_TOKEN, $responseData['pagination']['next_token']);
    }

    public function testGetContactsWithAllFilters(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts',
                [
                    'list_id' => 3229,
                    'segment_id' => 12,
                    'status' => 'subscribed',
                    'email' => 'john@',
                    'per_page' => 50,
                    'token' => self::FAKE_CONTACTS_NEXT_TOKEN,
                ]
            )
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactsPage(null)))
            );

        $response = $this->contact->getContacts(
            listId: 3229,
            segmentId: 12,
            status: 'subscribed',
            email: 'john@',
            perPage: 50,
            token: self::FAKE_CONTACTS_NEXT_TOKEN
        );
        $responseData = ResponseHelper::toArray($response);

        $this->assertNull($responseData['pagination']['next_token']);
    }

    public function testGetContactsSendsOnlyGivenFilters(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts',
                ['segment_id' => 12, 'status' => 'unsubscribed']
            )
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactsPage()))
            );

        $response = $this->contact->getContacts(segmentId: 12, status: 'unsubscribed');

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testGetContactsWithUnknownSegment(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts',
                ['segment_id' => 999]
            )
            ->willReturn(
                new Response(
                    422,
                    ['Content-Type' => 'application/json'],
                    json_encode(['errors' => ['segment_id' => ['not found']]])
                )
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionCode(422);
        $this->expectExceptionMessage('Errors: segment_id -> not found.');

        $this->contact->getContacts(segmentId: 999);
    }

    public function testGetAllContactsWalksEveryPage(): void
    {
        $path = AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts';
        $filters = ['list_id' => 3, 'segment_id' => 12, 'status' => 'subscribed', 'email' => 'acme', 'per_page' => 50];
        // expected query, contact on the page, next_token
        $pages = [
            [$filters, 'first@example.com', 'cursor-2'],
            [$filters + ['token' => 'cursor-2'], 'second@example.com', 'cursor-3'],
            [$filters + ['token' => 'cursor-3'], 'third@example.com', null],
        ];

        $this->contact->expects($this->exactly(3))
            ->method('httpGet')
            ->willReturnCallback(function (string $calledPath, array $parameters) use ($path, &$pages): Response {
                [$expectedParameters, $email, $nextToken] = array_shift($pages);
                $this->assertSame($path, $calledPath);
                $this->assertSame($expectedParameters, $parameters);

                return new Response(200, ['Content-Type' => 'application/json'], json_encode([
                    'data' => [['email' => $email]],
                    'pagination' => ['next_token' => $nextToken],
                ]));
            });

        $contacts = iterator_to_array(
            $this->contact->getAllContacts(listId: 3, segmentId: 12, status: 'subscribed', email: 'acme', perPage: 50)
        );

        $this->assertSame(
            ['first@example.com', 'second@example.com', 'third@example.com'],
            array_column($contacts, 'email')
        );
    }

    public function testGetAllContactsSendsNothingUntilTheLoopStarts(): void
    {
        $this->contact->expects($this->never())->method('httpGet');

        $this->contact->getAllContacts(status: 'subscribed');
    }

    public function testGetAllContactsFetchesTheNextPageOnlyWhenTheLoopReachesIt(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->willReturn(
                // the page has a next_token, but the loop stops before it is used
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactsPage()))
            );

        $emails = [];
        foreach ($this->contact->getAllContacts() as $contact) {
            $emails[] = $contact['email'];
            if (count($emails) === 2) {
                break;
            }
        }

        $this->assertSame(['john.smith@example.com', 'jane.doe@example.com'], $emails);
    }

    public function testGetAllContactsThrowsOnAFailedPageWithThrowOnErrorOff(): void
    {
        $config = $this->getMockBuilder(ConfigInterface::class)
            ->onlyMethods(['getHttpClientBuilder', 'getApiToken', 'getHost', 'isResponseThrowOnError'])
            ->getMock();
        $config->method('getHttpClientBuilder')->willReturn($this->getHttpClientBuilderMock());
        $config->method('isResponseThrowOnError')->willReturn(false);

        $contact = $this->getMockBuilder(Contact::class)
            ->onlyMethods(['httpGet'])
            ->setConstructorArgs([$config, self::FAKE_ACCOUNT_ID])
            ->getMock();

        $responses = [
            new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactsPage())),
            new Response(429, ['Content-Type' => 'application/json'], json_encode(['errors' => 'Rate limit exceeded'])),
        ];
        $contact->expects($this->exactly(2))
            ->method('httpGet')
            ->willReturnCallback(function () use (&$responses): Response {
                return array_shift($responses);
            });

        $emails = [];
        try {
            foreach ($contact->getAllContacts() as $item) {
                $emails[] = $item['email'];
            }
            $this->fail('A failed page must throw');
        } catch (HttpClientException $e) {
            $this->assertSame(429, $e->getCode());
        }

        // the first page's contacts came through before the second page failed
        $this->assertSame(['john.smith@example.com', 'jane.doe@example.com'], $emails);
    }

    public function testGetContactById(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . $contactId)
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactData()))
            );

        $response = $this->contact->getContactById($contactId);
        $responseData = ResponseHelper::toArray($response)['data'];

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('email', $responseData);
        $this->assertEquals('test@example.com', $responseData['email']);
        $this->assertEquals(
            [
                [
                    'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    'domain_id' => self::FAKE_DOMAIN_ID,
                    'status' => ContactSubscriptionTopic::STATUS_SUBSCRIBED,
                ],
                [
                    'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    'domain_id' => 3939,
                    'status' => ContactSubscriptionTopic::STATUS_UNSUBSCRIBED,
                ],
            ],
            $responseData['subscription_topics']
        );
    }

    public function testGetContactWithUnreadableSubscriptionTopics(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';
        $contactData = $this->getExpectedContactData();
        // null when the topic statuses can't be read: retry rather than take them as subscribed
        $contactData['data']['subscription_topics'] = null;

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . $contactId)
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($contactData)));

        $responseData = ResponseHelper::toArray($this->contact->getContactById($contactId))['data'];

        $this->assertArrayHasKey('subscription_topics', $responseData);
        $this->assertNull($responseData['subscription_topics']);
    }

    public function testGetContactForAccountWithoutSubscriptionTopics(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';
        $contactData = $this->getExpectedContactData();
        unset($contactData['data']['subscription_topics']);

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . $contactId)
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($contactData)));

        $responseData = ResponseHelper::toArray($this->contact->getContactById($contactId))['data'];

        $this->assertEquals('test@example.com', $responseData['email']);
        $this->assertArrayNotHasKey('subscription_topics', $responseData);
    }

    public function testGetContactByEmail(): void
    {
        $contactEmail = 'test@example.com';

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactEmail))
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactData()))
            );

        $response = $this->contact->getContactByEmail($contactEmail);
        $responseData = ResponseHelper::toArray($response)['data'];

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('email', $responseData);
        $this->assertEquals($contactEmail, $responseData['email']);
    }

    public function testCreateContact(): void
    {
        $fakeEmail = 'test@example.com';
        $contactDTO = new CreateContact('test@example.com', ['first_name' => 'John'], [1, 2]);

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts',
                [],
                ['contact' => $contactDTO->toArray()]
            )
            ->willReturn(
                new Response(201, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactData()))
            );

        $response = $this->contact->createContact($contactDTO);
        $responseData = ResponseHelper::toArray($response)['data'];

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('email', $responseData);
        $this->assertEquals($fakeEmail, $responseData['email']);
    }

    public function testCreateContactWithSubscriptionTopics(): void
    {
        $contactDTO = CreateContact::init(
            'test@example.com',
            ['first_name' => 'John'],
            [1, 2],
            [
                ContactSubscriptionTopic::init(
                    self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    self::FAKE_DOMAIN_ID,
                    ContactSubscriptionTopic::STATUS_UNSUBSCRIBED
                ),
            ]
        );

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts',
                [],
                [
                    'contact' => [
                        'email' => 'test@example.com',
                        'fields' => ['first_name' => 'John'],
                        'list_ids' => [1, 2],
                        'subscription_topics' => [
                            [
                                'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                                'domain_id' => self::FAKE_DOMAIN_ID,
                                'status' => 'unsubscribed',
                            ],
                        ],
                    ],
                ]
            )
            ->willReturn(
                new Response(201, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactData()))
            );

        $responseData = ResponseHelper::toArray($this->contact->createContact($contactDTO))['data'];

        $this->assertCount(2, $responseData['subscription_topics']);
    }

    public function testCreateContactExcludesUnsetSubscriptionTopics(): void
    {
        $payload = (new CreateContact('test@example.com', ['first_name' => 'John'], [1, 2]))->toArray();

        $this->assertArrayNotHasKey('subscription_topics', $payload);
    }

    public function testCreateContactSendsSubscriptionTopicsAsList(): void
    {
        $subscriptionTopic = new ContactSubscriptionTopic(
            self::FAKE_SUBSCRIPTION_TOPIC_ID,
            self::FAKE_DOMAIN_ID,
            ContactSubscriptionTopic::STATUS_SUBSCRIBED
        );

        // keyed entries would otherwise encode as a JSON object, which the API ignores
        $payload = (new CreateContact(
            email: 'test@example.com',
            subscriptionTopics: ['newsletter' => $subscriptionTopic]
        ))->toArray();

        $this->assertSame(
            '[{"subscription_topic_id":17,"domain_id":3938,"status":"subscribed"}]',
            json_encode($payload['subscription_topics'])
        );
    }

    public function testCreateContactRejectsInvalidSubscriptionTopic(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Each subscription topic must be an instance of ContactSubscriptionTopic.');

        (new CreateContact(
            email: 'test@example.com',
            subscriptionTopics: [['subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID]]
        ))->toArray();
    }

    public function testCreateContactWithSubscriptionTopicsFailsForAccountWithoutTopics(): void
    {
        $contactDTO = new CreateContact(
            email: 'test@example.com',
            subscriptionTopics: [
                new ContactSubscriptionTopic(
                    self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    self::FAKE_DOMAIN_ID,
                    ContactSubscriptionTopic::STATUS_SUBSCRIBED
                ),
            ]
        );

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->willReturn(
                new Response(
                    422,
                    ['Content-Type' => 'application/json'],
                    json_encode(['errors' => ['subscription_topics' => ['are not available for this account']]])
                )
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: subscription_topics -> are not available for this account.');

        $this->contact->createContact($contactDTO);
    }

    public function testCreateContactReportsUnsavedSubscriptionTopics(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';
        $message = 'The contact was saved, but its subscription topic preferences were not. '
            . 'Send them again in an update of contact ' . $contactId . '.';

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->willReturn(new Response(503, ['Content-Type' => 'application/json'], json_encode(['errors' => $message])));

        $this->expectException(HttpServerException::class);
        $this->expectExceptionCode(503);
        $this->expectExceptionMessage(
            'Server error. HTTP response code ("503") received from the API server. Errors: ' . $message
        );

        $this->contact->createContact(new CreateContact(
            email: 'test@example.com',
            subscriptionTopics: [
                new ContactSubscriptionTopic(
                    self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    self::FAKE_DOMAIN_ID,
                    ContactSubscriptionTopic::STATUS_UNSUBSCRIBED
                ),
            ]
        ));
    }

    public function testUpdateContactById(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';
        $contactDTO = new UpdateContact('test@example.com', ['last_name' => 'Smith'], [3], [1, 2], true);

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . $contactId,
                [],
                ['contact' => $contactDTO->toArray()]
            )
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedUpdateContactData()))
            );

        $response = $this->contact->updateContactById($contactId, $contactDTO);
        $responseResult = ResponseHelper::toArray($response);
        $responseData = $responseResult['data'];

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('data', $responseResult);
        $this->assertArrayHasKey('action', $responseResult);
        $this->assertEquals('updated', $responseResult['action']);

        $this->assertEquals($contactId, $responseData['id']);
        $this->assertEquals('Smith', $responseData['fields']['last_name']);
        $this->assertEquals([3], $responseData['list_ids']);
    }

    public function testUpdateContactByEmail(): void
    {
        $contactEmail = 'test@example.com';
        $contactDTO = new UpdateContact('test@example.com', ['last_name' => 'Smith'], [3], [1, 2], true);

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactEmail),
                [],
                ['contact' => $contactDTO->toArray()]
            )
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedUpdateContactData()))
            );

        $response = $this->contact->updateContactByEmail($contactEmail, $contactDTO);
        $responseData = ResponseHelper::toArray($response)['data'];

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals($contactEmail, $responseData['email']);
    }

    public function testUpdateContactExcludesNullUnsubscribed(): void
    {
        $contactEmail = 'test@example.com';
        $contactDTO = new UpdateContact($contactEmail, ['last_name' => 'Smith'], [3], [1, 2]);

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactEmail),
                [],
                $this->callback(function (array $payload) {
                    $this->assertArrayHasKey('contact', $payload);
                    $this->assertArrayNotHasKey('unsubscribed', $payload['contact']);
                    return true;
                })
            )
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedUpdateContactData()))
            );

        $response = $this->contact->updateContactByEmail($contactEmail, $contactDTO);
        $responseData = ResponseHelper::toArray($response)['data'];

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals('unsubscribed', $responseData['status']);
    }

    public function testUpdateContactExcludesUnsetSubscriptionTopics(): void
    {
        $payload = (new UpdateContact('test@example.com', ['last_name' => 'Smith'], [3], [1, 2], true))->toArray();

        $this->assertArrayNotHasKey('subscription_topics', $payload);
    }

    public function testUpdateContactWithSubscriptionTopicsOnly(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';
        // the topic and domain pairs left out keep their status
        $contactDTO = UpdateContact::init(
            email: 'test@example.com',
            subscriptionTopics: [
                ContactSubscriptionTopic::init(
                    self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    self::FAKE_DOMAIN_ID,
                    ContactSubscriptionTopic::STATUS_SUBSCRIBED
                ),
            ]
        );

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . $contactId,
                [],
                [
                    'contact' => [
                        'email' => 'test@example.com',
                        'fields' => [],
                        'list_ids_included' => [],
                        'list_ids_excluded' => [],
                        'subscription_topics' => [
                            [
                                'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                                'domain_id' => self::FAKE_DOMAIN_ID,
                                'status' => 'subscribed',
                            ],
                        ],
                    ],
                ]
            )
            ->willReturn(
                new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedUpdateContactData()))
            );

        $responseData = ResponseHelper::toArray($this->contact->updateContactById($contactId, $contactDTO))['data'];

        $this->assertEquals(
            [
                [
                    'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    'domain_id' => self::FAKE_DOMAIN_ID,
                    'status' => ContactSubscriptionTopic::STATUS_SUBSCRIBED,
                ],
            ],
            $responseData['subscription_topics']
        );
    }

    public function testUpdateContactReportsUnsavedSubscriptionTopics(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';
        $message = 'The contact was saved, but its subscription topic preferences were not. '
            . 'Send them again in an update of contact ' . $contactId . '.';

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->willReturn(new Response(503, ['Content-Type' => 'application/json'], json_encode(['errors' => $message])));

        $this->expectException(HttpServerException::class);
        $this->expectExceptionMessage('Errors: ' . $message);

        $this->contact->updateContactById($contactId, new UpdateContact(
            email: 'test@example.com',
            subscriptionTopics: [
                new ContactSubscriptionTopic(
                    self::FAKE_SUBSCRIPTION_TOPIC_ID,
                    self::FAKE_DOMAIN_ID,
                    ContactSubscriptionTopic::STATUS_UNSUBSCRIBED
                ),
            ]
        ));
    }

    public function testDeleteContactById(): void
    {
        $contactId = '019706a8-9612-77be-8586-4f26816b467a';
        $this->contact->expects($this->once())
            ->method('httpDelete')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . $contactId)
            ->willReturn(new Response(204));

        $response = $this->contact->deleteContactById($contactId);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals(204, $response->getStatusCode());
    }

    public function testDeleteContactByEmail(): void
    {
        $contactEmail = 'test@example.com';
        $this->contact->expects($this->once())
            ->method('httpDelete')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactEmail))
            ->willReturn(new Response(204));

        $response = $this->contact->deleteContactByEmail($contactEmail);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals(204, $response->getStatusCode());
    }

    public function testInvalidCreateContact(): void
    {
        $invalidContactDTO = new CreateContact('invalid-email');

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts',
                [],
                ['contact' => $invalidContactDTO->toArray()]
            )
            ->willReturn(
                new Response(
                    422,
                    ['Content-Type' => 'application/json'],
                    json_encode(['errors' => ['email' => ['is invalid']]])
                )
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: email -> is invalid.');

        $this->contact->createContact($invalidContactDTO);
    }

    public function testGetAllContactFields(): void
    {
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/fields')
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactFields())));

        $response = $this->contact->getAllContactFields();
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertCount(2, $responseData);
        $this->assertArrayHasKey('id', $responseData[0]);
        $this->assertArrayHasKey('name', $responseData[0]);
        $this->assertArrayHasKey('data_type', $responseData[0]);
        $this->assertArrayHasKey('merge_tag', $responseData[0]);
    }

    public function testGetContactField(): void
    {
        $fieldId = 1;

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/fields/' . $fieldId)
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactFields()[0])));

        $response = $this->contact->getContactField($fieldId);
        $responseData = ResponseHelper::toArray($response);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($fieldId, $responseData['id']);
    }

    public function testCreateContactField(): void
    {
        $fieldData = ['name' => 'Custom Field', 'data_type' => 'text', 'merge_tag' => 'my_contact_field'];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/fields',
                [],
                $fieldData
            )
            ->willReturn(new Response(201, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactFields()[0])));

        $response = $this->contact->createContactField($fieldData['name'], $fieldData['data_type'], $fieldData['merge_tag']);
        $responseData = ResponseHelper::toArray($response);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($fieldData['name'], $responseData['name']);
    }

    public function testCreateContactFieldMultipleValidationErrors(): void
    {
        $fieldData = ['name' => 'Duplicate Field', 'data_type' => 'text', 'merge_tag' => 'duplicate_merge_tag'];
        $errors = [
            'errors' => [
                'name' => ['has already been taken'],
                'merge_tag' => ['has already been taken'],
            ],
        ];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/fields',
                [],
                $fieldData
            )
            ->willReturn(
                new Response(422, ['Content-Type' => 'application/json'], json_encode($errors))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: name -> has already been taken. merge_tag -> has already been taken.');

        $this->contact->createContactField($fieldData['name'], $fieldData['data_type'], $fieldData['merge_tag']);
    }

    public function testUpdateContactField(): void
    {
        $fieldId = 1;
        $fieldData = ['name' => 'Updated Field', 'merge_tag' => 'my_contact_field_new'];

        $this->contact->expects($this->once())
            ->method('httpPatch')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/fields/' . $fieldId,
                [],
                $fieldData
            )
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($this->getExpectedContactFields()[1])));

        $response = $this->contact->updateContactField($fieldId, $fieldData['name'], $fieldData['merge_tag']);
        $responseData = ResponseHelper::toArray($response);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($fieldData['name'], $responseData['name']);
        $this->assertEquals($fieldData['merge_tag'], $responseData['merge_tag']);
    }

    public function testDeleteContactField(): void
    {
        $fieldId = 1;

        $this->contact->expects($this->once())
            ->method('httpDelete')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/fields/' . $fieldId)
            ->willReturn(new Response(204));

        $response = $this->contact->deleteContactField($fieldId);

        $this->assertEquals(204, $response->getStatusCode());
    }

    public function testImportContacts(): void
    {
        $contacts = [
            new ImportContact(
                email: 'customer1@example.com',
                fields: ['first_name' => 'John', 'last_name' => 'Smith', 'zip_code' => 11111],
                listIdsIncluded: [1, 2, 3],
                listIdsExcluded: [4, 5, 6],
                subscriptionTopics: [
                    new ContactSubscriptionTopic(
                        self::FAKE_SUBSCRIPTION_TOPIC_ID,
                        self::FAKE_DOMAIN_ID,
                        ContactSubscriptionTopic::STATUS_UNSUBSCRIBED
                    ),
                ]
            ),
            new ImportContact(
                email: 'customer2@example.com',
                fields: ['first_name' => 'Joe', 'last_name' => 'Doe', 'zip_code' => 22222],
                listIdsIncluded: [1],
                listIdsExcluded: [4]
            ),
        ];

        $expectedResponse = [
            'id' => 1,
            'status' => 'created',
        ];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/imports',
                [],
                [
                    'contacts' => [
                        [
                            'email' => 'customer1@example.com',
                            'fields' => ['first_name' => 'John', 'last_name' => 'Smith', 'zip_code' => 11111],
                            'list_ids_included' => [1, 2, 3],
                            'list_ids_excluded' => [4, 5, 6],
                            'subscription_topics' => [
                                [
                                    'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                                    'domain_id' => self::FAKE_DOMAIN_ID,
                                    'status' => 'unsubscribed',
                                ],
                            ],
                        ],
                        // a contact without topics sends no subscription_topics
                        [
                            'email' => 'customer2@example.com',
                            'fields' => ['first_name' => 'Joe', 'last_name' => 'Doe', 'zip_code' => 22222],
                            'list_ids_included' => [1],
                            'list_ids_excluded' => [4],
                        ],
                    ],
                ]
            )
            ->willReturn(new Response(201, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));

        $response = $this->contact->importContacts($contacts);
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals(1, $responseData['id']);
        $this->assertEquals('created', $responseData['status']);
    }

    public function testGetContactImportInProgress(): void
    {
        $importId = 1;
        $expectedResponse = [
            'id' => $importId,
            'status' => 'created',
        ];

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/imports/' . $importId)
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));

        $response = $this->contact->getContactImport($importId);
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($importId, $responseData['id']);
        $this->assertEquals('created', $responseData['status']);
    }

    public function testGetContactImportFinished(): void
    {
        $importId = 1;
        $expectedResponse = [
            'id' => $importId,
            'status' => 'finished',
            'created_contacts_count' => 2,
            'updated_contacts_count' => 0,
            'contacts_over_limit_count' => 0,
        ];

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/imports/' . $importId)
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));

        $response = $this->contact->getContactImport($importId);
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($importId, $responseData['id']);
        $this->assertEquals('finished', $responseData['status']);
        $this->assertEquals(2, $responseData['created_contacts_count']);
        $this->assertEquals(0, $responseData['updated_contacts_count']);
        $this->assertEquals(0, $responseData['contacts_over_limit_count']);
    }

    public function testGetContactImportNotFound(): void
    {
        $importId = 999;

        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/imports/' . $importId)
            ->willReturn(
                new Response(404, ['Content-Type' => 'application/json'], json_encode(['error' => 'Not Found']))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Not Found.');

        $this->contact->getContactImport($importId);
    }

    public function testImportContactsValidationError(): void
    {
        $contacts = [
            new ImportContact(
                email: 'invalid-email',
                fields: ['first_name' => 'John'],
                listIdsIncluded: [],
                listIdsExcluded: []
            ),
        ];

        $expectedResponse = [
            'errors' => [
                [
                    'email' => 'invalid-email',
                    'errors' => [
                        'email' => [
                            'is invalid',
                            'top level domain is too short',
                        ],
                    ],
                ],
            ],
        ];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/imports',
                [],
                ['contacts' => array_map(fn(ImportContact $contact) => $contact->toArray(), $contacts)]
            )
            ->willReturn(
                new Response(422, ['Content-Type' => 'application/json'], json_encode($expectedResponse))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: email -> invalid-email. errors -> email -> is invalid. top level domain is too short.');

        $this->contact->importContacts($contacts);
    }

    public function testImportContactsThrowsExceptionForInvalidInput(): void
    {
        $contacts = [
            new ImportContact(
                email: 'valid@example.com',
                fields: ['first_name' => 'John'],
                listIdsIncluded: [1],
                listIdsExcluded: []
            ),
            // Invalid input
            new UpdateContact(
                email: 'valid@example.com',
                fields: ['first_name' => 'John'],
                listIdsIncluded: [1],
                listIdsExcluded: []
            ),
        ];

        $this->contact->expects($this->never())->method('httpPost');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Each contact must be an instance of ImportContact.');

        $this->contact->importContacts($contacts);
    }

    public function testCreateContactEvent(): void
    {
        $contactIdentifier = 'john.smith@example.com';
        $eventData = new CreateContactEvent(
            'UserLogin',
            [
                'user_id' => 101,
                'user_name' => 'John Smith',
                'is_active' => true,
                'last_seen' => null,
            ]
        );

        $expectedResponse = [
            'contact_id' => '018dd5e3-f6d2-7c00-8f9b-e5c3f2d8a132',
            'contact_email' => 'john.smith@example.com',
            'name' => 'UserLogin',
            'params' => [
                'user_id' => 101,
                'user_name' => 'John Smith',
                'is_active' => true,
                'last_seen' => null,
            ],
        ];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));

        $response = $this->contact->createContactEvent($contactIdentifier, $eventData);
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('contact_id', $responseData);
        $this->assertArrayHasKey('name', $responseData);
        $this->assertEquals('UserLogin', $responseData['name']);
        $this->assertEquals(101, $responseData['params']['user_id']);
    }

    public function testCreateContactEventWithContactId(): void
    {
        $contactId = '018dd5e3-f6d2-7c00-8f9b-e5c3f2d8a132';
        $eventData = new CreateContactEvent(
            'PurchaseCompleted',
            [
                'order_id' => 'ORD-12345',
                'amount' => 99.99,
                'currency' => 'USD',
            ]
        );

        $expectedResponse = [
            'contact_id' => $contactId,
            'contact_email' => 'john.smith@example.com',
            'name' => 'PurchaseCompleted',
            'params' => [
                'order_id' => 'ORD-12345',
                'amount' => 99.99,
                'currency' => 'USD',
            ],
        ];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactId) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));

        $response = $this->contact->createContactEvent($contactId, $eventData);
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertArrayHasKey('contact_id', $responseData);
        $this->assertEquals('PurchaseCompleted', $responseData['name']);
        $this->assertEquals('ORD-12345', $responseData['params']['order_id']);
    }

    public function testCreateContactEventWithEmptyParams(): void
    {
        $contactIdentifier = 'test@example.com';
        $eventData = new CreateContactEvent('SimpleEvent');

        $expectedResponse = [
            'contact_id' => '018dd5e3-f6d2-7c00-8f9b-e5c3f2d8a132',
            'contact_email' => 'test@example.com',
            'name' => 'SimpleEvent',
            'params' => [],
        ];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));

        $response = $this->contact->createContactEvent($contactIdentifier, $eventData);
        $responseData = ResponseHelper::toArray($response);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals('SimpleEvent', $responseData['name']);
        $this->assertEmpty($responseData['params']);
    }

    public function testCreateContactEventNotFound(): void
    {
        $contactIdentifier = 'nonexistent@example.com';
        $eventData = new CreateContactEvent('UserLogin', ['user_id' => 101]);

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(
                new Response(404, ['Content-Type' => 'application/json'], json_encode(['error' => 'Contact not found']))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Contact not found.');

        $this->contact->createContactEvent($contactIdentifier, $eventData);
    }

    public function testCreateContactEventValidationError(): void
    {
        $contactIdentifier = 'test@example.com';
        $eventData = new CreateContactEvent('', []); // Empty event name

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(
                new Response(422, ['Content-Type' => 'application/json'], json_encode([
                    'errors' => [
                        'name' => ['The name field is required.']
                    ]
                ]))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: name -> The name field is required.');

        $this->contact->createContactEvent($contactIdentifier, $eventData);
    }

    public function testCreateContactEventUnauthorized(): void
    {
        $contactIdentifier = 'test@example.com';
        $eventData = new CreateContactEvent('UserLogin', ['user_id' => 101]);

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(
                new Response(401, ['Content-Type' => 'application/json'], json_encode([
                    'error' => 'Incorrect API token'
                ]))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Incorrect API token.');

        $this->contact->createContactEvent($contactIdentifier, $eventData);
    }

    public function testCreateContactEventForbidden(): void
    {
        $contactIdentifier = 'test@example.com';
        $eventData = new CreateContactEvent('UserLogin', ['user_id' => 101]);

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(
                new Response(403, ['Content-Type' => 'application/json'], json_encode([
                    'errors' => 'Access forbidden'
                ]))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Access forbidden.');

        $this->contact->createContactEvent($contactIdentifier, $eventData);
    }

    public function testCreateContactEventComplexValidationErrors(): void
    {
        $contactIdentifier = 'test@example.com';
        $eventData = new CreateContactEvent(
            'VeryLongEventNameThatExceedsTheMaximumAllowedLength',
            ['invalid_param_structure' => 'not_a_hash']
        );

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(
                new Response(422, ['Content-Type' => 'application/json'], json_encode([
                    'errors' => [
                        'name' => [
                            'must be a string',
                            'is too long'
                        ],
                        'params' => [
                            'must be a hash',
                            "key 'foo' is too long",
                            "value for 'bar' is too long"
                        ]
                    ]
                ]))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: name -> must be a string. is too long. params -> must be a hash. key \'foo\' is too long. value for \'bar\' is too long.');

        $this->contact->createContactEvent($contactIdentifier, $eventData);
    }

    public function testCreateContactEventRateLimitExceeded(): void
    {
        $contactIdentifier = 'test@example.com';
        $eventData = new CreateContactEvent('UserLogin', ['user_id' => 101]);

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/' . urlencode($contactIdentifier) . '/events',
                [],
                $eventData->toArray()
            )
            ->willReturn(
                new Response(429, ['Content-Type' => 'application/json'], json_encode([
                    'errors' => 'Rate limit exceeded'
                ]))
            );

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Rate limit exceeded.');

        $this->contact->createContactEvent($contactIdentifier, $eventData);
    }

    /**
     * =============================
     * Contact Exports
     * =============================
     */
    public function testCreateContactExport(): void
    {
        $filters = [
            new ContactExportFilter('list_id', 'equal', [101, 102]),
            new ContactExportFilter('subscription_status', 'equal', 'subscribed'),
        ];
        $expectedResponse = [
            'id' => 1,
            'status' => 'started',
            'created_at' => '2025-01-01T00:00:00Z',
            'updated_at' => '2025-05-01T00:00:00Z',
            'url' => null,
        ];
        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/exports',
                [],
                ['filters' => array_map(fn(ContactExportFilter $f) => $f->toArray(), $filters)]
            )
            ->willReturn(new Response(201, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));
        $response = $this->contact->createContactExport($filters);
        $responseData = ResponseHelper::toArray($response);
        $this->assertArrayHasKey('id', $responseData);
    }

    public function testCreateContactExportUnauthorized(): void
    {
        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/exports',
                [],
                ['filters' => []]
            )
            ->willReturn(new Response(401, ['Content-Type' => 'application/json'], json_encode(['error' => 'Incorrect API token'])));
        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Incorrect API token.');
        $this->contact->createContactExport();
    }

    public function testCreateContactExportForbidden(): void
    {
        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/exports',
                [],
                ['filters' => []]
            )
            ->willReturn(new Response(403, ['Content-Type' => 'application/json'], json_encode(['errors' => 'Access forbidden'])));
        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Access forbidden.');
        $this->contact->createContactExport();
    }

    public function testCreateContactExportValidationError(): void
    {
        $filters = [new ContactExportFilter('list_id', 'equal', [1])];
        $errors = [
            'errors' => [
                'filters' => 'invalid',
                'base' => [
                    'There is a previous export initiated. You will be notified by email once it is completed.'
                ],
            ],
        ];

        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/exports',
                [],
                ['filters' => array_map(fn(ContactExportFilter $f) => $f->toArray(), $filters)]
            )
            ->willReturn(new Response(422, ['Content-Type' => 'application/json'], json_encode($errors)));

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: filters -> invalid. base -> There is a previous export initiated. You will be notified by email once it is completed.');

        $this->contact->createContactExport($filters);
    }

    public function testCreateContactExportRateLimitExceeded(): void
    {
        $this->contact->expects($this->once())
            ->method('httpPost')
            ->with(
                AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/exports',
                [],
                ['filters' => []]
            )
            ->willReturn(new Response(429, ['Content-Type' => 'application/json'], json_encode(['errors' => 'Rate limit exceeded'])));
        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Rate limit exceeded.');
        $this->contact->createContactExport();
    }

    public function testGetContactExport(): void
    {
        $exportId = 1;
        $expectedResponse = [
            'id' => $exportId,
            'status' => 'started',
            'created_at' => '2021-01-01T00:00:00Z',
            'updated_at' => '2021-01-01T00:00:00Z',
            'url' => null,
        ];
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/exports/' . $exportId)
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($expectedResponse)));
        $response = $this->contact->getContactExport($exportId);
        $responseData = ResponseHelper::toArray($response);
        $this->assertArrayHasKey('id', $responseData);
    }

    public function testGetContactExportNotFound(): void
    {
        $exportId = 9999;
        $this->contact->expects($this->once())
            ->method('httpGet')
            ->with(AbstractApi::DEFAULT_HOST . '/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/exports/' . $exportId)
            ->willReturn(new Response(404, ['Content-Type' => 'application/json'], json_encode(['error' => 'Not Found'])));
        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Errors: Not Found.');
        $this->contact->getContactExport($exportId);
    }
    private function getExpectedContactFields(): array
    {
        return [
            ['id' => 1, 'name' => 'Custom Field', 'data_type' => 'text', 'merge_tag' => 'my_contact_field'],
            ['id' => 2, 'name' => 'Updated Field', 'data_type' => 'text', 'merge_tag' => 'my_contact_field_new'],
        ];
    }

    private function getExpectedContactLists(): array
    {
        return [
            ['id' => 1, 'name' => 'List 1'],
            ['id' => 2, 'name' => 'List 2'],
        ];
    }

    /**
     * Sends the call through the SDK's own HTTP client and returns the request that went out,
     * so a test can check the encoded body.
     */
    private function sendThroughHttpClient(callable $call): RequestInterface
    {
        $sentRequests = [];
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->expects($this->once())
            ->method('sendRequest')
            ->willReturnCallback(function (RequestInterface $request) use (&$sentRequests): Response {
                $sentRequests[] = $request;

                return new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    json_encode(['data' => $this->getExpectedContactSegment()])
                );
            });

        $config = (new Config(self::DEFAULT_API_KEY))
            ->setHttpClient($httpClient)
            ->setRequestFactory(new Psr17Factory())
            ->setStreamFactory(new Psr17Factory());

        $call(new Contact($config, self::FAKE_ACCOUNT_ID));

        return $sentRequests[0];
    }

    private function getExpectedContactSegment(
        int $id = self::FAKE_SEGMENT_ID,
        string $name = 'Engaged Acme customers',
        ?array $conditions = null
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'conditions' => $conditions ?? $this->getContactSegmentConditions(),
            'created_at' => '2026-11-20T10:15:30.123Z',
            'updated_at' => '2026-11-21T08:02:11.456Z',
        ];
    }

    private function getContactSegmentConditions(): array
    {
        return [
            [
                ['name' => 'fields.company', 'operator' => 'ci_contain', 'value' => 'acme'],
                ['name' => 'email', 'operator' => 'ends_with', 'value' => '@acme.com'],
            ],
            [
                [
                    'name' => 'contact_events',
                    'operator' => 'nested_contain',
                    'value' => [
                        ['name' => 'event_type', 'operator' => 'equal', 'value' => 'open'],
                        ['name' => 'campaign_id', 'operator' => 'optional_equal', 'value' => null],
                        ['name' => 'created_at', 'operator' => 'within_last_day', 'value' => 30],
                    ],
                ],
            ],
        ];
    }

    /**
     * Conditions with the gaps in their keys that array_filter(), array_unique() and unset() leave:
     * in the groups, in the conditions of a group, and in a condition's value.
     */
    private function getContactSegmentConditionsWithKeyGaps(): array
    {
        $conditions = [
            [['name' => 'email', 'operator' => 'ends_with', 'value' => '@old.com']],
            [
                ['name' => 'email', 'operator' => 'ends_with', 'value' => '@old.com'],
                ['name' => 'email', 'operator' => 'ends_with', 'value' => '@acme.com'],
                ['name' => 'list_ids', 'operator' => 'equal', 'value' => array_unique([5, 5, 7])],
            ],
        ];
        unset($conditions[0], $conditions[1][0]);

        return $conditions;
    }

    private function getContactSegmentConditionsWithKeyGapsJson(): string
    {
        return '[['
            . '{"name":"email","operator":"ends_with","value":"@acme.com"},'
            . '{"name":"list_ids","operator":"equal","value":[5,7]}'
            . ']]';
    }

    private function getExpectedContactSegmentsPagination(): array
    {
        $basePath = 'https://mailtrap.io/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts/segments';

        return [
            'token' => 1,
            'prev_token' => null,
            'next_token' => 2,
            'first_url' => $basePath . '?per_page=50&token=1',
            'prev_url' => null,
            'current_url' => $basePath . '?per_page=50&token=1',
            'next_url' => $basePath . '?per_page=50&token=2',
        ];
    }

    private function getExpectedContactsPage(?string $nextToken = self::FAKE_CONTACTS_NEXT_TOKEN): array
    {
        $basePath = 'https://mailtrap.io/api/accounts/' . self::FAKE_ACCOUNT_ID . '/contacts';

        return [
            'data' => [
                [
                    'id' => '018dd5e3-f6d2-7c00-8f9b-e5c3f2d8a132',
                    'email' => 'john.smith@example.com',
                    'created_at' => 1742820600230,
                    'updated_at' => 1742820600230,
                    'list_ids' => [1, 2],
                    'status' => 'subscribed',
                    'fields' => ['first_name' => 'John', 'last_name' => 'Smith'],
                ],
                [
                    'id' => '018dd5e3-f6d2-7c00-8f9b-000000000002',
                    'email' => 'jane.doe@example.com',
                    'created_at' => 1742906999123,
                    'updated_at' => 1742906999123,
                    'list_ids' => [3],
                    'status' => 'unsubscribed',
                    'fields' => [],
                ],
            ],
            'pagination' => [
                'token' => null,
                'prev_token' => null,
                'next_token' => $nextToken,
                'first_url' => $basePath . '?per_page=25',
                'prev_url' => null,
                'current_url' => $basePath . '?per_page=25',
                'next_url' => $nextToken === null ? null : $basePath . '?per_page=25&token=' . $nextToken,
            ],
        ];
    }

    private function getExpectedContactData(): array
    {
        return [
            'data' => [
                'id' => '019706a8-9612-77be-8586-4f26816b467a',
                'email' => 'test@example.com',
                'created_at' => 1748163401202,
                'updated_at' => 1748163401202,
                'list_ids' => [1, 2],
                'status' => 'subscribed',
                'fields' => [
                    'first_name' => 'John',
                    'last_name' => null,
                ],
                'subscription_topics' => [
                    [
                        'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                        'domain_id' => self::FAKE_DOMAIN_ID,
                        'status' => 'subscribed',
                    ],
                    [
                        'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                        'domain_id' => 3939,
                        'status' => 'unsubscribed',
                    ],
                ],
            ],
        ];
    }

    private function getExpectedUpdateContactData(): array
    {
        return [
            'data' => [
                'id' => '019706a8-9612-77be-8586-4f26816b467a',
                'email' => 'test@example.com',
                'created_at' => 1748163401202,
                'updated_at' => 1748163401202,
                'list_ids' => [3],
                'status' => 'unsubscribed',
                'fields' => [
                    'first_name' => 'John',
                    'last_name' => 'Smith',
                ],
                'subscription_topics' => [
                    [
                        'subscription_topic_id' => self::FAKE_SUBSCRIPTION_TOPIC_ID,
                        'domain_id' => self::FAKE_DOMAIN_ID,
                        'status' => 'subscribed',
                    ],
                ],
            ],
            'action' => 'updated',
        ];
    }
}
