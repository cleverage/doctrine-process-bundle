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

namespace CleverAge\DoctrineProcessBundle\Tests\DependencyInjection;

use CleverAge\DoctrineProcessBundle\DependencyInjection\CleverAgeDoctrineProcessExtension;
use CleverAge\DoctrineProcessBundle\DependencyInjection\Configuration;
use CleverAge\DoctrineProcessBundle\Task\Database\DatabaseReaderTask;
use CleverAge\DoctrineProcessBundle\Task\Database\DatabaseUpdaterTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\ClearEntityManagerTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineBatchWriterTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineCleanerTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineDetacherTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineReaderTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineRefresherTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineRemoverTask;
use CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineWriterTask;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Yaml\Yaml;

#[CoversClass(CleverAgeDoctrineProcessExtension::class)]
#[CoversClass(Configuration::class)]
class CleverAgeDoctrineProcessExtensionTest extends TestCase
{
    public function testEveryServiceDefinitionFileIsLoaded(): void
    {
        $container = new ContainerBuilder();
        (new CleverAgeDoctrineProcessExtension())->load([], $container);

        $files = glob(\dirname(__DIR__, 2).'/config/services/*.yaml');
        self::assertIsArray($files);
        self::assertNotEmpty($files);
        foreach ($files as $file) {
            $config = Yaml::parseFile($file, Yaml::PARSE_CUSTOM_TAGS);
            self::assertIsArray($config);
            if (!isset($config['services'])) {
                continue;
            }
            self::assertIsArray($config['services']);
            foreach (array_keys($config['services']) as $id) {
                if ('_defaults' === $id) {
                    continue;
                }
                if (str_ends_with((string) $id, '\\')) {
                    // Resource: at least one service registered under the namespace prefix
                    $registered = array_filter(
                        array_keys($container->getDefinitions()),
                        static fn (string $definitionId): bool => str_starts_with($definitionId, (string) $id)
                    );
                    self::assertNotEmpty($registered, \sprintf('No service registered for the "%s" resource of %s', $id, basename($file)));
                    continue;
                }
                self::assertTrue($container->has((string) $id), \sprintf('Service "%s" of %s is not registered', $id, basename($file)));
            }
        }
    }

    /**
     * @return iterable<string, array{class-string, string}>
     */
    public static function provideTasks(): iterable
    {
        yield 'database_reader' => [DatabaseReaderTask::class, 'doctrine_database_reader'];
        yield 'database_updater' => [DatabaseUpdaterTask::class, 'doctrine_database_updater'];
        yield 'doctrine_clear_entity_manager' => [ClearEntityManagerTask::class, 'doctrine_clear_entity_manager'];
        yield 'doctrine_batch_writer' => [DoctrineBatchWriterTask::class, 'doctrine_batch_writer'];
        yield 'doctrine_cleaner' => [DoctrineCleanerTask::class, 'doctrine_cleaner'];
        yield 'doctrine_detacher' => [DoctrineDetacherTask::class, 'doctrine_detacher'];
        yield 'doctrine_reader' => [DoctrineReaderTask::class, 'doctrine_reader'];
        yield 'doctrine_refresher' => [DoctrineRefresherTask::class, 'doctrine_refresher'];
        yield 'doctrine_remover' => [DoctrineRemoverTask::class, 'doctrine_remover'];
        yield 'doctrine_writer' => [DoctrineWriterTask::class, 'doctrine_writer'];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideTasks')]
    public function testTaskIsRegistered(string $class, string $code): void
    {
        $container = new ContainerBuilder();
        (new CleverAgeDoctrineProcessExtension())->load([], $container);

        // The class name is the service id
        $definition = $container->getDefinition($class);
        // Tasks are stateful: each process execution must get its own instance
        self::assertFalse($definition->isShared());
        // Logged in the process tasks channel
        self::assertSame([['channel' => 'cleverage_process_task']], $definition->getTag('monolog.logger'));
        // Referenced by its code in the process configurations (task: <code>)
        self::assertSame([['code' => $code]], $definition->getTag('cleverage.task'));
        // Private: fetched through the task registry only
        self::assertFalse($definition->isPublic());
        self::assertFalse($definition->hasTag('container.private'));
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function provideLoggedTasks(): iterable
    {
        yield 'database_reader' => [DatabaseReaderTask::class];
        yield 'database_updater' => [DatabaseUpdaterTask::class];
        yield 'doctrine_reader' => [DoctrineReaderTask::class];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideLoggedTasks')]
    public function testLoggerIsInjected(string $class): void
    {
        $container = new ContainerBuilder();
        (new CleverAgeDoctrineProcessExtension())->load([], $container);

        $arguments = $container->getDefinition($class)->getArguments();
        // Named arguments: the order of the constructor arguments does not matter
        self::assertSame(['$logger', '$doctrine'], array_keys($arguments));
        self::assertInstanceOf(Reference::class, $arguments['$logger']);
        // The "channel" of the "monolog.logger" tag only applies to a reference to the "logger" service
        self::assertSame('logger', (string) $arguments['$logger']);
        self::assertInstanceOf(Reference::class, $arguments['$doctrine']);
        self::assertSame('doctrine', (string) $arguments['$doctrine']);
    }

    public function testEveryTaskIsTested(): void
    {
        $container = new ContainerBuilder();
        (new CleverAgeDoctrineProcessExtension())->load([], $container);

        $ids = array_filter(
            array_keys($container->getDefinitions()),
            static fn (string $id): bool => str_starts_with($id, 'CleverAge\\DoctrineProcessBundle\\Task\\')
        );
        self::assertEqualsCanonicalizing(array_column(iterator_to_array(self::provideTasks()), 0), array_values($ids));

        // Every task has its own code, prefixed by the bridge name
        $codes = array_column(iterator_to_array(self::provideTasks()), 1);
        self::assertSame($codes, array_unique($codes));
        foreach ($codes as $code) {
            self::assertStringStartsWith('doctrine_', $code);
        }

        // The former ids, removed in 4.0
        self::assertSame([], array_filter(
            array_keys($container->getAliases()),
            static fn (string $id): bool => str_starts_with($id, 'cleverage_doctrine_process.')
        ));
    }

    public function testConfigurationKeysAreRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unrecognized option "foo" under "cleverage_doctrine_process"');

        (new CleverAgeDoctrineProcessExtension())->load([[], ['foo' => true]], new ContainerBuilder());
    }

    public function testEmptyConfigurationIsAccepted(): void
    {
        $container = new ContainerBuilder();
        (new CleverAgeDoctrineProcessExtension())->load([[], []], $container);

        self::assertTrue($container->hasDefinition(DoctrineReaderTask::class));
    }

    public function testConfigurationHasNoOption(): void
    {
        $configuration = (new CleverAgeDoctrineProcessExtension())->getConfiguration([], new ContainerBuilder());

        self::assertInstanceOf(Configuration::class, $configuration);
        self::assertSame('cleverage_doctrine_process', $configuration->getConfigTreeBuilder()->buildTree()->getName());
    }
}
