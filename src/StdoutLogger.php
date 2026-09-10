<?php

declare(strict_types=1);

namespace SugiPHP\Logger;

use Psr\Log\LoggerInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\InvalidArgumentException;
use Stringable;

/**
 * Logger that implements PSR-3 LoggerInterface
 */
class StdoutLogger extends AbstractLogger implements LoggerInterface
{
    use AbstractLoggerTrait;

    /**
     * Constructor.
     * Config settings can be passed as an array:
     * $config = [
     *    'filename' => 'path/to/file.log',
     *    'format' => '[{level}] {message} {context}',
     *    'level' => 'debug',
     *    'eol' => "\n",
     *    'interpolatePlaceholders' => true,
     *    'removeInterpolatedContext' => true,
     * ];
     *
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [])
    {
        if (isset($config['format']) && is_string($config['format'])) {
            $this->setFormat($config['format']);
        }
        if (isset($config['level']) && is_string($config['level'])) {
            $this->setLevel($config['level']);
        }
        $this->setEol(
            isset($config['eol']) && is_string($config['eol'])
                ? $config['eol']
                : PHP_EOL
        );
        if (isset($config['interpolatePlaceholders'])) {
            $this->setInterpolatePlaceholders(boolval($config['interpolatePlaceholders']));
        }
        if (isset($config['removeInterpolatedContext'])) {
            $this->setRemoveInterpolatedContext(boolval($config['removeInterpolatedContext']));
        }
    }

    /**
     * Logs with an arbitrary level.
     *
     * @param string|int $level
     * @param string $message
     * @param mixed[] $context
     *
     * @throws InvalidArgumentException
     */
    public function log($level, Stringable|string $message, array $context = []): void
    {
        $level = $this->levelName($level);

        if (!static::checkThreshold($level, $this->logLevel)) {
            return ;
        }

        /** @var array<string, mixed> $context */
        $formattedMessage = $this->formatMessage($level, $message, $context);

        echo (string) $formattedMessage . $this->eol;
    }
}
