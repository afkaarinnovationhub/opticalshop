<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Eyeglass prescription rules: parsing, validation and display formatting.
 *
 * Grid per eye (od = right, os = left):
 *   dv (distance) and nv (near) rows: sph, cyl, axis, va
 *   add: one value per eye
 * Plus ipd (binocular PD) or pd_right/pd_left (mono PD).
 *
 * Ranges (step 0.25): SPH -20..+20, CYL -6..+6, ADD +0.75..+3.50.
 * AXIS 1..180 (whole number) - required when CYL is not 0.
 * IPD 50..80 mm. 0.00 is shown as "PL" (plano). Signs are always shown.
 */
final class Prescription
{
    public const EYES = ['od' => 'Right (OD)', 'os' => 'Left (OS)'];
    public const ROWS = ['dv' => 'Distance (DV)', 'nv' => 'Near (NV)'];

    public const RECOMMENDATIONS = [
        'single_vision' => 'Single vision',
        'bifocal'       => 'Bifocal',
        'progressive'   => 'Progressive',
        'reading'       => 'Reading',
        'other'         => 'Other',
    ];

    private const LIMITS = [
        'sph' => [-20.0, 20.0, 'SPH'],
        'cyl' => [-6.0, 6.0, 'CYL'],
        'add' => [0.75, 3.50, 'ADD'],
    ];

    /** All prescription column names in the exams table. */
    public static function fields(): array
    {
        $f = [];
        foreach (array_keys(self::EYES) as $eye) {
            foreach (array_keys(self::ROWS) as $row) {
                foreach (['sph', 'cyl', 'axis', 'va'] as $col) {
                    $f[] = "{$eye}_{$row}_{$col}";
                }
            }
            $f[] = "{$eye}_add";
        }
        return array_merge($f, ['ipd', 'pd_right', 'pd_left']);
    }

    /**
     * Validate raw form input.
     * @return array{0: array, 1: array} [clean values keyed by column, errors keyed by column]
     */
    public static function validate(array $in): array
    {
        $out = [];
        $err = [];

        foreach (array_keys(self::EYES) as $eye) {
            foreach (array_keys(self::ROWS) as $row) {
                $p = "{$eye}_{$row}_";
                $sph = self::power($in[$p . 'sph'] ?? '', 'sph', $err, $p . 'sph');
                $cyl = self::power($in[$p . 'cyl'] ?? '', 'cyl', $err, $p . 'cyl');
                $axisRaw = trim((string) ($in[$p . 'axis'] ?? ''));
                $va = trim((string) ($in[$p . 'va'] ?? ''));

                // CYL without SPH means plano sphere.
                if ($sph === null && $cyl !== null && !isset($err[$p . 'sph'])) {
                    $sph = 0.0;
                }

                $axis = null;
                if ($cyl !== null && abs($cyl) > 0.001) {
                    if ($axisRaw === '') {
                        $err[$p . 'axis'] = 'AXIS is required when CYL is not 0.';
                    } elseif (!ctype_digit($axisRaw) || (int) $axisRaw < 1 || (int) $axisRaw > 180) {
                        $err[$p . 'axis'] = 'AXIS must be a whole number from 1 to 180.';
                    } else {
                        $axis = (int) $axisRaw;
                    }
                } elseif ($axisRaw !== '' && $cyl === null && !isset($err[$p . 'cyl'])) {
                    $err[$p . 'cyl'] = 'Enter CYL for this AXIS (or clear the AXIS).';
                }
                // CYL = 0 (or PL): axis has no meaning, so it is dropped.

                if (mb_strlen($va) > 10) {
                    $err[$p . 'va'] = 'VA is too long (max 10 characters).';
                }

                $out[$p . 'sph'] = $sph;
                $out[$p . 'cyl'] = $cyl;
                $out[$p . 'axis'] = $axis;
                $out[$p . 'va'] = $va === '' ? null : $va;
            }
            $out["{$eye}_add"] = self::power($in["{$eye}_add"] ?? '', 'add', $err, "{$eye}_add");
        }

        // Pupillary distance
        $out['ipd'] = self::mm($in['ipd'] ?? '', 50, 80, 'IPD', $err, 'ipd');
        $out['pd_right'] = self::mm($in['pd_right'] ?? '', 20, 45, 'Right PD', $err, 'pd_right');
        $out['pd_left'] = self::mm($in['pd_left'] ?? '', 20, 45, 'Left PD', $err, 'pd_left');
        if (($out['pd_right'] === null) !== ($out['pd_left'] === null) && !isset($err['pd_right']) && !isset($err['pd_left'])) {
            $err[$out['pd_right'] === null ? 'pd_right' : 'pd_left'] = 'Enter both right and left mono PD.';
        }

        // At least one power must be entered (use PL for plano).
        $hasPower = false;
        foreach ($out as $k => $v) {
            if ($v !== null && preg_match('/_(sph|cyl|add)$/', $k)) {
                $hasPower = true;
                break;
            }
        }
        if (!$hasPower && !$err) {
            $err['rx'] = 'Enter at least one prescription value (type PL for plano).';
        }

        return [$out, $err];
    }

