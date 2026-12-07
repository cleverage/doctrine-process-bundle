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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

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

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->tag('monolog.logger', ['channel' => 'cleverage_process_task']);

    $services->set(DatabaseReaderTask::class)
        ->share(false)
        ->args([
            '$logger' => service('logger'),
            '$doctrine' => service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_database_reader']);

    $services->set(DatabaseUpdaterTask::class)
        ->share(false)
        ->args([
            '$logger' => service('logger'),
            '$doctrine' => service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_database_updater']);

    $services->set(ClearEntityManagerTask::class)
        ->share(false)
        ->args([
            service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_clear_entity_manager']);

    $services->set(DoctrineBatchWriterTask::class)
        ->share(false)
        ->args([
            service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_batch_writer']);

    $services->set(DoctrineCleanerTask::class)
        ->share(false)
        ->args([
            service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_cleaner']);

    $services->set(DoctrineDetacherTask::class)
        ->share(false)
        ->args([
            service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_detacher']);

    $services->set(DoctrineReaderTask::class)
        ->share(false)
        ->args([
            '$logger' => service('logger'),
            '$doctrine' => service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_reader']);

    $services->set(DoctrineRefresherTask::class)
        ->share(false)
        ->args([
            service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_refresher']);

    $services->set(DoctrineRemoverTask::class)
        ->share(false)
        ->args([
            service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_remover']);

    $services->set(DoctrineWriterTask::class)
        ->share(false)
        ->args([
            service('doctrine'),
        ])
        ->tag('cleverage.task', ['code' => 'doctrine_writer']);
};
