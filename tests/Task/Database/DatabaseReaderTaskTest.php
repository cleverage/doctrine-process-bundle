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

use CleverAge\DoctrineProcessBundle\Task\Database\DatabaseReaderTask;
use CleverAge\DoctrineProcessBundle\Tests\Task\RealProcessStateTrait;
use CleverAge\ProcessBundle\Model\ProcessState;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Result;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

#[CoversClass(DatabaseReaderTask::class)]
class DatabaseReaderTaskTest extends TestCase
{
    use RealProcessStateTrait;

    private LoggerInterface $logger;
    private ManagerRegistry&Stub $doctrine;

    protected function setUp(): void
    {
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->doctrine = $this->createStub(ManagerRegistry::class);
    }

    public function testExecute(): void
    {
        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table',
            'limit' => null,
            'offset' => null,
            'paginate' => null,
            'input_as_params' => false,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $resultData = ['id' => 1, 'name' => 'test'];
        $result = $this->createStub(Result::class);
        $result->method('fetchAssociative')->willReturnOnConsecutiveCalls($resultData, false);

        $connection = $this->createStub(Connection::class);
        $connection->method('executeQuery')->willReturn($result);

        $state = $this->createState($options);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $task->initialize($state);
        $task->execute($state);

        $this->assertSame($resultData, $state->getOutput());
    }

    public function testExecuteWithPagination(): void
    {
        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table',
            'limit' => null,
            'offset' => null,
            'paginate' => 2,
            'input_as_params' => false,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $resultData1 = ['id' => 1, 'name' => 'test1'];
        $resultData2 = ['id' => 2, 'name' => 'test2'];
        $result = $this->createStub(Result::class);
        $result->method('fetchAssociative')->willReturnOnConsecutiveCalls($resultData1, $resultData2, false);

        $connection = $this->createStub(Connection::class);
        $connection->method('executeQuery')->willReturn($result);

        $state = $this->createState($options);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $task->initialize($state);
        $task->execute($state);

        $this->assertSame([$resultData1, $resultData2], $state->getOutput());
    }

    public function testExecuteWithPaginationDoesNotLoseRows(): void
    {
        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table',
            'limit' => null,
            'offset' => null,
            'paginate' => 2,
            'input_as_params' => false,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $resultData1 = ['id' => 1, 'name' => 'test1'];
        $resultData2 = ['id' => 2, 'name' => 'test2'];
        $resultData3 = ['id' => 3, 'name' => 'test3'];
        $result = $this->createStub(Result::class);
        $result->method('fetchAssociative')->willReturnOnConsecutiveCalls($resultData1, $resultData2, $resultData3, false, false);

        $connection = $this->createStub(Connection::class);
        $connection->method('executeQuery')->willReturn($result);

        $state = $this->createState($options);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $outputs = [];
        $task->initialize($state);
        $task->execute($state);
        $outputs[] = $state->getOutput();
        self::assertTrue($task->next($state));
        $task->execute($state);
        $outputs[] = $state->getOutput();
        self::assertFalse($task->next($state));

        self::assertSame([[$resultData1, $resultData2], [$resultData3]], $outputs);
    }

    public function testFinalize(): void
    {
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $state = $this->createState();

        $result = $this->createMock(Result::class);
        $result->expects($this->once())->method('free');

        $reflection = new \ReflectionClass(DatabaseReaderTask::class);
        $statementProperty = $reflection->getProperty('statement');
        $statementProperty->setValue($task, $result);

        $task->finalize($state);
    }

    public function testExecuteWithEmptyResult(): void
    {
        $logger = $this->createMock(LoggerInterface::class); // Use createMock to assert on logger
        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table',
            'limit' => null,
            'offset' => null,
            'paginate' => null,
            'input_as_params' => false,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $result = $this->createStub(Result::class);
        $result->method('fetchAssociative')->willReturn(false);

        $connection = $this->createStub(Connection::class);
        $connection->method('executeQuery')->willReturn($result);

        $state = $this->createState($options);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($logger, $this->doctrine);
        $logger->expects($this->once())->method('log')->with(LogLevel::WARNING, 'Empty resultset for query', ['options' => $options]);

        $task->initialize($state);
        $task->execute($state);

        $this->assertTrue($state->isSkipped());
    }

