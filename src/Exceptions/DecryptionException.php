<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

use RuntimeException;

/**
 * The ciphertext does not open under the key.
 */
final class DecryptionException extends RuntimeException {}
