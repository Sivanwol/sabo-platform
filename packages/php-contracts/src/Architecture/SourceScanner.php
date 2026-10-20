<?php

namespace Sabo\Contracts\Architecture;

/**
 * Token scans used by architecture tests. ponytail: regex, not a PHP parser.
 */
final class SourceScanner
{
    /**
     * Methods whose docblock has no description sentence.
     *
     * @return list<string>
     */
    public static function missingDocblocks(string $source): array
    {
        $missing = [];
        if (preg_match_all('/(?:public|protected)\s+function\s+(\w+)/', $source, $methods, PREG_OFFSET_CAPTURE)) {
            foreach ($methods[0] as $index => [$signature, $offset]) {
                $name = $methods[1][$index][0];
                $before = substr($source, max(0, $offset - 400), min(400, $offset));
                if (! preg_match('/\/\*\*[\s\S]*?[A-Za-z\x{0590}-\x{05FF}][\s\S]*?\*\/\s*$/u', $before)) {
                    $missing[] = $name;
                }
            }
        }

        return $missing;
    }

    /**
     * True when ProcessLog::begin appears before the first if.
     */
    public static function beginsBeforeBranch(string $source): bool
    {
        $begin = strpos($source, '->begin(');
        $branch = strpos($source, 'if (');
        if ($begin === false) {
            return false;
        }

        return $branch === false || $begin < $branch;
    }
}
