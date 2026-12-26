<?php

namespace App\Services;

use App\Models\{Area, Shipper};
use OpenSpout\Common\Entity\Cell\{NumericCell, StringCell};
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class Excel
{
    public const MAX_ROWS = 2000;
    public const IMPORT_COLUMNS = ['Shipper', 'Consignee', 'Mobile', 'Mobile 2', 'Address', 'Governorate', 'Area', 'COD', 'Order Id', 'Weight', 'Description', 'Notes'];
    private const KEYS = ['shipper', 'consignee_name', 'mobile', 'mobile2', 'address', 'governorate', 'area', 'cod', 'order_id', 'weight', 'description', 'notes'];

    /** Text is always written as text, so a value starting with "=" can never run as a formula. */
    public function write(string $path, array $header, iterable $rows): void
    {
        $w = new Writer();
        $w->openToFile($path);
        $row = fn (array $v) => new Row(array_map(fn ($c) => is_int($c) || is_float($c)
            ? new NumericCell($c, null) : new StringCell((string) $c, null), $v));
        $w->addRow($row($header));
        foreach ($rows as $r) $w->addRow($row($r));
        $w->close();
    }

    /** Reads an import file. Returns ['ready' => [data...], 'errors' => [[row, message]...]]. */
    public function parse(string $path, ?int $defaultShipper): array
    {
        $reader = new Reader();
        $reader->open($path);
        $shippers = Shipper::where('active', true)->get()->keyBy(fn ($s) => $this->key($s->name));
        $areas = Area::where('active', true)->get();
        $ready = $errors = [];
        $map = null;
        $n = 0;
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $n++;
                    $cells = array_map(fn ($c) => $this->text($c->getValue()), $row->getCells());
                    if ($map === null) {
                        $map = [];
                        foreach ($cells as $i => $title) {
                            foreach (self::IMPORT_COLUMNS as $c => $name) {
                                if ($this->key($title) === $this->key($name)) $map[self::KEYS[$c]] = $i;
                            }
                        }
                        $missing = array_diff(['consignee_name', 'mobile', 'address', 'area'], array_keys($map));
                        if ($missing) return ['ready' => [], 'errors' => [[1, 'Missing columns. Use the template.']]];
                        continue;
                    }
                    if (implode('', $cells) === '') continue;
                    if (count($ready) + count($errors) >= self::MAX_ROWS) {
                        $errors[] = [$n, 'Only ' . self::MAX_ROWS . ' rows per file. The rest were skipped.'];
                        break;
                    }
                    $v = [];
                    foreach (self::KEYS as $k) $v[$k] = trim($cells[$map[$k] ?? -1] ?? '');
                    [$data, $problems] = $this->check($v, $shippers, $areas, $defaultShipper);
                    if ($problems) $errors[] = [$n, implode(', ', $problems)];
                    else $ready[] = $data;
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }
        return compact('ready', 'errors');
    }

    private function check(array $v, $shippers, $areas, ?int $defaultShipper): array
    {
        $p = [];
        $shipper = $v['shipper'] !== '' ? ($shippers[$this->key($v['shipper'])]->id ?? null) : $defaultShipper;
        if (!$shipper) $p[] = 'unknown shipper';
        if ($v['consignee_name'] === '') $p[] = 'consignee missing';
        $mobile = $this->mobile($v['mobile']);
        if (strlen($mobile) < 8) $p[] = 'mobile missing or short';
        if ($v['address'] === '') $p[] = 'address missing';
        $found = $areas->filter(fn ($a) => $this->key($a->name) === $this->key($v['area'])
            && ($v['governorate'] === '' || $this->key($a->governorate) === $this->key($v['governorate'])));
        if ($found->count() === 0) $p[] = 'unknown area';
        elseif ($found->count() > 1) $p[] = 'area in more than one governorate, fill Governorate';
        foreach (['cod' => 'COD', 'weight' => 'weight'] as $k => $label) {
            $v[$k] = str_replace(',', '', $v[$k]);
            if ($v[$k] !== '' && (!is_numeric($v[$k]) || $v[$k] < 0 || $v[$k] > 9999999)) $p[] = "bad $label";
        }
        if ($v['weight'] !== '' && is_numeric($v['weight']) && $v['weight'] > 1000) $p[] = 'bad weight';
        $limits = ['consignee_name' => 190, 'address' => 500, 'order_id' => 190, 'description' => 255, 'notes' => 1000];
        foreach ($limits as $k => $max) if (mb_strlen($v[$k]) > $max) $p[] = "$k too long";
        if ($p) return [null, $p];
        return [[
            'shipper_id' => $shipper, 'area_id' => $found->first()->id,
            'consignee_name' => $v['consignee_name'], 'mobile' => $mobile,
            'mobile2' => $this->mobile($v['mobile2']) ?: null, 'address' => $v['address'],
            'cod' => $v['cod'] === '' ? 0 : (float) $v['cod'], 'weight' => $v['weight'] === '' ? 1 : (float) $v['weight'],
            'order_id' => $v['order_id'] ?: null, 'description' => $v['description'] ?: null, 'notes' => $v['notes'] ?: null,
        ], []];
    }

    public function mobile(string $m): string
    {
        $m = strtr($m, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $m = substr(preg_replace('/\D/', '', $m), 0, 20);
        // Excel drops the leading zero of a number cell (1012345678 -> 01012345678).
        return strlen($m) === 10 && $m[0] === '1' ? "0$m" : $m;
    }

    private function key(string $s): string { return mb_strtolower(preg_replace('/\s+/u', ' ', trim($s))); }

    private function text($v): string
    {
        if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d');
        if (is_float($v) && floor($v) == $v) return sprintf('%.0f', $v);
        return is_scalar($v) ? trim((string) $v) : '';
    }
}
