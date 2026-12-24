<?php

namespace Wexample\PhpBehavior\Enum;

/**
 * What a node answers: done and true, done and false, or not done yet — a
 * task that lasts, which an evaluator with memory resumes where it left it.
 * Read here in a trace a tree's evaluator wrote (wexample-behavior).
 */
enum BehaviorStatus: string
{
    case SUCCESS = 'success';

    case FAILURE = 'failure';

    case RUNNING = 'running';
}
