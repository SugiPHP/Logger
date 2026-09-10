<?php

declare(strict_types=1);

namespace SugiPHP\Logger;

use Psr\Log\LogLevel;
use Psr\Log\InvalidArgumentException;
use Stringable;
use DateTimeImmutable;

/**
 * Shared level handling, interpolation and message formatting logic for the
 * PSR-3 loggers in this package (FileLogger, StdoutLogger).
 *
 * @phpstan-ignore-next-line trait.unused
 */
trait AbstractLoggerTrait
{
    /**
     * @var array<string>
     */
    protected static array $levels = [
        LogLevel::EMERGENCY, // 'emergency'
        LogLevel::ALERT,     // 'alert'
        LogLevel::CRITICAL,  // 'critical'
        LogLevel::ERROR,     // 'error'
        LogLevel::WARNING,   // 'warning'
        LogLevel::NOTICE,    // 'notice'
        LogLevel::INFO,      // 'info'
        LogLevel::DEBUG      // 'debug'
    ];

    /**
     * Log line format.
     *
     * @var string
     */
    private $logFormat = '[{level}] {message} {context}';

    /**
     * Level threshold. Default level is "debug", which means to log everything.
     *
     * @var string
     */
    private $logLevel = 'debug';

    /**
     * Date format used for {datetime} and for interpolated DateTimeInterface values.
     *
     * @var string
     */
    private $dateFormat = 'Y-m-d H:i:s';

    /**
     * Interpolate placeholders in the message.
     * Placeholders are {key} and will be replaced with the value from the context.
     * If the key is not found in the context, the placeholder will be left as is.
     * If the value is an array, it will be converted to a JSON.
     * If the value is a DateTimeInterface object, it will be converted to a string with `dateFormat` format.
     * If the `removeInterpolatedContext` is set to true, the interpolated context will be removed from the context.
     *
     * @var bool
     */
    private $interpolatePlaceholders = true;

    /**
     * Remove interpolated context from the context.
     *
     * @var bool
     */
    private $removeInterpolatedContext = true;

    /**
     * End of line appended after each log line.
     *
     * @var string
     */
    private $eol = "\n";

    /**
     * Sets the line ending appended after each log line.
     *
     * @param string $eol
     */
    public function setEol($eol): void
    {
        $this->eol = $eol;
    }

    /**
     * Returns the line ending appended after each log line.
     *
     * @return string
     */
    public function getEol(): string
    {
        return $this->eol;
    }

    /**
     * Set Log Level Threshold.
     *
     * @param string|int $level
     *
     * @throws InvalidArgumentException
     */
    public function setLevel($level): void
    {
        $this->logLevel = $this->levelName($level);
    }

    /**
     * Returns PSR-3 log level.
     *
     * @return string
     */
    public function getLevel(): string
    {
        return $this->logLevel;
    }

    /**
     * Sets Log Format
     *
     * @param string $format
     */
    public function setFormat($format): void
    {
        if (!$format) {
            throw new InvalidArgumentException('Log format cannot be empty!');
        }

        $this->logFormat = $format;
    }

    /**
     * Returns Log Format
     *
     * @return string
     */
    public function getFormat(): string
    {
        return $this->logFormat;
    }

    /**
     * Sets date format that will be used when formating message ({datetime} parameter)
     * and interpolated DateTimeInterface context values.
     *
     * @param string $format
     *
     * @throws InvalidArgumentException On empty format
     */
    public function setDateFormat(string $format): void
    {
        if (!$format) {
            throw new InvalidArgumentException('Date format cannot be empty');
        }

        $this->dateFormat = $format;
    }

    /**
     * Returns the date format that will be used when formating message ({datetime} parameter)
     * and interpolated DateTimeInterface context values.
     *
     * @return string
     */
    public function getDateFormat(): string
    {
        return $this->dateFormat;
    }

    /**
     * Returns the PSR-3 logging level name.
     *
     * @param string|int $level
     *
     * @return string|false
     */
    public static function getLevelName(string|int $level): string|false
    {
        if (is_integer($level) && array_key_exists($level, static::$levels)) {
            return static::$levels[$level];
        }

        $level = strtolower((string) $level);

        return in_array($level, static::$levels) ? $level : false;
    }

    /**
     * Sets the flag that determines if the placeholders will be interpolated.
     * If set to false the placeholders will be left as is.
     * Default is true.
     *
     * @param boolean $interpolate
     */
    public function setInterpolatePlaceholders(bool $interpolate): self
    {
        $this->interpolatePlaceholders = $interpolate;

        return $this;
    }

    public function getInterpolatePlaceholders(): bool
    {
        return $this->interpolatePlaceholders;
    }

    public function setRemoveInterpolatedContext(bool $remove): self
    {
        $this->removeInterpolatedContext = $remove;

        return $this;
    }

    public function getRemoveInterpolatedContext(): bool
    {
        return $this->removeInterpolatedContext;
    }

    /**
     * Checks level is above log level threshold
     *
     * @param string $level
     * @param string $threshold
     *
     * @return boolean
     */
    public static function checkThreshold(string $level, string $threshold): bool
    {
        return array_search($threshold, static::$levels) >= array_search($level, static::$levels);
    }

    /**
     * Interpolates context values into the message placeholders.
     *
     * @param string|Stringable $message
     * @param array<string, mixed> $context
     * @param array<string, mixed> $unprocessedContext
     *
     * @return string
     */
    public function interpolate(string|Stringable $message, array $context, array &$unprocessedContext = []): string
    {
        $message = (string) $message;
        $unprocessedContext = $context;
        $re = '/{([a-zA-Z0-9_\.]+)}/';
        $callback = function (array $matches) use ($context, &$unprocessedContext): string {
            $key = isset($matches[1]) && is_string($matches[1]) ? $matches[1] : '';
            if (isset($context[$key]) === false) {
                return isset($matches[0]) && is_string($matches[0]) ? $matches[0] : '';
            }
            unset($unprocessedContext[$key]);
            $value = $context[$key];
            if ($value instanceof \DateTimeInterface) {
                return $value->format($this->getDateFormat());
            }
            if (is_array($value)) {
                $json = json_encode($value);
                return $json ?: '';
            }
            if (is_string($value)) {
                return $value;
            }
            if (is_numeric($value)) {
                return (string) $value;
            }
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }
            if (is_object($value) && method_exists($value, '__toString')) {
                return (string) $value;
            }
            return '[' . gettype($value) . ']';
        };
        $result = preg_replace_callback($re, $callback, $message);
        return $result ?? $message;
    }

    /**
     * Returns the PSR-3 logging level name.
     */
    private function levelName(string|int $level): string
    {
        $name = $this->getLevelName($level);
        if (!$name) {
            throw new InvalidArgumentException("Log level '{$level}' is invalid!");
        }

        return $name;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function formatMessage(string $level, string|Stringable $message, array $context): string
    {
        $unprocessedContext = [];
        if ($this->interpolatePlaceholders && (count($context) > 0) && (strpos((string) $message, '{') !== false)) {
            $message = $this->interpolate($message, $context, $unprocessedContext);
            if ($this->removeInterpolatedContext) {
                $context = $unprocessedContext;
            }
        }

        $date = new DateTimeImmutable();
        $msg = $this->logFormat;
        $msg = str_replace(
            [
                '{datetime}',
                '{level}',
                '{LEVEL}',
                '{message}',
                '{context}'
            ],
            [
                $date->format($this->dateFormat),
                $level,
                strtoupper($level),
                (string) $message,
                ($context) ? (json_encode($context) ?: '') : '',
            ],
            $msg
        );

        return $msg;
    }
}
