<?php

declare(strict_types=1);

namespace ConfigInterop;

/**
 * Exception for invalid configuration prefixes.
 *
 * This interface should be implemented by exceptions thrown when a provided
 * prefix does not satisfy the constraints required by the implementation, such
 * as an unsupported format, empty value, or otherwise unusable prefix.
 */
interface InvalidPrefixExceptionInterface extends ConfigExceptionInterface
{
}
