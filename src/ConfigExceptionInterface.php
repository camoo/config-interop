<?php

declare(strict_types=1);

namespace ConfigInterop;

use Throwable;

/**
 * Marker interface for exceptions caused by configuration access or processing.
 *
 * Implement this interface on exceptions that are thrown when configuration
 * cannot be retrieved, validated, or otherwise handled correctly.
 */
interface ConfigExceptionInterface extends Throwable
{
}
