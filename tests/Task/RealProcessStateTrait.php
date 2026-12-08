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

namespace CleverAge\DoctrineProcessBundle\Tests\Task;

use CleverAge\ProcessBundle\Configuration\ProcessConfiguration;
use CleverAge\ProcessBundle\Configuration\TaskConfiguration;
use CleverAge\ProcessBundle\Context\ContextualOptionResolver;
use CleverAge\ProcessBundle\Model\ProcessHistory;
use CleverAge\ProcessBundle\Model\ProcessState;

/**
 * ProcessState is final in cleverage/process-bundle v6.0 and cannot be doubled: build a real one.
 */
trait RealProcessStateTrait
{
    /**
     * @param array<string, mixed> $options the options of the task, resolved by the real ContextualOptionResolver
     */
    private function createState(array $options = [], mixed $input = null, string $taskClass = 'test'): ProcessState
    {
        $processConfiguration = new ProcessConfiguration('test', []);
        $state = new ProcessState($processConfiguration, new ProcessHistory($processConfiguration));
        $state->setContextualOptionResolver(new ContextualOptionResolver());
        $state->setContext([]);
        $state->setTaskConfiguration(new TaskConfiguration('test', $taskClass, $options));
        $state->setInput($input);
        $state->setSkipped(false);

        return $state;
    }
}
