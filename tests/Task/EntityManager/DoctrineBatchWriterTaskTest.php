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

use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineBatchWriterTask;
use CleverAge\DoctrineProcessBundle\Tests\Task\RealProcessStateTrait;
use CleverAge\ProcessBundle\Model\ProcessState;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DoctrineBatchWriterTask::class)]
class DoctrineBatchWriterTaskTest extends TestCase
{
    use RealProcessStateTrait;

    /**
     * @param array<string, mixed> $options
     */
    protected function getTask(array $options = [], ?ManagerRegistry $managerRegistry = null): DoctrineBatchWriterTask
    {
        if (!$managerRegistry instanceof ManagerRegistry) {
            $managerRegistry = $this->createStub(ManagerRegistry::class);
        }
        $task = new DoctrineBatchWriterTask($managerRegistry);

        $task->initialize($this->createState($options));

        return $task;
    }

    public function testExecuteAddsEntityToBatchAndSkipsWhenBatchCountNotReached(): void
    {
        $entity1 = new \stdClass();
        $state = $this->createState([], $entity1);

        $task = $this->getTask(['batch_count' => 2]);

        $task->execute($state);
        $this->assertTrue($state->isSkipped());

        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $this->assertCount(1, (array) $batchProperty->getValue($task));
        $this->assertContains($entity1, (array) $batchProperty->getValue($task));
        $this->assertNull($state->getOutput());
        $this->assertTrue($state->isSkipped());
    }

    public function testExecuteFlushesBatchWhenBatchCountReached(): void
    {
        $entity1 = new \stdClass();
        $entity2 = new \stdClass();

        $state = $this->createState();

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->exactly(2))->method('persist'); // Called for entity1 and entity2
        $entityManager->expects($this->once())->method('flush');

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = $this->getTask(['batch_count' => 2], $managerRegistry);

        // Simulate filling the batch
        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        // Add first entity
        $this->feed($task, $state, $entity1); // batch has 1 entity, not flushed
        $this->assertCount(1, (array) $batchProperty->getValue($task));
        $this->assertContains($entity1, (array) $batchProperty->getValue($task));

