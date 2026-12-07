<?php

declare(strict_types=1);

/*
 * This file is part of the CleverAge/DoctrineProcessBundle package.
 *
 * Copyright (c) Clever-Age
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace CleverAge\DoctrineProcessBundle\Tests\Task\EntityManager;

use CleverAge\DoctrineProcessBundle\Task\EntityManager\ClearEntityManagerTask;
use CleverAge\DoctrineProcessBundle\Tests\Task\RealProcessStateTrait;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClearEntityManagerTask::class)]
class ClearEntityManagerTaskTest extends TestCase
{
    use RealProcessStateTrait;

    public function testExecute(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('clear');

        // Without the entity_manager option, the default entity manager is cleared
        $managerRegistry = $this->createMock(ManagerRegistry::class);
        $managerRegistry->expects($this->once())
            ->method('getManager')
            ->with(null)
            ->willReturn($entityManager);

        $task = new ClearEntityManagerTask($managerRegistry);
        $processState = $this->createState();
        $task->initialize($processState);

        $task->execute($processState);
    }

    public function testExecuteWithEntityManagerOption(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('clear');

        $managerRegistry = $this->createMock(ManagerRegistry::class);
        $managerRegistry->expects($this->once())
            ->method('getManager')
            ->with('custom')
            ->willReturn($entityManager);

        $task = new ClearEntityManagerTask($managerRegistry);
        $processState = $this->createState(['entity_manager' => 'custom']);
        $task->initialize($processState);

        $task->execute($processState);
    }
}
