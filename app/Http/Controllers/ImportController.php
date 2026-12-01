<?php

namespace App\Http\Controllers;

use App\Models\ImportRun;
use App\Pntp\Importer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ImportController extends Controller
{
    public function index(): View
    {
        return view('imports.index', ['runs' => ImportRun::with('user')->latest('id')->limit(30)->get()]);
    }

    public function store(Request $request, Importer $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:20480'],
            'cycle' => ['nullable', 'integer', 'between:2022,2100'],
        ], [], ['file' => 'planilha', 'cycle' => 'ciclo']);

        $file = $request->file('file');
        @set_time_limit(600);
        try {
            $run = $importer->import($file->getRealPath(), $request->integer('cycle') ?: null, $request->user()->id, $file->getClientOriginalName());
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['file' => 'A importação não foi feita: '.$e->getMessage()]);
        }

        return redirect()->route('imports.index')->with('status', "Ciclo {$run->cycle} importado: {$run->evaluations_saved} órgãos.");
    }
}
