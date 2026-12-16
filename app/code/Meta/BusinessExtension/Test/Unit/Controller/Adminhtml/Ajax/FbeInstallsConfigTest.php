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

use Magento\Backend\App\Action\Context;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\ResultFactory;
use Meta\BusinessExtension\Controller\Adminhtml\Ajax\FbeInstallsConfig;
use PHPUnit\Framework\TestCase;

class FbeInstallsConfigTest extends TestCase
{
    /**
     * Test execute forwards to the not-found page
     *
     * @return void
     */
    public function testExecuteForwardsToNoRoute(): void
    {
        $forward = $this->createMock(Forward::class);
        $forward->expects($this->once())
            ->method('forward')
            ->with('noroute')
            ->willReturnSelf();
        $resultFactory = $this->createMock(ResultFactory::class);
        $resultFactory->expects($this->once())
            ->method('create')
            ->with(ResultFactory::TYPE_FORWARD)
            ->willReturn($forward);
        $context = $this->createMock(Context::class);
        $context->method('getResultFactory')->willReturn($resultFactory);

        $this->assertSame($forward, (new FbeInstallsConfig($context))->execute());
    }

    /**
     * Test the controller is guarded by the Meta ACL resource
     *
     * @return void
     */
    public function testIsGuardedByMetaAclResource(): void
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->expects($this->once())
            ->method('isAllowed')
            ->with('Meta_BusinessExtension::facebook')
            ->willReturn(false);
        $context = $this->createMock(Context::class);
        $context->method('getAuthorization')->willReturn($authorization);
        $isAllowed = new \ReflectionMethod(FbeInstallsConfig::class, '_isAllowed');
        $isAllowed->setAccessible(true);

        $this->assertFalse($isAllowed->invoke(new FbeInstallsConfig($context)));
    }
}
