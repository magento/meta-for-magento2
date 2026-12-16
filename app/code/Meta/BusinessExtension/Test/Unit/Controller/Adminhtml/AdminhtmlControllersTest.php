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

namespace Meta\BusinessExtension\Test\Unit\Controller\Adminhtml;

use Magento\Backend\App\AbstractAction;
use PHPUnit\Framework\TestCase;

class AdminhtmlControllersTest extends TestCase
{
    /**
     * Magento applies admin authentication and ACL only to subclasses of the backend AbstractAction
     *
     * @return void
     */
    public function testEveryAdminhtmlControllerIsBackendAction(): void
    {
        $moduleDir = dirname(__DIR__, 4);
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($moduleDir . '/Controller/Adminhtml', \FilesystemIterator::SKIP_DOTS)
        );
        $checked = 0;
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relativePath = substr($file->getPathname(), strlen($moduleDir) + 1, -strlen('.php'));
            $className = 'Meta\\BusinessExtension\\' . str_replace('/', '\\', $relativePath);
            $reflection = new \ReflectionClass($className);
            if ($reflection->isAbstract()) {
                continue;
            }
            $this->assertTrue(
                $reflection->isSubclassOf(AbstractAction::class),
                "{$className} must extend " . AbstractAction::class
            );
            $checked++;
        }
        $this->assertGreaterThan(0, $checked);
    }
}
