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

namespace Meta\BusinessExtension\Controller\Adminhtml\Ajax;

use Exception;
use Magento\Backend\App\Action;
use Meta\BusinessExtension\Helper\FBEHelper;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\App\Action\HttpPostActionInterface;

abstract class AbstractAjax extends Action implements HttpPostActionInterface
{
    /**
     * @see _isAllowed()
     */
    public const ADMIN_RESOURCE = 'Meta_BusinessExtension::facebook';

    /**
     * Set by endpoints that Stores > Configuration > Meta also calls, so they accept its ACL resource
     */
    protected const ALLOW_SYSTEM_CONFIG_RESOURCE = false;

    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var FBEHelper
     */
    private $fbeHelper;

    /**
     * Construct
     *
     * @param Context     $context
     * @param JsonFactory $resultJsonFactory
     * @param FBEHelper   $fbeHelper
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        FBEHelper $fbeHelper
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->fbeHelper = $fbeHelper;
    }

    /**
     * Check the Meta ACL resource, or the Meta configuration resource for endpoints that allow it
     *
     * @return bool
     */
    protected function _isAllowed()
    {
        return parent::_isAllowed()
            || (static::ALLOW_SYSTEM_CONFIG_RESOURCE
                && $this->_authorization->isAllowed('Meta_BusinessExtension::system_config'));
    }

    /**
     * Execute for json
     *
     * @return array
     */
    abstract public function executeForJson();

    /**
     * Execute function
     *
     * @throws Exception
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        $this->fbeHelper->checkAdminEndpointPermission();
        try {
            $json = $this->executeForJson();
            return $result->setData($json);
        } catch (Exception $e) {
            $this->fbeHelper->logCritical($e->getMessage());
            throw new LocalizedException(
                __(
                    'There was error while processing your request.' .
                    ' Please contact admin for more details.'
                )
            );
        }
    }
}
