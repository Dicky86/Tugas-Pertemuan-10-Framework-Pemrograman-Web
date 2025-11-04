<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProductExport;
use Barryvdh\DomPDF\Facade\Pdf; 
use Spatie\Browsershot\Browsershot;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $sortField = $request->input('sort', 'id');
        $sortOrder = $request->input('order', 'asc');

        $query = Product::query();

        if (!empty($search)) {
            $query->where('product_name', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%")
                  ->orWhere('producer', 'like', "%{$search}%");
        }

        $query->orderBy($sortField, $sortOrder);

        $data = $query->paginate(5)->appends([
            'search' => $search,
            'sort' => $sortField,
            'order' => $sortOrder
        ]);

        return view('master-data.product-master.index-product', compact('data', 'sortField', 'sortOrder'));
    }

    public function create()
    {
        return view("master-data.product-master.create-product");
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'product_name' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'type' => 'required|string|max:50',
            'information' => 'nullable|string',
            'qty' => 'required|integer',
            'producer' => 'required|string|max:255',
        ]);

        Product::create($validatedData);

        return redirect()->route('product-index')->with('success', 'Product berhasil ditambahkan!');
    }

    public function show(string $id)
    {
        $product = Product::findOrFail($id);
        return view('master-data.product-master.show-product', compact('product'));
    }

    public function detail($id)
    {
        $product = Product::findOrFail($id);
        return view('master-data.product-master.detail-product', compact('product'));
    }

    public function edit(string $id)
    {
        $product = Product::findOrFail($id);
        return view('master-data.product-master.edit-product', compact('product'));
    }

    public function update(Request $request, string $id)
    {
        $validatedData = $request->validate([
            'product_name' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'type' => 'required|string|max:50',
            'information' => 'nullable|string',
            'qty' => 'required|integer',
            'producer' => 'required|string|max:255',
        ]);

        $product = Product::findOrFail($id);
        $product->update($validatedData);

        return redirect()->route('product-index')->with('success', 'Product berhasil diperbarui!');
    }

    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return redirect()->route('product-index')->with('success', 'Product berhasil dihapus!');
    }

    public function export()
    {
        return Excel::download(new ProductExport, 'data-produk.xlsx');
    }

    public function exportPdf()
    {
        $products = Product::all();
        $pdf = Pdf::loadView('master-data.product-master.export-pdf', compact('products'));
        return $pdf->download('data-produk.pdf');
    }

    /**
     * 🖼️ Export data produk ke JPG (final version)
     */
    public function exportJpg()
    {
        $products = Product::all();

        // Render tampilan Blade ke HTML string
        $html = view('master-data.product-master.export-pdf', compact('products'))->render();

        // Tentukan lokasi penyimpanan file
        $fileName = 'data-produk.jpg';
        $outputPath = storage_path('app/public/' . $fileName);

        // Pastikan folder tujuan ada
        if (!file_exists(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0777, true);
        }

        // Render HTML → JPG pakai Browsershot
        Browsershot::html($html)
            ->windowSize(1240, 1754) // ukuran A4
            ->waitUntilNetworkIdle()
            ->setScreenshotType('jpeg', 90)
            ->save($outputPath);

        // Kembalikan respons: unduh file
        return response()->download($outputPath)->deleteFileAfterSend(false);
    }
}
