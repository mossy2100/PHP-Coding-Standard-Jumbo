<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Config;

/**
 * Helper class for reading PHP_CodeSniffer's configuration settings.
 */
class ConfigHelper
{
    /**
     * Get the lowest PHP version the project supports, from PHP_CodeSniffer's `php_version` setting, as in
     * `--runtime-set php_version 80500` or `<config name="php_version" value="80500"/>`.
     *
     * Without the setting, the version isn't known. The PHP running PHP_CodeSniffer may be newer than the project's
     * lowest, so it isn't assumed, and a rule that needs a newer PHP is skipped.
     *
     * @return ?int The version, as PHP_VERSION_ID gives it, such as 80400, or null if it isn't set.
     */
    public static function minimumPhpVersion(): ?int
    {
        $version = Config::getConfigData('php_version');

        return is_numeric($version) ? (int) $version : null;
    }
}
