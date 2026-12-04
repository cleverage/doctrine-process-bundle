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

use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineWriterTask;
use CleverAge\DoctrineProcessBundle\Tests\Task\RealProcessStateTrait;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DoctrineWriterTask::class)]
class DoctrineWriterTaskTest extends TestCase
{
    use RealProcessStateTrait;

    /**
     * @param array<string, mixed> $options
     */
    protected function getTask(array $options = [], ?ManagerRegistry $managerRegistry = null): DoctrineWriterTask
    {
        if (!$managerRegistry instanceof ManagerRegistry) {
            $managerRegistry = $this->createStub(ManagerRegistry::class);
        }
        $task = new DoctrineWriterTask($managerRegistry);

        $task->initialize($this->createState($options));

        return $task;
    }

    public function testExecuteWritesAndFlushesEntity(): void
    {
        $entity = new \stdClass();
        $state = $this->createState([], $entity);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($entity);
        $entityManager->expects($this->once())->method('flush');

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = $this->getTask([], $managerRegistry);
        $task->execute($state);

        self::assertSame($entity, $state->getOutput());
    }

    public function testExecuteThrowsExceptionOnNullInput(): void
    {
        $this->expectException(\RuntimeException::class);

        $state = $this->createState([]);

        $task = $this->getTask();
        $task->execute($state);
    }

    public function testExecuteThrowsExceptionWhenNoManagerFound(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        $entity = new \stdClass();
        $state = $this->createState([], $entity);

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn(null);

        $task = $this->getTask([], $managerRegistry);
        $task->execute($state);
    }
}