    /** Parse a lens power ("-1.25", "+0.5", "PL", "1,75"). Returns float, or null when blank/invalid. */
    private static function power($raw, string $type, array &$err, string $field): ?float
    {
        $s = strtoupper(trim(str_replace([',', '−', '–'], ['.', '-', '-'], (string) $raw)));
        if ($s === '') {
            return null;
        }
        if ($s === 'PL' || $s === 'PLANO') {
            $s = '0';
        }
        [$min, $max, $label] = self::LIMITS[$type];
        if (!preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $s)) {
            $err[$field] = "$label must be a number such as -1.25 or +2.00.";
            return null;
        }
        $v = (float) $s;
        if ($type === 'add' && abs($v) < 0.001) {
            return null; // ADD of 0 = no add
        }
        if ($v < $min - 0.0001 || $v > $max + 0.0001) {
            $err[$field] = sprintf('%s must be between %s and %s.', $label, self::fmt($min), self::fmt($max));
            return null;
        }
        if (((int) round($v * 100)) % 25 !== 0) {
            $err[$field] = "$label must be in 0.25 steps.";
            return null;
        }
        return round($v, 2);
    }

    private static function mm($raw, float $min, float $max, string $label, array &$err, string $field): ?float
    {
        $s = trim(str_replace(',', '.', (string) $raw));
        if ($s === '') {
            return null;
        }
        if (!is_numeric($s) || (float) $s < $min || (float) $s > $max) {
            $err[$field] = "$label must be between $min and $max mm.";
            return null;
        }
        return round((float) $s, 1);
    }

    private static function fmt(float $v): string
    {
        return ($v > 0 ? '+' : ($v < 0 ? '-' : '')) . number_format(abs($v), 2);
    }

    // ------------------------------------------------------------------ display

    /** Power for display: "PL", "+1.25", "−0.50" (true minus sign), "" when not measured. */
    public static function show($v): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $f = (float) $v;
        if (abs($f) < 0.001) {
            return 'PL';
        }
        return ($f > 0 ? '+' : '−') . number_format(abs($f), 2);
    }

    /** Power for an input field (ASCII sign so it can be re-submitted). */
    public static function input($v): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $f = (float) $v;
        return abs($f) < 0.001 ? 'PL' : (($f > 0 ? '+' : '-') . number_format(abs($f), 2));
    }

    public static function axis($v): string
    {
        return ($v === null || $v === '') ? '' : (string) (int) $v . '°';
    }

    public static function mmShow($v): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $f = (float) $v;
        return (fmod($f, 1.0) == 0.0 ? (string) (int) $f : number_format($f, 1)) . ' mm';
    }

    /** Does this exam have any value in the given row ('dv' / 'nv') for either eye? */
    public static function rowHasData(array $exam, string $row): bool
    {
        foreach (array_keys(self::EYES) as $eye) {
            foreach (['sph', 'cyl', 'axis', 'va'] as $col) {
                $v = $exam["{$eye}_{$row}_{$col}"] ?? null;
                if ($v !== null && $v !== '') {
                    return true;
                }
            }
        }
        return false;
    }

    public static function hasAdd(array $exam): bool
    {
        return ($exam['od_add'] ?? null) !== null || ($exam['os_add'] ?? null) !== null;
    }

    /** "IPD 64 mm" or "R 32 mm / L 31.5 mm". */
    public static function pdSummary(array $exam): string
    {
        $parts = [];
        if ($exam['ipd'] !== null) {
            $parts[] = 'IPD ' . self::mmShow($exam['ipd']);
        }
        if ($exam['pd_right'] !== null) {
            $parts[] = 'R ' . self::mmShow($exam['pd_right']) . ' / L ' . self::mmShow($exam['pd_left']);
        }
        return implode(' · ', $parts);
    }

    /** Short one-line Rx for lists: "R −1.25/−0.50×90  L −1.00  ADD +2.00" */
    public static function summary(array $exam): string
    {
        $out = [];
        foreach (['od' => 'R', 'os' => 'L'] as $eye => $label) {
            $sph = $exam["{$eye}_dv_sph"] ?? $exam["{$eye}_nv_sph"] ?? null;
            $row = ($exam["{$eye}_dv_sph"] ?? null) !== null ? 'dv' : 'nv';
            if ($sph === null) {
                continue;
            }
            $s = "$label " . self::show($sph);
            if (($exam["{$eye}_{$row}_cyl"] ?? null) !== null && abs((float) $exam["{$eye}_{$row}_cyl"]) > 0.001) {
                $s .= '/' . self::show($exam["{$eye}_{$row}_cyl"]) . '×' . (int) $exam["{$eye}_{$row}_axis"];
            }
            $out[] = $s;
        }
        $add = $exam['od_add'] ?? $exam['os_add'] ?? null;
        if ($add !== null) {
            $out[] = 'ADD ' . self::show($add);
        }
        return implode('   ', $out);
    }
}
