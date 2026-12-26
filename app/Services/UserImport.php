<?php

namespace App\Services;

use App\Models\{Courier, Shipper, User, Warehouse};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV\Reader as Csv;
use OpenSpout\Reader\XLSX\Reader as Xlsx;

/**
 * Brings users over from another system. No passwords are read: managers are created
 * disabled with a random password until an admin sets one.
 */
class UserImport
{
    public const COLUMNS = ['Type', 'Name', 'Mobile', 'Email', 'Warehouse', 'Member Code', 'Status'];
    public const MAX_ROWS = 5000;

    /** @return array{created: int, skipped: array<int, string>} */
    public function run(string $path, string $ext): array
    {
        $reader = $ext === 'csv' ? new Csv() : new Xlsx();
        $reader->open($path);
        $created = 0;
        $skipped = [];
        $map = null;
        $n = 0;
        try {
            DB::transaction(function () use ($reader, &$created, &$skipped, &$map, &$n) {
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        $n++;
                        $cells = array_map(fn ($c) => $this->text($c->getValue()), $row->getCells());
                        if ($map === null) {
                            $map = [];
                            foreach ($cells as $i => $title) {
                                $map[mb_strtolower(trim($title, " \t\u{FEFF}"))] = $i;
                            }
                            if (!isset($map['type'], $map['name'])) {
                                $skipped[1] = 'The file needs at least the Type and Name columns.';
                                return;
                            }
                            continue;
                        }
                        if ($n > self::MAX_ROWS + 1) {
                            $skipped[$n] = 'Only ' . self::MAX_ROWS . ' rows per file.';
                            return;
                        }
                        if (implode('', $cells) === '') continue;
                        $v = [];
                        foreach (self::COLUMNS as $c) $v[$c] = mb_substr(trim($cells[$map[mb_strtolower($c)] ?? -1] ?? ''), 0, 190);
                        $problem = $this->one($v);
                        if ($problem) $skipped[$n] = $problem;
                        else $created++;
                    }
                    break;
                }
            });
        } finally {
            $reader->close();
        }
        return compact('created', 'skipped');
    }

    private function one(array $v): ?string
    {
        $type = mb_strtolower($v['Type']);
        $model = ['courier' => Courier::class, 'shipper' => Shipper::class, 'manager' => User::class][$type] ?? null;
        if (!$model) return 'Type must be courier, shipper or manager';
        if ($v['Name'] === '') return 'Name is missing';
        $code = $v['Member Code'] ?: null;
        $mobile = app(Excel::class)->mobile($v['Mobile']) ?: null;
        $email = filter_var($v['Email'], FILTER_VALIDATE_EMAIL) ? mb_strtolower($v['Email']) : null;
        $active = !preg_match('/dis|inactive|not|غير|موقوف/iu', $v['Status']);
        $warehouse = $v['Warehouse'] !== '' ? Warehouse::firstOrCreate(['name' => $v['Warehouse']])->id : null;

        if ($code && $model::where('member_code', $code)->exists()) return 'Already imported (same member code)';

        if ($model === User::class) {
            $email ??= 'member-' . ($code ?: Str::lower(Str::random(8))) . '@import.invalid';
            if (User::where('email', $email)->exists()) return 'Email already used';
            $u = User::create(['name' => $v['Name'], 'email' => $email, 'phone' => $mobile, 'password' => Str::random(40), 'active' => false]);
            $u->forceFill(['member_code' => $code])->save();
            return null;
        }

        if (!$code && $model::where('name', $v['Name'])->where('phone', $mobile)->exists()) return 'Already there';
        $data = ['name' => $v['Name'], 'phone' => $mobile, 'warehouse_id' => $warehouse, 'active' => $active, 'member_code' => $code];
        if ($model === Shipper::class) {
            $data['email'] = $email;
            // Shipper names are unique here.
            if (Shipper::where('name', $data['name'])->exists()) $data['name'] .= ' (' . ($code ?: Str::random(4)) . ')';
        }
        $model::create($data);
        return null;
    }

    private function text($v): string
    {
        if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d');
        if (is_float($v) && floor($v) == $v) return sprintf('%.0f', $v);
        return is_scalar($v) ? trim((string) $v) : '';
    }
}
