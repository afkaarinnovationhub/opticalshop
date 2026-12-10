<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Services\CsvImporter;

/**
 * CSV import wizard: 1) upload  2) map columns  3) preview & validate  4) confirm.
 * Nothing is written to the database before step 4.
 */
final class ImportController extends Controller
{
    private const DIR = BASE_DIR . '/storage/imports';
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function index(): void
    {
        $this->view('import/index', ['title' => 'Import data', 'pending' => Session::get('import')]);
    }

    /** CSV template download. */
    public function template(string $type): void
    {
        $type = preg_replace('/\.csv$/', '', $type);
        if (!isset(CsvImporter::TYPES[$type])) {
            $this->notFound();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mwo-' . $type . '-template.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens UTF-8 correctly
        foreach (CsvImporter::template($type) as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    public function upload(): void
    {
        $type = (string) input('type', '');
        if (!isset(CsvImporter::TYPES[$type])) {
            flash('error', 'Choose what you are importing.');
            redirect('/import');
        }
        $branchId = $this->requireBranch('/import');

        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            flash('error', 'Choose a CSV file to upload.');
            redirect('/import');
        }
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($ext, ['csv', 'txt'], true) || !in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'text/x-csv', 'application/vnd.ms-excel', 'application/octet-stream'], true)) {
            flash('error', 'Only .csv files are accepted. In Excel use File → Save As → "CSV UTF-8 (Comma delimited)".');
            redirect('/import');
        }
        if ($f['size'] > self::MAX_BYTES) {
            flash('error', 'File is larger than 5 MB. Split it into smaller files.');
            redirect('/import');
        }

        $this->discardPending();
        if (!is_dir(self::DIR)) {
            mkdir(self::DIR, 0775, true);
        }
        $name = bin2hex(random_bytes(16)) . '.csv';
        move_uploaded_file($f['tmp_name'], self::DIR . '/' . $name);

        [$headers, $rows] = CsvImporter::read(self::DIR . '/' . $name);
        if (!$headers || !$rows) {
            @unlink(self::DIR . '/' . $name);
            flash('error', 'The file is empty or has only a header row.');
            redirect('/import');
        }
        if (count($rows) > CsvImporter::MAX_ROWS) {
            @unlink(self::DIR . '/' . $name);
            flash('error', 'The file has more than ' . CsvImporter::MAX_ROWS . ' rows. Split it into smaller files.');
            redirect('/import');
        }

        Session::set('import', [
            'type'      => $type,
            'file'      => $name,
            'original'  => mb_substr((string) $f['name'], 0, 100),
            'branch_id' => $branchId,
            'rows'      => count($rows),
            'mapping'   => CsvImporter::guessMapping($type, $headers),
            'options'   => [],
        ]);
        redirect('/import/map');
    }

    public function map(): void
    {
        $imp = $this->pending();
        [$headers, $rows] = CsvImporter::read(self::DIR . '/' . $imp['file']);
        $this->view('import/map', [
            'title'   => 'Import · map columns',
            'imp'     => $imp,
            'headers' => $headers,
            'sample'  => array_slice($rows, 0, 3),
            'fields'  => CsvImporter::fields($imp['type']),
        ]);
    }

    /** Save the mapping, then show the validated preview. */
    public function saveMap(): void
    {
        $imp = $this->pending();
        [$headers] = CsvImporter::read(self::DIR . '/' . $imp['file']);
        $map = [];
        $missing = [];
        foreach (CsvImporter::fields($imp['type']) as $key => [$label, $required]) {
            $col = $_POST['map'][$key] ?? '';
            $map[$key] = ($col !== '' && ctype_digit((string) $col) && (int) $col < count($headers)) ? (int) $col : null;
            if ($required && $map[$key] === null) {
                $missing[] = $label;
            }
        }
        $imp['mapping'] = $map;
        $imp['options'] = ['allow_duplicates' => (bool) input('allow_duplicates')];
        Session::set('import', $imp);
        if ($missing) {
            flash('error', 'Choose a column for: ' . implode(', ', $missing) . '.');
            redirect('/import/map');
        }
        redirect('/import/preview');
    }

    public function preview(): void
    {
        $imp = $this->pending();
        [, $rows] = CsvImporter::read(self::DIR . '/' . $imp['file']);
        $result = CsvImporter::validate($imp['type'], $rows, $imp['mapping'], $imp['options']);
        $bad = array_values(array_filter($result, fn ($r) => $r['errors']));
        $this->view('import/preview', [
            'title'  => 'Import · preview',
            'imp'    => $imp,
            'result' => $result,
            'bad'    => $bad,
            'valid'  => count($result) - count($bad),
            'branch' => Branch::find((int) $imp['branch_id']),
            'fields' => CsvImporter::fields($imp['type']),
        ]);
    }

    public function run(): void
    {
        $imp = $this->pending();
        [, $rows] = CsvImporter::read(self::DIR . '/' . $imp['file']);
        $result = CsvImporter::validate($imp['type'], $rows, $imp['mapping'], $imp['options']); // re-validate, never trust preview
        $skipped = count(array_filter($result, fn ($r) => $r['errors']));
        if (count($result) === $skipped) {
            flash('error', 'There are no valid rows to import.');
            redirect('/import/preview');
        }
        try {
            $n = CsvImporter::import($imp['type'], $result, (int) $imp['branch_id']);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Import failed: ' . $e->getMessage());
            flash('error', 'Import failed and nothing was saved: ' . $e->getMessage());
            redirect('/import/preview');
            return;
        }
        AuditLog::log('import.' . $imp['type'], 'import', null, [
            'file' => $imp['original'], 'imported' => $n, 'skipped' => $skipped,
        ], (int) $imp['branch_id']);
        $this->discardPending();
        flash('success', "Imported $n " . $imp['type'] . ($skipped ? " ($skipped rows with errors skipped)" : '') . '.');
        redirect($imp['type'] === 'customers' ? '/customers' : '/products');
    }

    public function cancel(): void
    {
        $this->discardPending();
        flash('info', 'Import cancelled. Nothing was saved.');
        redirect('/import');
    }

    private function pending(): array
    {
        $imp = Session::get('import');
        if (!$imp || !is_file(self::DIR . '/' . $imp['file'])) {
            Session::forget('import');
            flash('warning', 'Upload a file to start an import.');
            redirect('/import');
        }
        // The import always goes to the branch selected when the file was uploaded
        // (shown on the preview page), even if the admin switches branch meanwhile.
        return $imp;
    }

    private function discardPending(): void
    {
        $imp = Session::get('import');
        if ($imp && preg_match('/^[a-f0-9]{32}\.csv$/', (string) $imp['file'])) {
            @unlink(self::DIR . '/' . $imp['file']);
        }
        Session::forget('import');
    }
}
