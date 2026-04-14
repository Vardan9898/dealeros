<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\Investor;
use App\Models\SavedInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $query = Vehicle::with('investor');

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->has('investor_id')) {
            $query->where('investor_id', $request->query('investor_id'));
        }

        return response()->json($query->orderByDesc('created_at')->get());
    }

    public function show($stockId)
    {
        $vehicle = Vehicle::with([
            'investor', 'expenses', 'photos', 'collectionsDeliveries',
            'viewings', 'fines', 'serviceRecords', 'receipts', 'savedInvoices', 'tasks'
        ])->findOrFail($stockId);

        return response()->json($vehicle);
    }

    public function store(Request $request)
    {
        $stockId = $this->generateStockId();

        $plate = strtoupper(str_replace(' ', '', $request->input('plate', '')));
        $investorId = null;
        if ($request->input('investor')) {
            $inv = Investor::firstOrCreate(['name' => $request->input('investor')]);
            $investorId = $inv->id;
        }

        $purchasePrice = floatval($request->input('purchase_price', 0));
        $reconCost = floatval($request->input('recon_cost', 0));

        $vehicle = Vehicle::create([
            'stock_id' => $stockId,
            'plate' => $plate,
            'model' => $request->input('model', ''),
            'month' => $request->input('month', date('Y-m-01')),
            'date_acquired' => $request->input('date_acquired', date('Y-m-d')),
            'source' => $request->input('source', ''),
            'investor_id' => $investorId,
            'purchase_price' => $purchasePrice,
            'recon_cost' => $reconCost,
            'total_cost' => $purchasePrice + $reconCost,
            'status' => $request->input('status', 'In Stock'),
            'notes' => $request->input('notes', ''),
            'days_in_stock' => 0,
        ]);

        // Create folder structure
        $dirs = ['Photos', 'Documents', 'ServiceHistory', 'MOT', 'Purchase', 'Sale', 'Delivery', 'Collection'];
        foreach ($dirs as $dir) {
            Storage::makeDirectory("private/cars/{$stockId}/{$dir}");
        }

        return response()->json($vehicle->load('investor'), 201);
    }

    public function update(Request $request, $stockId)
    {
        $vehicle = Vehicle::findOrFail($stockId);
        $data = $request->all();

        if (isset($data['plate'])) {
            $data['plate'] = strtoupper(str_replace(' ', '', $data['plate']));
        }
        if (isset($data['investor'])) {
            $inv = Investor::firstOrCreate(['name' => $data['investor']]);
            $data['investor_id'] = $inv->id;
            unset($data['investor']);
        }

        $vehicle->update($data);
        return response()->json($vehicle->load('investor'));
    }

    public function sell(Request $request, $stockId)
    {
        $vehicle = Vehicle::findOrFail($stockId);

        $salePrice = floatval($request->input('sold_price', 0));
        $profit = $salePrice - $vehicle->total_cost;
        $sharePct = floatval($request->input('investor_share_pct', 30));
        $investorProfit = $profit * ($sharePct / 100);
        $mpProfit = $profit - $investorProfit;

        $vehicle->update([
            'status' => 'Sold',
            'sold_price' => $salePrice,
            'date_sold' => $request->input('date_sold', date('Y-m-d')),
            'profit' => $profit,
            'investor_share_pct' => $sharePct,
            'investor_profit' => $investorProfit,
            'mp_profit' => $mpProfit,
            'platform' => $request->input('platform', ''),
            'customer_name' => $request->input('customer_name', ''),
            'contact_info' => $request->input('contact_info', ''),
            'warranty' => $request->input('warranty', ''),
        ]);

        $invoiceNumber = 'INV-' . str_pad(SavedInvoice::count() + 1, 4, '0', STR_PAD_LEFT);

        $invoice = SavedInvoice::create([
            'stock_id' => $stockId,
            'invoice_number' => $invoiceNumber,
            'sale_price' => $salePrice,
            'total_cost' => $vehicle->total_cost,
            'profit' => $profit,
            'investor_profit' => $investorProfit,
            'investor_share_pct' => $sharePct,
            'investor_name' => $request->input('investor_name', $vehicle->investor->name ?? 'MP'),
            'sale_date' => $request->input('date_sold', date('Y-m-d')),
            'html' => $request->input('html', ''),
        ]);

        return response()->json([
            'vehicle' => $vehicle->load('investor'),
            'invoice' => $invoice,
        ]);
    }

    public function search($query)
    {
        $q = strtoupper(str_replace(' ', '', $query));
        $vehicles = Vehicle::with('investor')
            ->where(function ($qb) use ($q, $query) {
                $qb->whereRaw("UPPER(REPLACE(plate, ' ', '')) LIKE ?", ["%{$q}%"])
                    ->orWhere('model', 'LIKE', "%{$query}%")
                    ->orWhere('stock_id', 'LIKE', "%{$query}%");
            })
            ->limit(20)
            ->get();

        return response()->json($vehicles);
    }

    public function destroy($stockId)
    {
        $vehicle = Vehicle::findOrFail($stockId);
        Storage::deleteDirectory("private/cars/{$stockId}");
        $vehicle->delete();
        return response()->json(['success' => true]);
    }

    private function generateStockId(): string
    {
        return DB::transaction(function () {
            $row = DB::table('stock_id_sequence')->lockForUpdate()->first();
            $val = $row->next_val;
            DB::table('stock_id_sequence')->update(['next_val' => $val + 1]);
            return 'SA-' . str_pad($val, 4, '0', STR_PAD_LEFT);
        });
    }
}
