<?php

namespace App\Tests\Controller;

use App\Phpunit\Helpers\AbstractControllerTestCase;

class HealthControllerTest extends AbstractControllerTestCase
{
    public function testServiceHealth(): void
    {
        $this->client->request('GET', '/health-check/service');

        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
    }

    public function testContainerHealth(): void
    {
        $this->client->request('GET', '/health-check');

        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
    }
}
