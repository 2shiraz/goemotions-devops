<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class PredictionTest extends ApiTestCase
{
    public function testPredictionRequiresLogin(): void
    {
        self::assertSame(401, $this->request('POST', '/api/predictions', ['text' => 'hi'])->getStatusCode());
        self::assertSame(401, $this->request('GET', '/api/predictions')->getStatusCode());
    }

    public function testCreatePredictionCallsMlServiceAndStoresResult(): void
    {
        $token = $this->registerUser();
        $response = $this->request('POST', '/api/predictions', ['text' => 'I am so happy today'], $token);
        $data = $this->json($response);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame(['I am so happy today'], $this->ml->received);
        self::assertIsArray($data['prediction']);
        self::assertSame('Positive', $data['prediction']['prediction']);
        self::assertIsArray($data['prediction']['scores']);
        self::assertArrayHasKey('Neutral', $data['prediction']['scores']);
        self::assertIsInt($data['prediction']['id']);
    }

    public function testListAndDetailShowStoredPredictions(): void
    {
        $token = $this->registerUser();
        $this->request('POST', '/api/predictions', ['text' => 'first, happy'], $token);
        $created = $this->json($this->request('POST', '/api/predictions', ['text' => 'second, angry'], $token));
        self::assertIsArray($created['prediction']);

        $list = $this->json($this->request('GET', '/api/predictions', null, $token));
        self::assertSame(2, $list['count']);
        self::assertIsArray($list['predictions']);
        self::assertSame(['second, angry', 'first, happy'], array_column($list['predictions'], 'text'));

        $id = $created['prediction']['id'];
        self::assertIsInt($id);
        $detail = $this->request('GET', '/api/predictions/' . $id, null, $token);
        $record = $this->json($detail)['prediction'];
        self::assertSame(200, $detail->getStatusCode());
        self::assertIsArray($record);
        self::assertSame('Negative', $record['prediction']);
    }

    public function testUsersCannotSeeEachOthersPredictions(): void
    {
        $owner = $this->registerUser('owner@example.com');
        $created = $this->json($this->request('POST', '/api/predictions', ['text' => 'private text'], $owner));
        self::assertIsArray($created['prediction']);
        $id = $created['prediction']['id'];
        self::assertIsInt($id);

        $other = $this->registerUser('other@example.com');
        self::assertSame(404, $this->request('GET', '/api/predictions/' . $id, null, $other)->getStatusCode());
        self::assertSame(0, $this->json($this->request('GET', '/api/predictions', null, $other))['count']);
    }

    public function testInvalidTextIsRejectedBeforeCallingMlService(): void
    {
        $token = $this->registerUser();
        $response = $this->request('POST', '/api/predictions', ['text' => ''], $token);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame([], $this->ml->received);
    }

    public function testMlServiceOutageReturns502AndStoresNothing(): void
    {
        $token = $this->registerUser();
        $this->ml->available = false;

        self::assertSame(502, $this->request('POST', '/api/predictions', ['text' => 'hello'], $token)->getStatusCode());
        self::assertSame(0, $this->json($this->request('GET', '/api/predictions', null, $token))['count']);
    }
}
