Upgrade Guide
=============

## v4.0

### PHP, Symfony and ProcessBundle versions

PHP 8.2 and Symfony 6.4 are no longer supported: upgrade to PHP 8.3 or later, to Symfony 7.4 or 8.x and to
`cleverage/process-bundle` 6 (see its `UPGRADE.md`) before installing v4.0 (Composer keeps the bundle on v3
otherwise).

### `class_name` option renamed `class`

The `class_name` option of `doctrine_reader` (and of any task extending `AbstractDoctrineQueryTask`) is renamed
`class`, as the `class` option of the core tasks (`denormalizer`, `instantiate`...), without deprecation in 3.x. The
former name fails when the process starts with `The option "class_name" does not exist. Defined options are: …`. Find
it in the processes:

```bash
grep -rn 'class_name:' config/
```

A class extending `AbstractDoctrineQueryTask` reads `$options['class']` (and its `Options` PHPStan type has a `class`
key). The `options` of the context of the "Empty resultset for query" log contain `class` instead of `class_name`:
update a log filter or an alert using it.

### Removal of the code deprecated in 3.x

The deprecations of 3.x are removed: fix the `Since cleverage/doctrine-process-bundle 3.x` notices of your logs before
upgrading.

#### Configuration key

A key under `cleverage_doctrine_process` is rejected (it was ignored with a deprecation since 3.3): `cache:clear` fails
with `Unrecognized option "foo" under "cleverage_doctrine_process"`. The bundle has no configuration: remove the key
(`cleverage_doctrine_process: ~` is still accepted).

#### Tasks and service container

The tasks are private services and their former ids are removed (deprecated aliases since 3.3):

| Removed service id                                              | Class                     | Code                            |
|-----------------------------------------------------------------|---------------------------|---------------------------------|
| `cleverage_doctrine_process.task.database_reader`               | `DatabaseReaderTask`      | `doctrine_database_reader`      |
| `cleverage_doctrine_process.task.database_updater`              | `DatabaseUpdaterTask`     | `doctrine_database_updater`     |
| `cleverage_doctrine_process.task.doctrine_clear_entity_manager` | `ClearEntityManagerTask`  | `doctrine_clear_entity_manager` |
| `cleverage_doctrine_process.task.doctrine_batch_writer`         | `DoctrineBatchWriterTask` | `doctrine_batch_writer`         |
| `cleverage_doctrine_process.task.doctrine_cleaner`              | `DoctrineCleanerTask`     | `doctrine_cleaner`              |
| `cleverage_doctrine_process.task.doctrine_detacher`             | `DoctrineDetacherTask`    | `doctrine_detacher`             |
| `cleverage_doctrine_process.task.doctrine_reader`               | `DoctrineReaderTask`      | `doctrine_reader`               |
| `cleverage_doctrine_process.task.doctrine_refresher`            | `DoctrineRefresherTask`   | `doctrine_refresher`            |
| `cleverage_doctrine_process.task.doctrine_remover`              | `DoctrineRemoverTask`     | `doctrine_remover`              |
| `cleverage_doctrine_process.task.doctrine_writer`               | `DoctrineWriterTask`      | `doctrine_writer`               |

Reference them by their code in the processes (`task: doctrine_reader`). `$container->get(DoctrineReaderTask::class)`
fails: use dependency injection, or in a functional test the test container (`static::getContainer()->get()`).

#### Constructor of `DatabaseUpdaterTask`

The arguments of the constructor of `DatabaseUpdaterTask` are in the same order as those of `DatabaseReaderTask` and
`DoctrineReaderTask`: `(LoggerInterface $logger, ManagerRegistry $doctrine)` instead of `($doctrine, $logger)`. A
service definition or a `new DatabaseUpdaterTask(...)` passing them by position fails with a `TypeError`: swap them, or
pass them by name (`$logger`, `$doctrine`), which is unchanged.

The service definitions of `DatabaseReaderTask`, `DatabaseUpdaterTask` and `DoctrineReaderTask` give these arguments by
name: a compiler pass of your application reading or replacing them by index (`replaceArgument(0, ...)`) fails with
`The argument "0" doesn't exist`, use their names (`replaceArgument('$logger', ...)`).

#### Final classes

