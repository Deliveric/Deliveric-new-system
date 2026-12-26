<?php

namespace App\Http\Controllers;

use App\Services\{Excel, UserImport};
use Illuminate\Http\Request;

class UserImportController extends Controller
{
    public function form() { return view('users.import'); }

    public function template(Excel $excel)
    {
        $path = tempnam(sys_get_temp_dir(), 'usr');
        $excel->write($path, UserImport::COLUMNS, []);
        return response()->download($path, 'users-template.xlsx')->deleteFileAfterSend();
    }

    public function store(Request $r, UserImport $import)
    {
        $r->validate(['file' => 'required|file|extensions:xlsx,csv|max:2048']);
        set_time_limit(120); // one password hash per manager
        $file = $r->file('file');
        try {
            $result = $import->run($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['file' => 'Could not read this file.']);
        }
        $rejected = array_map(fn ($row, $why) => "Row $row: $why", array_keys($result['skipped']), $result['skipped']);
        return back()->with('ok', "{$result['created']} user(s) imported.")->with('rejected', array_slice($rejected, 0, 100));
    }
}
