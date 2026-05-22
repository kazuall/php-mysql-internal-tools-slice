<?php
declare(strict_types=1);

/**
 * Import CSV -> table `transactions`.
 *
 * Usage:
 *   php src/import.php data/demo/sample_transactions.csv
 *
 * Contract:
 *   - German CSV: semicolon delimiter, comma decimal separator.
 *   - Idempotent: importing the same CSV twice does not duplicate rows.
 *   - source_hash = SHA256(booking_date|description|amount_cents).
 *   - Reads the CSV unchanged and writes rows to MySQL.
 *   - source_file is stored as basename only.
 *   - If the input path contains private/, logs must show counts only.
 */

require __DIR__ . '/db.php';

if ($argc < 2) {
    fwrite(STDERR, "Usage: php src/import.php <csv-file>\n");
    exit(1);
}

$csvPath = $argv[1];
$normalizedPath = str_replace('\\', '/', $csvPath);
$isPrivate = str_contains($normalizedPath, 'private/');
$sourceFile = basename($csvPath);
// WHY: Windows paths use "\" and Linux paths use "/".
// Normalizing lets the privacy check work in both environments.
// PITFALL: storing/logging the full path could expose local private folders.

if (!is_readable($csvPath)) {
    $shownPath = $isPrivate ? $sourceFile : $csvPath;
    fwrite(STDERR, "Cannot read CSV: {$shownPath}\n");
    exit(1);
}

$pdo = db();
$insert = $pdo->prepare(
    'INSERT INTO transactions
        (booking_date, description, amount_cents, currency, source_file, source_hash)
     VALUES
        (:booking_date, :description, :amount_cents, :currency, :source_file, :source_hash)'
);
// WHY: prepared statements keep SQL and data separate.
// This protects against SQL injection and avoids quoting bugs with apostrophes.
// PITFALL: never concatenate CSV fields into SQL, even for demo data.

$imported = 0;
$skipped = 0;
$errors = 0;

$file = fopen($csvPath, 'rb');
if ($file === false) {
    $shownPath = $isPrivate ? $sourceFile : $csvPath;
    fwrite(STDERR, "Cannot open CSV: {$shownPath}\n");
    exit(1);
}

try {
    $header = fgetcsv($file, 0, ';');
    $expectedHeader = ['Buchungsdatum', 'Beschreibung', 'Betrag', 'Waehrung'];
    // WHY: the importer accepts exactly one known CSV shape.
    // A strict header check fails fast instead of importing shifted columns.
    // TRADE-OFF: less flexible, but much easier to defend in an interview.

    if ($header !== $expectedHeader) {
        if ($isPrivate) {
            fwrite(STDERR, "header mismatch\n");
        } else {
            $got = is_array($header) ? implode(';', $header) : 'empty file';
            fwrite(STDERR, "Unexpected CSV header. Expected: " . implode(';', $expectedHeader) . " | Got: {$got}\n");
        }
        exit(1);
    }

    $lineNumber = 1;
    while (($row = fgetcsv($file, 0, ';')) !== false) {
        $lineNumber++;

        try {
            if (count($row) !== 4) {
                throw new RuntimeException('wrong column count');
            }

            [$date, $description, $rawAmount, $currency] = $row;

            $amountForFloat = str_replace(',', '.', $rawAmount);
            $amountCents = (int) round((float) $amountForFloat * 100);
            // WHY: German CSV uses "," as decimal separator, MySQL stores cents as BIGINT.
            // round() before (int) avoids classic float truncation errors.
            // PITFALL: (int) (1.10 * 100) can become 109 without round().

            $sourceHash = hash('sha256', "{$date}|{$description}|{$amountCents}");
            // WHY: this hash is the idempotence key.
            // Re-importing the same transaction hits the UNIQUE source_hash constraint.
            // The "|" separator avoids accidental joins like "AB"+"CD" vs "A"+"BCD".

            $insert->execute([
                'booking_date' => $date,
                'description' => $description,
                'amount_cents' => $amountCents,
                'currency' => $currency,
                'source_file' => $sourceFile,
                'source_hash' => $sourceHash,
            ]);
            // WHY: source_file is basename only, never a full path.
            // This keeps private/inbox locations out of the database.
            // PITFALL: absolute paths often contain user names or client/project names.

            $imported++;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $skipped++;
                continue;
            }
            // WHY: SQLSTATE 23000 means an integrity constraint failed.
            // Here that is expected for duplicate source_hash, so it becomes "skipped".
            // Other PDO errors stay real errors and are counted separately.

            $errors++;
            if (!$isPrivate) {
                fwrite(STDERR, "Line {$lineNumber}: database error ({$e->getCode()})\n");
            }
        } catch (Throwable $e) {
            $errors++;
            if (!$isPrivate) {
                fwrite(STDERR, "Line {$lineNumber}: {$e->getMessage()}\n");
            }
        }
    }
} finally {
    fclose($file);
    // WHY: finally always runs, even after validation failures.
    // It keeps the file handle lifecycle explicit for a Python reader too.
}

echo "Imported: {$imported} | Skipped: {$skipped} | Errors: {$errors}\n";