    public function testExecuteWithInputAsParams(): void
    {
        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table WHERE id = :id',
            'limit' => null,
            'offset' => null,
            'paginate' => null,
            'input_as_params' => true,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $resultData = ['id' => 1, 'name' => 'test'];
        $result = $this->createStub(Result::class);
        $result->method('fetchAssociative')->willReturnOnConsecutiveCalls($resultData, false);

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('executeQuery')->with($options['sql'], ['id' => 1], $options['types'])->willReturn($result);

        $state = $this->createState($options, ['id' => 1]);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $task->initialize($state);
        $task->execute($state);

        $this->assertSame($resultData, $state->getOutput());
    }

    public function testNext(): void
    {
        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table',
            'limit' => null,
            'offset' => null,
            'paginate' => null,
            'input_as_params' => false,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $resultData1 = ['id' => 1, 'name' => 'test1'];
        $resultData2 = ['id' => 2, 'name' => 'test2'];
        $result = $this->createStub(Result::class);
        $result->method('fetchAssociative')->willReturnOnConsecutiveCalls($resultData1, $resultData2, false, false);

        $connection = $this->createStub(Connection::class);
        $connection->method('executeQuery')->willReturn($result);

        $state = $this->createState($options);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $task->initialize($state);

        $task->execute($state);
        $this->assertSame($resultData1, $state->getOutput());

        // The statement is now initialized, we can test next()
        $this->assertTrue($task->next($state));
        $this->assertFalse($task->next($state));
    }

    public function testInitializeStatementWithSql(): void
    {
        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table',
            'limit' => null,
            'offset' => null,
            'paginate' => null,
            'input_as_params' => false,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('executeQuery')->with($options['sql'], [], [])->willReturn($this->createStub(Result::class));

        $state = $this->createState($options);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $this->callInitializeStatement($task, $state);
    }

    public function testInitializeStatementWithoutSql(): void
    {
        $options = [
            'table' => 'my_table',
            'sql' => null,
            'limit' => 10,
            'offset' => 5,
            'paginate' => null,
            'input_as_params' => false,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects($this->once())->method('select')->with('tbl.*')->willReturnSelf();
        $qb->expects($this->once())->method('from')->with('my_table', 'tbl')->willReturnSelf();
        $qb->expects($this->once())->method('setMaxResults')->with(10)->willReturnSelf();
        $qb->expects($this->once())->method('setFirstResult')->with(5)->willReturnSelf();
        $qb->expects($this->once())->method('getSQL')->willReturn('SELECT tbl.* FROM my_table LIMIT 10 OFFSET 5');

        $connection = $this->createMock(Connection::class);
        $connection->method('createQueryBuilder')->willReturn($qb);
        $connection->expects($this->once())->method('executeQuery')->with('SELECT tbl.* FROM my_table LIMIT 10 OFFSET 5', [], [])->willReturn($this->createStub(Result::class));

        $state = $this->createState($options);
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $this->callInitializeStatement($task, $state);
    }

    public function testInitializeStatementWithInvalidParams(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        $options = [
            'table' => 'my_table',
            'sql' => 'SELECT * FROM my_table',
            'limit' => null,
            'offset' => null,
            'paginate' => null,
            'input_as_params' => true,
            'params' => [],
            'types' => [],
            'empty_log_level' => LogLevel::WARNING,
            'connection' => null,
        ];

        $connection = $this->createStub(Connection::class);

        $state = $this->createState($options, 'not an array');
        $this->doctrine->method('getConnection')->willReturn($connection);
        $task = new DatabaseReaderTask($this->logger, $this->doctrine);

        $this->callInitializeStatement($task, $state);
    }

    private function callInitializeStatement(DatabaseReaderTask $task, ProcessState $state): Result
    {
        $reflection = new \ReflectionClass(DatabaseReaderTask::class);
        $method = $reflection->getMethod('initializeStatement');

        /** @var Result $result */
        $result = $method->invoke($task, $state);

        return $result;
    }
}
