<?php

declare(strict_types=1);

namespace Example;

use Example\Text\Formatter;
use Example\Text\Parser;

/**
 * Every sniff that measures an indent reads the same setting.
 */
final class JumboTwoSpaces
{
  /**
   * The label, with hooks over several lines.
   */
  public string $label {
    get {
      return strtoupper($this->name);
    }
  }

  /**
   * Create the example.
   *
   * @param string $name The name.
   */
  public function __construct(private string $name) {}

  /**
   * Add the values, as a sum too long for one line.
   *
   * @param int $firstValueToAdd The first value.
   * @param int $secondValueToAdd The second value.
   * @return int The total.
   */
  public function add(int $firstValueToAdd, int $secondValueToAdd): int
  {
    $total = $firstValueToAdd + $secondValueToAdd + $firstValueToAdd * $secondValueToAdd + $firstValueToAdd
      - $secondValueToAdd;
    $text = <<<EOT
      Total: {$total}
      EOT;
    $result = Formatter::create($text)
      ->withParser(new Parser())
      ->withPrefixAndSuffix('A long enough prefix to need a chain', 'and a suffix to go with it, too')
      ->format();
    $values = [
      'result' => 'A value too long to share a line with its key, so the string is split over two lines, and the second'
        . ' is indented once.',
    ];

    return $total + strlen($result) + count($values);
  }

  /**
   * Check the values, in a condition too long for one line.
   *
   * @param int $firstValueToCheck The first value.
   * @param int $secondValueToCheck The second value.
   * @return bool True if neither is the limit.
   */
  public function isAllowed(int $firstValueToCheck, int $secondValueToCheck): bool
  {
    if (
      $firstValueToCheck === 1000000000000000000
      || $secondValueToCheck === 2000000000000000000 + $firstValueToCheck * $secondValueToCheck
    ) {
      echo 'Not allowed.';

      return false;
    }

    return true;
  }
}