        // Add second entity, should trigger flush
        $this->feed($task, $state, $entity2); // batch has 2 entities, should be flushed
        $this->assertCount(0, (array) $batchProperty->getValue($task)); // Batch should be empty after flush
        $this->assertSame([$entity1, $entity2], $state->getOutput());
    }

    public function testFlushWritesTheBatch(): void
    {
        $entity = new \stdClass();
        $state = $this->createState();

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($entity);
        $entityManager->expects($this->once())->method('flush');

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = $this->getTask(['batch_count' => 2], $managerRegistry);

        // The batch is not full: nothing is written until the flush
        $this->feed($task, $state, $entity);
        $this->assertTrue($state->isSkipped());

        $state->reset(true);
        $task->flush($state);
        $this->assertSame([$entity], $state->getOutput());
        $this->assertSame([], (new \ReflectionClass(DoctrineBatchWriterTask::class))->getProperty('batch')->getValue($task));
    }

    public function testFlushWithEmptyBatchSkipsState(): void
    {
        $state = $this->createState();
        $task = $this->getTask();

        $task->flush($state);
        $this->assertTrue($state->isSkipped());
    }

    public function testWriteBatchWithEmptyBatchSkipsState(): void
    {
        $state = $this->createState();

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $task = new DoctrineBatchWriterTask($managerRegistry);

        // Ensure batch is empty
        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $batchProperty->setValue($task, []);

        // Call writeBatch directly
        $writeBatchMethod = $reflection->getMethod('writeBatch');
        $writeBatchMethod->invoke($task, $state);

        $this->assertTrue($state->isSkipped());
    }

    public function testWriteBatchPersistsAndFlushesEntities(): void
    {
        $entity1 = new \stdClass();
        $entity2 = new \stdClass();
        $state = $this->createState();

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->exactly(2))->method('persist'); // Called for entity1 and entity2
        $entityManager->expects($this->once())->method('flush');

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = new DoctrineBatchWriterTask($managerRegistry);

        // Manually set batch
        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $batchProperty->setValue($task, [$entity1, $entity2]);

        // Call writeBatch directly
        $writeBatchMethod = $reflection->getMethod('writeBatch');
        $writeBatchMethod->invoke($task, $state);

        $this->assertFalse($state->isSkipped()); // Should not be skipped if batch is not empty
    }

    public function testWriteBatchClearsBatchAfterFlushing(): void
    {
        $entity = new \stdClass();
        $state = $this->createState();

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = new DoctrineBatchWriterTask($managerRegistry);

        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $batchProperty->setValue($task, [$entity]); // Add an entity to the batch

        // Call writeBatch directly
        $writeBatchMethod = $reflection->getMethod('writeBatch');
        $writeBatchMethod->invoke($task, $state);

        $this->assertCount(0, (array) $batchProperty->getValue($task)); // Batch should be empty
    }

    public function testWriteBatchSetsOutput(): void
    {
        $entity = new \stdClass();
        $state = $this->createState();

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = new DoctrineBatchWriterTask($managerRegistry);

        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $batchProperty->setValue($task, [$entity]); // Add an entity to the batch

        // Call writeBatch directly
        $writeBatchMethod = $reflection->getMethod('writeBatch');
        $writeBatchMethod->invoke($task, $state);

        $this->assertSame([$entity], $state->getOutput());
    }

    public function testFailedBatchIsNotWrittenAgainWithTheNextOne(): void
    {
        $entity1 = new \stdClass();
        $entity2 = new \stdClass();
        $entity3 = new \stdClass();
        $entity4 = new \stdClass();

        $state = $this->createState();

        $persisted = [];
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });
        $entityManager->expects($this->exactly(2))->method('flush')
            ->willReturnOnConsecutiveCalls($this->throwException(new \RuntimeException('Flush failed')), null);
        // The entity manager is closed by Doctrine when the flush fails: nothing to detach
        $entityManager->method('isOpen')->willReturn(false);
        $entityManager->expects($this->never())->method('detach');

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = $this->getTask(['batch_count' => 2], $managerRegistry);
        $batchProperty = (new \ReflectionClass(DoctrineBatchWriterTask::class))->getProperty('batch');

        $this->feed($task, $state, $entity1);
        try {
            $this->feed($task, $state, $entity2);
            $this->fail('The exception of the flush must be rethrown');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Flush failed', $exception->getMessage());
        }
        $this->assertNull($state->getOutput());
        $this->assertSame([], $batchProperty->getValue($task));

        $this->feed($task, $state, $entity3);
        $this->feed($task, $state, $entity4);
        $this->assertSame([$entity3, $entity4], $state->getOutput());
        $this->assertSame([$entity1, $entity2, $entity3, $entity4], $persisted);
        $this->assertSame([], $batchProperty->getValue($task));
    }

    public function testFailedBatchIsDetachedFromTheEntityManagersStillOpen(): void
    {
        $entity1 = new \stdClass();
        $entity2 = new \stdClass();
        $state = $this->createState();

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->exactly(2))->method('persist');
        $entityManager->method('flush')->willThrowException(new \LogicException('Flush failed'));
        $entityManager->method('isOpen')->willReturn(true);
        $entityManager->method('contains')->willReturn(true);
        $detached = [];
        $entityManager->expects($this->exactly(2))->method('detach')
            ->willReturnCallback(static function (object $entity) use (&$detached): void {
                $detached[] = $entity;
            });

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($entityManager);

        $task = new DoctrineBatchWriterTask($managerRegistry);
        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $batchProperty->setValue($task, [$entity1, $entity2]);

        try {
            $reflection->getMethod('writeBatch')->invoke($task, $state);
            $this->fail('The exception of the flush must be rethrown');
        } catch (\LogicException $exception) {
            $this->assertSame('Flush failed', $exception->getMessage());
        }
        $this->assertNull($state->getOutput());
        $this->assertSame([$entity1, $entity2], $detached);
        $this->assertSame([], $batchProperty->getValue($task));
    }

    public function testBatchWithoutEntityManagerIsNotKept(): void
    {
        $entity = new \stdClass();
        $state = $this->createState();

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn(null);

        $task = new DoctrineBatchWriterTask($managerRegistry);
        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $batchProperty->setValue($task, [$entity]);

        try {
            $reflection->getMethod('writeBatch')->invoke($task, $state);
            $this->fail('An UnexpectedValueException must be thrown');
        } catch (\UnexpectedValueException) {
        }
        $this->assertSame([], $batchProperty->getValue($task));
    }

    public function testWriteBatchThrowsExceptionWhenNoManagerFound(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        $entity = new \stdClass();
        $state = $this->createState();

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn(null); // Simulate no manager found

        $task = new DoctrineBatchWriterTask($managerRegistry);

        $reflection = new \ReflectionClass(DoctrineBatchWriterTask::class);
        $batchProperty = $reflection->getProperty('batch');
        $batchProperty->setValue($task, [$entity]); // Add an entity to the batch

        // Call writeBatch directly
        $writeBatchMethod = $reflection->getMethod('writeBatch');
        $writeBatchMethod->invoke($task, $state);
    }

    private function feed(DoctrineBatchWriterTask $task, ProcessState $state, object $entity): void
    {
        $state->reset(true);
        $state->setInput($entity);
        $task->execute($state);
    }
}
