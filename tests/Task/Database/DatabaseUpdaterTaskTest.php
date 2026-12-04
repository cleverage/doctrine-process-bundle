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

namespace CleverAge\DoctrineProcessBundle\Tests\Task\Database;

use CleverAge\DoctrineProcessBundle\Task\Database\DatabaseUpdaterTask;
use CleverAge\DoctrineProcessBundle\Tests\Task\RealProcessStateTrait;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(DatabaseUpdaterTask::class)]
class DatabaseUpdaterTaskTest extends TestCase
{
    use RealProcessStateTrait;

    public function testExecute(): void
    {
        $doctrine = $this->createStub(ManagerRegistry::class);
        $logger = $this->createStub(LoggerInterface::class);
        $options = [
            'sql' => 'UPDATE my_table SET name = :name WHERE id = :id',
            'input_as_params' => false,
            'params' => ['id' => 1, 'name' => 'test'],
            'types' => [],
            'connection' => null,
        ];

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('executeStatement')
            ->with($options['sql'], $options['params'], $options['types'])
            ->willReturn(1);

        $state = $this->createState($options);
        $doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseUpdaterTask($doctrine, $logger);

        $task->initialize($state);
        $task->execute($state);

        $this->assertSame(1, $state->getOutput());
    }

    public function testExecuteWithInputAsParams(): void
    {
        $doctrine = $this->createStub(ManagerRegistry::class);
        $logger = $this->createStub(LoggerInterface::class);
        $options = [
            'sql' => 'UPDATE my_table SET name = :name WHERE id = :id',
            'input_as_params' => true,
            'params' => [],
            'types' => [],
            'connection' => null,
        ];

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('executeStatement')
            ->with($options['sql'], ['id' => 1, 'name' => 'test'], $options['types'])
            ->willReturn(1);

        $state = $this->createState($options, ['id' => 1, 'name' => 'test']);
        $doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseUpdaterTask($doctrine, $logger);

        $task->initialize($state);
        $task->execute($state);

        $this->assertSame(1, $state->getOutput());
    }

    public function testExecuteWithInvalidParams(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        $doctrine = $this->createStub(ManagerRegistry::class);
        $logger = $this->createStub(LoggerInterface::class);
        $options = [
            'sql' => 'UPDATE my_table SET name = :name WHERE id = :id',
            'input_as_params' => true,
            'params' => [],
            'types' => [],
            'connection' => null,
        ];

        $connection = $this->createStub(Connection::class);

        $state = $this->createState($options, 'not an array');
        $doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseUpdaterTask($doctrine, $logger);

        $task->initialize($state);
        $task->execute($state);
    }
}
