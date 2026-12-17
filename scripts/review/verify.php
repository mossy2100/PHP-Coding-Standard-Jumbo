<?php

/**
 * Records and checks the reproductions behind a Jumbo review's findings, and drafts its report, for the `review-jumbo`
 * skill.
 *
 * Usage:
 *   php scripts/review/verify.php record --work=<folder> --id=<finding id> [--tool=phpcs|phpcbf]
 *       [--about=<code>,<code>] <file> [-- <extra arguments for the tool>]
 *   php scripts/review/verify.php check <report folder> [--last=<report folder>]
 *   php scripts/review/verify.php report <report folder>
 *
 * Exit codes: 0 if all is well, 1 if `check` found a changed result or a regression, 2 if the request was wrong.
 */

declare(strict_types=1);

use Jumbo\Review\ReportBuilder;
use Jumbo\Review\ToolRunner;
use Jumbo\Review\Verifier;

require_once __DIR__ . '/ReportBuilder.php';
require_once __DIR__ . '/ReportReader.php';
require_once __DIR__ . '/ToolRunner.php';
require_once __DIR__ . '/Verifier.php';

/** @var list<string> $argv */
$args = array_slice($argv, 1);
$command = array_shift($args);

// Everything after -- is for the tool.
$separator = array_search('--', $args, true);
$toolArgs = $separator !== false ? array_slice($args, $separator + 1) : [];
$args = $separator !== false ? array_slice($args, 0, $separator) : $args;

$options = [];
$paths = [];
foreach ($args as $arg) {
    if (preg_match('/^--(\w+)=(.*)$/s', $arg, $matches) === 1) {
        $options[$matches[1]] = $matches[2];
    } else {
        $paths[] = $arg;
    }
}

try {
    $allowed = match ($command) {
        'record' => ['work', 'id', 'tool', 'about'],
        'check' => ['last'],
        'report' => [],
        default => throw new InvalidArgumentException('The command must be record, check, or report.'),
    };
    $unknown = array_diff(array_keys($options), $allowed);
    if ($unknown !== []) {
        throw new InvalidArgumentException("{$command} has no option --" . implode(' or --', $unknown) . '.');
    }
    if (count($paths) !== 1) {
        throw new InvalidArgumentException("{$command} needs exactly one path, but got " . count($paths) . '.');
    }

    if ($command === 'report') {
        echo new ReportBuilder()->build(rtrim($paths[0], '/'));
        exit(0);
    }

    $verifier = new Verifier(new ToolRunner());

    if ($command === 'record') {
        $about = array_values(array_filter(array_map(trim(...), explode(',', $options['about'] ?? ''))));
        echo $verifier->record(
            rtrim($options['work'] ?? '', '/'),
            $options['id'] ?? '',
            $options['tool'] ?? 'phpcs',
            $paths[0],
            $about,
            $toolArgs,
        ) . "\n";
        exit(0);
    }

    $last = isset($options['last']) ? rtrim($options['last'], '/') : null;
    $result = $verifier->check(rtrim($paths[0], '/'), $last);
    echo $result['summary'];
    exit($result['isClean'] ? 0 : 1);
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, "{$e->getMessage()}\n");
    exit(2);
}