The tasks (`DatabaseReaderTask`, `DatabaseUpdaterTask`, `ClearEntityManagerTask`, `DoctrineBatchWriterTask`,
`DoctrineCleanerTask`, `DoctrineDetacherTask`, `DoctrineReaderTask`, `DoctrineRefresherTask`, `DoctrineRemoverTask`,
`DoctrineWriterTask`) and `CleverAgeDoctrineProcessBundle` are `final` (`@final since 3.3`): a class extending one of
them fails with `Class ... cannot extend final class ...`, and PHPUnit can no longer create a mock or a stub of them.
Extend `AbstractDoctrineTask` or `AbstractDoctrineQueryTask` (which stay open) to write your own task, and build the
real tasks in your tests.

## v3.3

Unless stated otherwise, the deprecations below trigger a notice (`Since cleverage/doctrine-process-bundle 3.3: ...`)
and will be removed in 4.0.

### Dependencies

- `cleverage/process-bundle` `^5.4` is required: follow its
  [upgrade guide](https://github.com/cleverage/process-bundle/blob/main/UPGRADE.md#v54).
- `doctrine/doctrine-migrations-bundle` is no longer required (suggested): require it in your application if you use
  it.

### Configuration key

The configuration key of the bundle is `cleverage_doctrine_process`: `clever_age_doctrine_process` is no longer
recognized. The bundle has no configuration, so remove the key: configuring one under `cleverage_doctrine_process` is
deprecated (the keys were ignored), it will be rejected in 4.0.

### Task codes and service ids

Reference the tasks by their code instead of their service:

```yaml
tasks:
    read:
        # Before (deprecated)
        service: '@CleverAge\DoctrineProcessBundle\Task\EntityManager\DoctrineReaderTask'
        # After
        task: doctrine_reader
```

| Former service id (deprecated alias)                             | Class                     | Code                            |
|------------------------------------------------------------------|---------------------------|---------------------------------|
| `cleverage_doctrine_process.task.database_reader`                | `DatabaseReaderTask`      | `doctrine_database_reader`      |
| `cleverage_doctrine_process.task.database_updater`               | `DatabaseUpdaterTask`     | `doctrine_database_updater`     |
| `cleverage_doctrine_process.task.doctrine_clear_entity_manager`  | `ClearEntityManagerTask`  | `doctrine_clear_entity_manager` |
| `cleverage_doctrine_process.task.doctrine_batch_writer`          | `DoctrineBatchWriterTask` | `doctrine_batch_writer`         |
| `cleverage_doctrine_process.task.doctrine_cleaner`               | `DoctrineCleanerTask`     | `doctrine_cleaner`              |
| `cleverage_doctrine_process.task.doctrine_detacher`              | `DoctrineDetacherTask`    | `doctrine_detacher`             |
| `cleverage_doctrine_process.task.doctrine_reader`                | `DoctrineReaderTask`      | `doctrine_reader`               |
| `cleverage_doctrine_process.task.doctrine_refresher`             | `DoctrineRefresherTask`   | `doctrine_refresher`            |
| `cleverage_doctrine_process.task.doctrine_remover`               | `DoctrineRemoverTask`     | `doctrine_remover`              |
| `cleverage_doctrine_process.task.doctrine_writer`                | `DoctrineWriterTask`      | `doctrine_writer`               |

The service id of the tasks is their class name. Fetching them from the service container (`$container->get()`) is
deprecated: they will be private in 4.0.

### Final classes

The concrete tasks and `CleverAgeDoctrineProcessBundle` are marked `@final`, they will be `final` in 4.0 (extending
them triggers a deprecation with the Symfony `DebugClassLoader`). `AbstractDoctrineTask` and `AbstractDoctrineQueryTask`
stay open. `CleverAgeDoctrineProcessExtension` is `@internal`.

### Exceptions

The bundle throws exceptions implementing `ProcessExceptionInterface` of the process bundle, extending the SPL
exceptions thrown before: existing `catch` blocks keep working.

## v3.0

### PHP, Symfony and ProcessBundle versions

PHP 8.1 and Symfony 7.3 are no longer supported: upgrade to PHP 8.2 or later, to Symfony 6.4, 7.4 or 8.x and to
`cleverage/process-bundle` 5 (see its `UPGRADE.md`) before installing v3.0 (Composer keeps the bundle on v2
otherwise). Doctrine ORM 2.20 or 3.5+, DoctrineBundle 2.18 or 3.1+, DoctrineMigrationsBundle 3.7+ and
`doctrine/common` 3.5+ are required. There is no other change for the applications.
