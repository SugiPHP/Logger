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
class FileLogger extends AbstractLogger implements LoggerInterface
{
    use AbstractLoggerTrait;

    /**
     * The filename usually with the path and the extension.
     * Set to empty to send logs into default error log (default)
     *
     * @var string
     */
    private $filename = ''; // default is standard error log

    /**
     * Opened file handler.
     *
     * @var resource|false|null
     */
    private $file = null;

    /**
     * Constructor.
     * Config settings can be passed as an array:
     * $config = [
     *    'filename' => 'path/to/file.log',
     *    'format' => '[{datetime}] [{level}] {message} {context}',
     *    'dateFormat' => 'Y-m-d H:i:s',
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
        if (isset($config['filename']) && is_string($config['filename'])) {
            $this->setFileName($config['filename']);
        }
        $this->setFormat(
            isset($config['format']) && is_string($config['format'])
                ? $config['format']
                : '[{datetime}] [{level}] {message} {context}'
        );
        if (isset($config['dateFormat']) && is_string($config['dateFormat'])) {
            $this->setDateFormat($config['dateFormat']);
        }
        if (isset($config['level']) && is_string($config['level'])) {
            $this->setLevel($config['level']);
        }
        if (isset($config['eol']) && is_string($config['eol'])) {
            $this->setEol($config['eol']);
        }
        if (isset($config['interpolatePlaceholders'])) {
            $this->setInterpolatePlaceholders(boolval($config['interpolatePlaceholders']));
        }
        if (isset($config['removeInterpolatedContext'])) {
            $this->setRemoveInterpolatedContext(boolval($config['removeInterpolatedContext']));
        }
    }

    public function __destruct()
    {
        if ($this->file) {
            fclose($this->file);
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
        $filename = $this->getFileName();
        if (!$filename) {
            error_log($formattedMessage);
            return ;
        }

        // if the file has never been opened
        if (is_null($this->file)) {
            set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
                // mark as not available
                $this->file = false;
                // Log that we cannot open the file
                error_log("The log file cannot be opened!");
                return true;
            }, E_WARNING);
            $this->file = fopen($filename, 'a');
            restore_error_handler();
        }

        // if the log file is not available
        if (!$this->file) {
            // log to the standard log end exit
            error_log($formattedMessage);
            return ;
        }

        $res = fwrite($this->file, $formattedMessage . $this->eol);
        if (false === $res) {
            // log to the standard log
            error_log("Could not write to log {$filename} message: {$formattedMessage}");
        }
    }

    /**
     * Returns the filename of the log file.
     * Empty means standard error log.
     *
     * @return string
     */
    public function getFileName(): string
    {
        return $this->filename;
    }

    /**
     * Sets the name of the file optionally with the full path and the extension.
     * When the parameter is empty or missing the default error log will be used.
     *
     * @param string $filename
     */
    public function setFileName($filename = ''): void
    {
        if ($this->file !== null) {
            if ($this->file !== false) {
                fclose($this->file);
            }
            $this->file = null;
        }

        $this->filename = (string) $filename;
    }
}
