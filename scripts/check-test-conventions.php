<?php
/**
 * Reject temporary work-history identifiers in permanent tests.
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

/** @return list<string> */
function identifierSegments(string $identifier): array
{
    $spaced = preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', ' ', $identifier) ?? $identifier;
    $segments = preg_split('/[^A-Za-z0-9]+/', $spaced, -1, PREG_SPLIT_NO_EMPTY);

    return is_array($segments) ? array_values(array_map('strtolower', $segments)) : [];
}

function forbiddenTestIdentifier(string $identifier): bool
{
    $segments = identifierSegments($identifier);
    foreach ($segments as $segment) {
        if (preg_match('/^(?:pr|a)\d+(?:\d+)?$/', $segment) === 1) {
            return true;
        }
        if (in_array($segment, ['audit', 'debt', 'amendment', 'miscellaneous'], true)) {
            return true;
        }
    }
    for ($index = 0, $count = count($segments) - 1; $index < $count; $index++) {
        if ($segments[$index] === 'batch' && ctype_digit($segments[$index + 1])) {
            return true;
        }
        if (in_array($segments[$index] . '-' . $segments[$index + 1], ['regression-batch', 'fix-batch', 'other-tests'], true)) {
            return true;
        }
    }

    return false;
}

/** @return list<string> */
function phpIdentifiers(string $source): array
{
    $tokens = token_get_all($source);
    $identifiers = [];
    $declarations = [T_CLASS, T_INTERFACE, T_TRAIT, T_FUNCTION];
    if (defined('T_ENUM')) {
        $declarations[] = T_ENUM;
    }
    foreach ($tokens as $index => $token) {
        if (!is_array($token) || !in_array($token[0], $declarations, true)) {
            continue;
        }
        for ($next = $index + 1, $count = count($tokens); $next < $count; $next++) {
            $candidate = $tokens[$next];
            if (is_array($candidate) && in_array($candidate[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            if (is_string($candidate) && $candidate === '&') {
                continue;
            }
            if (is_array($candidate) && $candidate[0] === T_STRING) {
                $identifiers[] = $candidate[1];
            }
            break;
        }
    }

    return $identifiers;
}

$packageRoot = dirname(__DIR__);
$testRoot = $packageRoot . '/tests';
$violations = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($testRoot, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $extension = strtolower($file->getExtension());
    if (!in_array($extension, ['php', 'js', 'mjs', 'cjs'], true)) {
        continue;
    }
    $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($packageRoot) + 1));
    $identifiers = [pathinfo($relative, PATHINFO_FILENAME)];
    $source = file_get_contents($file->getPathname());
    if (!is_string($source)) {
        throw new RuntimeException("Unable to read {$relative}.");
    }
    if ($extension === 'php') {
        array_push($identifiers, ...phpIdentifiers($source));
    } elseif (preg_match_all('/\b(?:test|it|describe)\s*\(\s*(["\'])(.+?)\1/s', $source, $matches) > 0) {
        array_push($identifiers, ...$matches[2]);
    }
    foreach ($identifiers as $identifier) {
        if (forbiddenTestIdentifier($identifier)) {
            $violations[] = "{$relative}: {$identifier}";
        }
    }
}

if ($violations !== []) {
    sort($violations);
    fwrite(STDERR, "Permanent tests must use behavior-oriented names; work-history identifiers belong in .internal/audit/.\n");
    fwrite(STDERR, implode("\n", $violations) . "\n");
    exit(1);
}

fwrite(STDOUT, "Test convention guard passed.\n");
