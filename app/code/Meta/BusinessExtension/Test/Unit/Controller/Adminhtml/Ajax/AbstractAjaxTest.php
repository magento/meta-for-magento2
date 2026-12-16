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

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Exception\LocalizedException;
use Meta\BusinessExtension\Helper\FBEHelper;
use Meta\BusinessExtension\Controller\Adminhtml\Ajax\AbstractAjax;
use PHPUnit\Framework\TestCase;

class AbstractAjaxTest extends TestCase
{
    /**
     * @var JsonFactory|\PHPUnit\Framework\MockObject\MockObject
     */
    private $resultJsonFactory;

    /**
     * @var FBEHelper|\PHPUnit\Framework\MockObject\MockObject
     */
    private $fbeHelper;

    /**
     * @var Context|\PHPUnit\Framework\MockObject\MockObject
     */
    private $context;

    /**
     * @var AbstractAjax|\PHPUnit\Framework\MockObject\MockObject
     */
    private $abstractAjax;

    protected function setUp(): void
    {
        $this->context = $this->createMock(Context::class);
        $this->resultJsonFactory = $this->createMock(JsonFactory::class);
        $this->fbeHelper = $this->createMock(FBEHelper::class);

        $this->abstractAjax = $this->getMockForAbstractClass(
            AbstractAjax::class,
            [
                $this->context,
                $this->resultJsonFactory,
                $this->fbeHelper
            ]
        );

        $reflection = new \ReflectionClass(AbstractAjax::class);
        $configModulesProperty = $reflection->getProperty('fbeHelper');
        $configModulesProperty->setAccessible(true);
        $configModulesProperty->setValue($this->abstractAjax, $this->fbeHelper);
    }

    /**
     * Test execute function
     *
     * @return void
     */
    public function testExecuteWhenAdminIsNotLoggedIn(): void
    {
        $this->fbeHelper->method('checkAdminEndpointPermission')
            ->willThrowException(new LocalizedException(__('This endpoint is for logged in admin and ajax only.')));
        $this->abstractAjax->expects($this->never())->method('executeForJson');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('This endpoint is for logged in admin and ajax only.');
        $this->abstractAjax->execute();
    }

    /**
     * Test execute function
     *
     * @return void
     */
    public function testExecuteWhenAdminIsLoggedInAndExecutionIsSuccessful(): void
    {
        $this->fbeHelper->expects($this->once())->method('checkAdminEndpointPermission');

        $expectedJsonData = ['success' => true, 'data' => 'test'];
        $this->abstractAjax->method('executeForJson')->willReturn($expectedJsonData);

        $jsonResult = $this->createMock(Json::class);
        $this->resultJsonFactory->method('create')->willReturn($jsonResult);
        $jsonResult->expects($this->once())
            ->method('setData')
            ->with($expectedJsonData)
            ->willReturnSelf();

        $result = $this->abstractAjax->execute();

        $this->assertSame($jsonResult, $result);
    }

    /**
     * Test execute function
     *
     * @return void
     */
    public function testExecuteWhenAdminIsLoggedInAndExecutionThrowsException(): void
    {
        $this->fbeHelper->expects($this->once())->method('checkAdminEndpointPermission');

        $exceptionMessage = 'Something went wrong during JSON execution.';
        $this->abstractAjax->method('executeForJson')->willThrowException(new Exception($exceptionMessage));

        $this->fbeHelper->expects($this->once())
            ->method('logCritical')
            ->with($exceptionMessage);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('There was error while processing your request. Please contact admin for more details.');

        $this->abstractAjax->execute();
    }
}
