<?php
declare(strict_types=1);

namespace App\Core;

/** Thrown when the app cannot connect to MySQL (server stopped, wrong credentials, missing DB). */
final class DatabaseUnavailableException extends \RuntimeException
{
}
