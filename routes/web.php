<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('collections', 'collections')
    ->middleware(['auth', 'verified'])
    ->name('collections');

Route::view('trash', 'trash')
    ->middleware(['auth', 'verified'])
    ->name('trash');

Route::get('export/inventory-pdf', function (\Illuminate\Http\Request $request) {
    $query = \App\Models\CrochetWork::with('collection')->orderBy('created_at', 'desc');
    
    // Apply search filter
    if ($request->has('search') && $request->search) {
        $query->where(function($q) use ($request) {
            $q->where('name', 'like', '%' . $request->search . '%')
              ->orWhere('material', 'like', '%' . $request->search . '%')
              ->orWhere('description', 'like', '%' . $request->search . '%');
        });
    }
    
    // Apply collection filter
    if ($request->has('collection') && $request->collection) {
        $query->where('collection_id', $request->collection);
    }
    
    $works = $query->get();
    
    $stats = [
        'works' => $works->count(),
        'collections' => \App\Models\Collection::count(),
        'stocks' => $works->sum('stock'),
    ];
    
    $filename = 'crochet-inventory-' . now()->format('Y-m-d-His') . '.pdf';
    
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.inventory-pdf', compact('works', 'stats', 'filename'));
    
    return $pdf->download($filename);
})->middleware(['auth', 'verified'])->name('export.inventory-pdf');

require __DIR__.'/settings.php';
