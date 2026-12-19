<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A backup file that cannot be restored. The message is shown to the user.
 */
class BackupException extends RuntimeException {}
