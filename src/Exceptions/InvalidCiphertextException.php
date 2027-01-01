<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

use InvalidArgumentException;

/**
 * The ciphertext is not valid base64, or is shorter than an IV and a tag.
 */
final class InvalidCiphertextException extends InvalidArgumentException {}
