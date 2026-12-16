<?php

declare(strict_types=1);

/**
 * Copyright (c) Meta Platforms, Inc. and affiliates.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 * http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Meta\BusinessExtension\Test\Unit\Controller\Adminhtml\Ajax;

use Meta\BusinessExtension\Controller\Adminhtml\Ajax\MbeUpdateInstalledConfig;
use Meta\BusinessExtension\Helper\FBEHelper;
use Meta\BusinessExtension\Model\MBEInstalls;
use PHPUnit\Framework\TestCase;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Psr\Log\LoggerInterface;

class MbeUpdateInstalledConfigTest extends TestCase
{
    public function setUp(): void
    {
        $this->context = $this->createMock(Context::class);
        $this->resultJsonFactory = $this->createMock(JsonFactory::class);
        $this->fbeHelper = $this->createMock(FBEHelper::class);
        $this->mbeInstalls = $this->createMock(MBEInstalls::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->request = $this->createMock(RequestInterface::class);
        $this->eventManager = $this->createMock(EventManager::class);
        
        $objectManager = new ObjectManager($this);
        $this->mbeUpdateInstalledConfigMockObj = $objectManager->getObject(
            MbeUpdateInstalledConfig::class,
            [
                'context' => $this->context,
                'resultJsonFactory' => $this->resultJsonFactory,
                'fbeHelper' => $this->fbeHelper,
                'mbeInstalls' => $this->mbeInstalls,
                'logger' => $this->logger,
                'request' => $this->request,
                'eventManager' => $this->eventManager,
            ]
        );
    }

    /**
     * Test executeForJson function
     *
     * @return void
     */
    public function testExecuteForJson(): void
    {
        $storeId = 1;
        $triggerPostOnboarding = 'true';

        $this->request->expects($this->exactly(2))
            ->method('getParam')
            ->willReturnMap([
                ['storeId', null, $storeId],
                ['triggerPostOnboarding', null, $triggerPostOnboarding],
            ]);
        $this->logger->expects($this->exactly(2))
            ->method('info')
            ->willReturnSelf();
        $this->mbeInstalls->expects($this->once())
            ->method('updateMBESettings')
            ->with($storeId)
            ->willReturn(true);
        $this->eventManager->expects($this->once())
            ->method('dispatch')
            ->with(
                'facebook_fbe_onboarding_after',
                ['store_id' => $storeId]
            )
            ->willReturnSelf();
        $result = $this->mbeUpdateInstalledConfigMockObj->executeForJson();

        $this->assertIsArray($result);
        $this->assertTrue($result['success']);
        $this->assertTrue($result['saved']);
    }

    /**
     * Test executeForJson reports when the refresh saved nothing
     *
     * @return void
     */
    public function testExecuteForJsonWhenNothingSaved(): void
    {
        $this->request->method('getParam')
            ->willReturnMap([
                ['storeId', null, '1'],
                ['triggerPostOnboarding', null, null],
            ]);
        $this->mbeInstalls->expects($this->once())
            ->method('updateMBESettings')
            ->with(1)
            ->willReturn(false);

        $result = $this->mbeUpdateInstalledConfigMockObj->executeForJson();

        $this->assertTrue($result['success']);
        $this->assertFalse($result['saved']);
    }

    /**
     * Test executeForJson function
     *
     * @return void
     */
    public function testExecuteForJsonWithNullStoreId(): void
    {
        $storeId = 1;
        $triggerPostOnboarding = 'true';

        $this->request->expects($this->exactly(2))
            ->method('getParam')
            ->willReturnMap([
                ['storeId', null, null],
                ['triggerPostOnboarding', null, $triggerPostOnboarding],
            ]);
        $result = $this->mbeUpdateInstalledConfigMockObj->executeForJson();

        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
    }

    /**
     * Test executeForJson rejects store IDs that are not a real store
     *
     * @dataProvider invalidStoreIdProvider
     * @param mixed $storeId
     * @return void
     */
    public function testExecuteForJsonWithInvalidStoreId($storeId): void
    {
        $this->request->method('getParam')
            ->willReturnMap([
                ['storeId', null, $storeId],
                ['triggerPostOnboarding', null, 'true'],
            ]);
        $this->mbeInstalls->expects($this->never())
            ->method('updateMBESettings');
        $this->eventManager->expects($this->never())
            ->method('dispatch');

        $result = $this->mbeUpdateInstalledConfigMockObj->executeForJson();

        $this->assertFalse($result['success']);
    }

    /**
     * Store IDs that must not reach updateMBESettings
     *
     * @return array
     */
    public static function invalidStoreIdProvider(): array
    {
        return [
            'default scope' => ['0'],
            'empty' => [''],
            'non-numeric' => ['abc'],
            'negative' => ['-1'],
        ];
    }

    /**
     * Test executeForJson function
     *
     * @return void
     */
    public function testExecuteForJsonWithException(): void
    {
        $storeId = 1;
        $triggerPostOnboarding = 'true';

        $this->request->expects($this->exactly(2))
            ->method('getParam')
            ->willReturnMap([
                ['storeId', null, $storeId],
                ['triggerPostOnboarding', null, $triggerPostOnboarding],
            ]);
        $this->logger->expects($this->exactly(1))
            ->method('info')
            ->willReturnSelf();
        $this->mbeInstalls->expects($this->once())
            ->method('updateMBESettings')
            ->with($storeId)
            ->willThrowException(new \Exception("Exception Occured"));
        $this->fbeHelper->expects($this->once())
            ->method('logExceptionImmediatelyToMeta')
            ->with(
                $this->isInstanceOf(\Exception::class),
                [
                    'store_id' => $storeId,
                    'event' => 'update_mbe_config',
                    'event_type' => 'update_mbe_config'
                ]
            );
        $result = $this->mbeUpdateInstalledConfigMockObj->executeForJson();

        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
    }
}
