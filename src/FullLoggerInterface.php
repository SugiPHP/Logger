<?php

declare(strict_types=1);

namespace SugiPHP\Logger;

use Psr\Log\LoggerInterface;
use Psr\Log\LoggerAwareInterface;

interface FullLoggerInterface extends LoggerInterface, LoggerAwareInterface
{
}
