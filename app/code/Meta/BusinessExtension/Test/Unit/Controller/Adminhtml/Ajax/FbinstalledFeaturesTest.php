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

use PHPUnit\Framework\TestCase;
use Magento\Backend\App\AbstractAction;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Meta\BusinessExtension\Controller\Adminhtml\Ajax\FbinstalledFeatures;
use Meta\BusinessExtension\Model\ResourceModel\FacebookInstalledFeature;
use Meta\BusinessExtension\Helper\FBEHelper;

class FbinstalledFeaturesTest extends TestCase
{
    /**
     * Class setUp function
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->request = $this->createMock(RequestInterface::class);
        $this->authorization = $this->createMock(AuthorizationInterface::class);
        $this->context = $this->createMock(Context::class);
        $this->context->method('getRequest')->willReturn($this->request);
        $this->context->method('getAuthorization')->willReturn($this->authorization);
        $this->resultJsonFactory = $this->createMock(JsonFactory::class);
        $this->fbeHelper = $this->createMock(FBEHelper::class);
        $this->fbInstalledFeatureResource = $this->createMock(FacebookInstalledFeature::class);

        $this->fbinstalledFeaturesMockObj = new FbinstalledFeatures(
            $this->context,
            $this->request,
            $this->resultJsonFactory,
            $this->fbeHelper,
            $this->fbInstalledFeatureResource
        );
    }

    /**
     * Test the controller is a backend action guarded by the Meta ACL resource
     *
     * @return void
     */
    public function testIsBackendActionGuardedByMetaAclResource(): void
    {
        $this->assertInstanceOf(AbstractAction::class, $this->fbinstalledFeaturesMockObj);

        $this->authorization->expects($this->once())
            ->method('isAllowed')
            ->with('Meta_BusinessExtension::facebook')
            ->willReturn(false);
        $isAllowed = new \ReflectionMethod(FbinstalledFeatures::class, '_isAllowed');
        $isAllowed->setAccessible(true);

        $this->assertFalse($isAllowed->invoke($this->fbinstalledFeaturesMockObj));
    }

    /**
     * Test execute function when the admin is not logged in
     *
     * @return void
     */
    public function testExecuteWhenAdminIsNotLoggedIn(): void
    {
        $this->fbeHelper->method('checkAdminEndpointPermission')
            ->willThrowException(new LocalizedException(__('This endpoint is for logged in admin and ajax only.')));
        $this->fbInstalledFeatureResource->expects($this->never())
            ->method('deleteAll');
        $this->fbInstalledFeatureResource->expects($this->never())
            ->method('saveResponseData');

        $this->expectException(LocalizedException::class);
        $this->fbinstalledFeaturesMockObj->execute();
    }

    /**
     * Test execute function
     *
     * @return void
     */
    public function testExecute(): void
    {
        $storeId = 1;
        $response = ['success' => true];

        $json = $this->createMock(Json::class);
        $this->resultJsonFactory->expects($this->once())
            ->method('create')
            ->willReturn($json);

        $this->request->expects($this->exactly(2))
            ->method('getParam')
            ->withConsecutive(['storeId'], ['installed_features'])
            ->willReturnCallback(function ($param) {
                if ($param === 'storeId') {
                    return 1;
                }
                if ($param === 'installed_features') {
                    return '{"is_installed":true}';
                }
                $this->fail("Unexpected call to getParam with parameter: {$paramName}");
            });

        $this->fbInstalledFeatureResource->expects($this->once())
            ->method('deleteAll')
            ->willReturn(true);
        $this->fbInstalledFeatureResource->expects($this->once())
            ->method('saveResponseData')
            ->willReturn(true);
        $json->expects($this->once())
            ->method('setData')
            ->willReturn($response);

        $result = $this->fbinstalledFeaturesMockObj->execute();

        $this->assertEquals($response, $result);
    }

    /**
     * Test execute function
     *
     * @return void
     */
    public function testExecuteWithWrongInstalledData(): void
    {
        $storeId = 1;
        $response = ['success' => false];

        $json = $this->createMock(Json::class);
        $this->resultJsonFactory->expects($this->once())
            ->method('create')
            ->willReturn($json);

        $this->request->expects($this->exactly(2))
            ->method('getParam')
            ->withConsecutive(['storeId'], ['installed_features'])
            ->willReturnCallback(function ($param) {
                if ($param === 'installed_features') {
                    return [];
                }
                if ($param === 'storeId') {
                    return 1;
                }
                $this->fail("Unexpected call to getParam with parameter: {$paramName}");
            });
        $json->expects($this->once())
            ->method('setData')
            ->willReturn($response);

        $result = $this->fbinstalledFeaturesMockObj->execute();

        $this->assertEquals($response, $result);
    }

    /**
     * Test execute function
     *
     * @return void
     */
    public function testExecuteWithException(): void
    {
        $storeId = 1;
        $response = ['success' => false];

        $json = $this->createMock(Json::class);
        $this->resultJsonFactory->expects($this->once())
            ->method('create')
            ->willReturn($json);

        $this->request->expects($this->exactly(3))
            ->method('getParam')
            ->willReturn($storeId);
        

        $this->fbeHelper->expects($this->once())
            ->method('logExceptionImmediatelyToMeta')
            ->with(
                $this->isInstanceOf(\Exception::class),
                [
                    'store_id' => $storeId,
                    'event' => 'fbe_installs',
                    'event_type' => 'save_installed_features'
                ]
            );
        $json->expects($this->once())
            ->method('setData')
            ->willThrowException(new \Exception("Exception Occured"));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('There was error while processing your request. Please contact admin for more details.');

        $result = $this->fbinstalledFeaturesMockObj->execute();
    }
}
