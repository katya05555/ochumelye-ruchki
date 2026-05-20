<?php

declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Usage: php scripts/check-coverage.php <clover.xml> <minPercent>\n");
    exit(1);
}

$coverageFile = $argv[1];
$minPercent = (float) $argv[2];

if (! file_exists($coverageFile)) {
    fwrite(STDERR, "Coverage file not found: {$coverageFile}\n");
    exit(1);
}

$coverageXml = simplexml_load_file($coverageFile);

if ($coverageXml === false) {
    fwrite(STDERR, "Cannot read coverage XML file.\n");
    exit(1);
}

$metrics = $coverageXml->project->metrics;
$statements = (int) $metrics['statements'];
$coveredStatements = (int) $metrics['coveredstatements'];

if ($statements === 0) {
    fwrite(STDERR, "Coverage report contains zero statements.\n");
    exit(1);
}

$coveragePercent = ($coveredStatements / $statements) * 100;
$roundedCoverage = round($coveragePercent, 2);

echo "Code coverage: {$roundedCoverage}%\n";

if ($coveragePercent < $minPercent) {
    fwrite(STDERR, "Coverage is below required threshold: {$minPercent}%\n");
    exit(1);
}

echo "Coverage gate passed. Required minimum: {$minPercent}%\n";
