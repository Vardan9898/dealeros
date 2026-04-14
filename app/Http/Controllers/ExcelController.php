<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\Investor;
use App\Models\Expense;
use App\Models\CollectionDelivery;
use Illuminate\Http\Request;

class ExcelController extends Controller
{
    public function export()
    {
        $sold = Vehicle::where('status', 'Sold')->with('investor')->get()->map(function ($v) {
            return [
                'Month' => $v->month,
                'Date Acquired' => $v->date_acquired,
                'Number Plate' => $v->plate,
                'Make & Model' => $v->model,
                'Stock ID' => $v->stock_id,
                'MP/Investor Name' => $v->investor->name ?? '',
                'Total Cost' => $v->total_cost,
                'Sold' => $v->sold_price,
                'Total Profit' => $v->profit,
                'Date Sold' => $v->date_sold,
                'Days to Sell' => $v->days_in_stock,
                'Platform' => $v->platform,
                'Invoice Number' => $v->invoice_number,
                'Customer Name' => $v->customer_name,
                'Warranty' => $v->warranty,
                'AutoGuard Number' => $v->autoguard,
            ];
        });

        $stock = Vehicle::whereNotIn('status', ['Sold'])->with('investor')->get()->map(function ($v) {
            return [
                'Month' => $v->month,
                'Date Acquired' => $v->date_acquired,
                'Plate Number' => $v->plate,
                'Make & Model' => $v->model,
                'Stock ID' => $v->stock_id,
                'Investor/MP' => $v->investor->name ?? '',
                'Source' => $v->source,
                'Price' => $v->purchase_price,
                'Reconditioning' => $v->recon_cost,
                'Total Cost' => $v->total_cost,
                'Status' => $v->status,
                'Notes' => $v->notes,
            ];
        });

        $investors = Investor::all()->map(function ($i) {
            return [
                'Investors' => $i->name,
                'Initial Balance' => $i->initial_balance,
                'Capital Returned' => $i->capital_returned,
                'Total Balance' => $i->total_balance,
                'Purchased' => $i->purchased,
                'Total Profit (since Nov-25)' => $i->total_profit,
                'Available' => $i->available,
            ];
        });

        $collections = CollectionDelivery::all()->map(function ($c) {
            return [
                'Source' => $c->source,
                'Date Won' => $c->date_won,
                'Plate Number' => $c->plate,
                'Make & Model' => $c->model,
                'Stock ID' => $c->stock_id,
                'Location' => $c->address,
                'Collection Date' => $c->collection_date,
                'Additional notes' => $c->notes,
            ];
        });

        $expenses = Expense::where('direction', 'out')->get()->map(function ($e) {
            return [
                'Month' => $e->month,
                'Category' => $e->category,
                'From' => $e->description,
                'Amount' => $e->amount,
                'Paid By' => $e->paid_by,
                'Notes' => $e->notes,
                'Stock ID' => $e->stock_id,
            ];
        });

        // Try PhpSpreadsheet if available, otherwise return JSON
        if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return $this->exportXlsx($sold, $stock, $investors, $collections, $expenses);
        }

        return response()->json([
            'sold_stock' => $sold,
            'stock_data' => $stock,
            'investor_budget' => $investors,
            'collections' => $collections,
            'expenses' => $expenses,
        ]);
    }

    private function exportXlsx($sold, $stock, $investors, $collections, $expenses)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        $sheets = [
            'Sold Stock' => $sold->toArray(),
            'Stock Data' => $stock->toArray(),
            'Investor Budget' => $investors->toArray(),
            'Collections' => $collections->toArray(),
            'Expenses' => $expenses->toArray(),
        ];

        $first = true;
        foreach ($sheets as $name => $data) {
            $sheet = $first ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle($name);
            $first = false;

            if (empty($data)) continue;

            $headers = array_keys($data[0]);
            foreach ($headers as $col => $header) {
                $sheet->setCellValue([$col + 1, 1], $header);
                $sheet->getStyle([$col + 1, 1])->getFont()->setBold(true);
            }

            foreach ($data as $row => $rowData) {
                $col = 1;
                foreach ($rowData as $value) {
                    $sheet->setCellValue([$col, $row + 2], $value);
                    $col++;
                }
            }

            foreach ($headers as $col => $header) {
                $sheet->getColumnDimensionByColumn($col + 1)->setAutoSize(true);
            }
        }

        $filename = 'DealerOS_Export_' . date('Y-m-d') . '.xlsx';
        $path = storage_path("app/private/exports/{$filename}");
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);

        return response()->download($path, $filename)->deleteFileAfterSend();
    }

    public function import(Request $request)
    {
        if (!$request->hasFile('file')) {
            return response()->json(['error' => 'No file uploaded'], 400);
        }

        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return response()->json(['error' => 'PhpSpreadsheet not installed'], 500);
        }

        $file = $request->file('file');
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
        $imported = ['vehicles_inserted' => 0, 'vehicles_updated' => 0, 'investors_updated' => 0, 'expenses_inserted' => 0, 'errors' => []];

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            $data = $sheet->toArray(null, true, true, true);
            if (count($data) < 2) continue;

            $headers = $data[1];
            $sheetLower = strtolower($sheetName);

            // Route to correct handler based on sheet name
            if (str_contains($sheetLower, 'investor') || str_contains($sheetLower, 'budget')) {
                $imported['investors_updated'] += $this->importInvestorSheet($headers, $data);
            } elseif (str_contains($sheetLower, 'expense')) {
                $imported['expenses_inserted'] += $this->importExpenseSheet($headers, $data);
            } else {
                // Stock or Sold vehicle sheets
                for ($row = 2; $row <= count($data); $row++) {
                    $rowData = [];
                    foreach ($headers as $col => $header) {
                        if ($header) $rowData[trim($header)] = $data[$row][$col] ?? null;
                    }
                    if (empty(array_filter($rowData))) continue;

                    // Match by Stock ID first, then by plate
                    $stockId = $rowData['Stock ID'] ?? null;
                    $plate = $rowData['Number Plate'] ?? $rowData['Plate Number'] ?? null;
                    if (!$plate && !$stockId) continue;

                    $existing = null;
                    if ($stockId) {
                        $existing = Vehicle::find($stockId);
                    }
                    if (!$existing && $plate) {
                        $plate = strtoupper(str_replace(' ', '', $plate));
                        $existing = Vehicle::whereRaw("UPPER(REPLACE(plate, ' ', '')) = ?", [$plate])->first();
                    }

                    if ($existing) {
                        $this->updateVehicleFromRow($existing, $rowData, $sheetName);
                        $imported['vehicles_updated']++;
                    } else {
                        $this->createVehicleFromRow($rowData, $sheetName);
                        $imported['vehicles_inserted']++;
                    }
                }
            }
        }

        return response()->json($imported);
    }

    private function importInvestorSheet($headers, $data)
    {
        $count = 0;
        for ($row = 2; $row <= count($data); $row++) {
            $rowData = [];
            foreach ($headers as $col => $header) {
                if ($header) $rowData[trim($header)] = $data[$row][$col] ?? null;
            }
            if (empty(array_filter($rowData))) continue;

            $name = $rowData['Investors'] ?? $rowData['Investor'] ?? $rowData['Name'] ?? null;
            if (!$name) continue;

            $investor = Investor::where('name', $name)->first();
            if (!$investor) {
                $investor = Investor::create(['name' => $name]);
                $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
                \Storage::makeDirectory("investors/{$safeName}/Invoices");
            }

            $updates = [];
            if (isset($rowData['Initial Balance'])) $updates['initial_balance'] = floatval($rowData['Initial Balance']);
            if (isset($rowData['Capital Returned'])) $updates['capital_returned'] = floatval($rowData['Capital Returned']);
            if (isset($rowData['Total Balance'])) $updates['total_balance'] = floatval($rowData['Total Balance']);
            if (isset($rowData['Purchased'])) $updates['purchased'] = floatval($rowData['Purchased']);
            if (isset($rowData['Total Profit (since Nov-25)'])) $updates['total_profit'] = floatval($rowData['Total Profit (since Nov-25)']);
            if (isset($rowData['Available'])) $updates['available'] = floatval($rowData['Available']);
            if (!empty($updates)) {
                $investor->update($updates);
                $count++;
            }
        }
        return $count;
    }

    private function importExpenseSheet($headers, $data)
    {
        $count = 0;
        for ($row = 2; $row <= count($data); $row++) {
            $rowData = [];
            foreach ($headers as $col => $header) {
                if ($header) $rowData[trim($header)] = $data[$row][$col] ?? null;
            }
            if (empty(array_filter($rowData))) continue;

            $amount = floatval($rowData['Amount'] ?? 0);
            if (!$amount) continue;

            $attrs = [
                'month' => $rowData['Month'] ?? date('Y-m-01'),
                'category' => $rowData['Category'] ?? 'Other',
                'description' => $rowData['From'] ?? $rowData['Description'] ?? '',
                'amount' => $amount,
                'direction' => 'out',
            ];
            // Dedup: skip if matching expense already exists
            $exists = Expense::where('month', $attrs['month'])
                ->where('category', $attrs['category'])
                ->where('description', $attrs['description'])
                ->where('amount', $attrs['amount'])
                ->where('direction', 'out')
                ->exists();
            if ($exists) continue;

            Expense::create(array_merge($attrs, [
                'paid_by' => $rowData['Paid By'] ?? '',
                'notes' => $rowData['Notes'] ?? '',
                'stock_id' => $rowData['Stock ID'] ?? null,
            ]));
            $count++;
        }
        return $count;
    }

    private function updateVehicleFromRow($vehicle, $row, $sheet)
    {
        $updates = [];
        if (isset($row['Make & Model'])) $updates['model'] = $row['Make & Model'];
        if (isset($row['Total Cost'])) $updates['total_cost'] = floatval($row['Total Cost']);
        if (isset($row['Source'])) $updates['source'] = $row['Source'];
        if (isset($row['Notes'])) $updates['notes'] = $row['Notes'];
        if (isset($row['Status'])) $updates['status'] = $row['Status'];
        if (isset($row['Price'])) $updates['purchase_price'] = floatval($row['Price']);
        if (isset($row['Reconditioning'])) $updates['recon_cost'] = floatval($row['Reconditioning']);
        if (isset($row['Sold'])) $updates['sold_price'] = floatval($row['Sold']);
        if (isset($row['Date Sold'])) $updates['date_sold'] = $row['Date Sold'];
        if (isset($row['Date Acquired'])) $updates['date_acquired'] = $row['Date Acquired'];
        if (isset($row['Total Profit'])) $updates['profit'] = floatval($row['Total Profit']);
        if (isset($row['Days to Sell'])) $updates['days_in_stock'] = intval($row['Days to Sell']);
        if (isset($row['Platform'])) $updates['platform'] = $row['Platform'];
        if (isset($row['Invoice Number'])) $updates['invoice_number'] = $row['Invoice Number'];
        if (isset($row['Customer Name'])) $updates['customer_name'] = $row['Customer Name'];
        if (isset($row['Warranty'])) $updates['warranty'] = $row['Warranty'];
        if (isset($row['AutoGuard Number'])) $updates['autoguard'] = $row['AutoGuard Number'];

        // Handle investor name change
        $investorName = $row['MP/Investor Name'] ?? $row['Investor/MP'] ?? null;
        if ($investorName) {
            $inv = Investor::firstOrCreate(['name' => $investorName]);
            $updates['investor_id'] = $inv->id;
        }

        if (!empty($updates)) $vehicle->update($updates);
    }

    private function createVehicleFromRow($row, $sheet)
    {
        $plate = strtoupper(str_replace(' ', '', $row['Number Plate'] ?? $row['Plate Number'] ?? ''));
        $seq = \DB::table('stock_id_sequence')->lockForUpdate()->first();
        $stockId = 'SA-' . str_pad($seq->next_val, 4, '0', STR_PAD_LEFT);
        \DB::table('stock_id_sequence')->update(['next_val' => $seq->next_val + 1]);

        $isSold = str_contains(strtolower($sheet), 'sold');
        $investorName = $row['MP/Investor Name'] ?? $row['Investor/MP'] ?? null;
        $investorId = null;
        if ($investorName) {
            $inv = Investor::firstOrCreate(['name' => $investorName]);
            $investorId = $inv->id;
        }

        Vehicle::create([
            'stock_id' => $stockId,
            'plate' => $plate,
            'model' => $row['Make & Model'] ?? '',
            'date_acquired' => $row['Date Acquired'] ?? null,
            'month' => $row['Month'] ?? date('Y-m-01'),
            'source' => $row['Source'] ?? '',
            'investor_id' => $investorId,
            'purchase_price' => floatval($row['Price'] ?? 0),
            'recon_cost' => floatval($row['Reconditioning'] ?? 0),
            'total_cost' => floatval($row['Total Cost'] ?? 0),
            'status' => $isSold ? 'Sold' : ($row['Status'] ?? 'In Stock'),
            'notes' => $row['Notes'] ?? '',
            'sold_price' => $isSold ? floatval($row['Sold'] ?? 0) : null,
            'date_sold' => $isSold ? ($row['Date Sold'] ?? null) : null,
            'profit' => $isSold ? floatval($row['Total Profit'] ?? 0) : null,
            'days_in_stock' => intval($row['Days to Sell'] ?? 0),
        ]);

        $dirs = ['Photos', 'Documents', 'ServiceHistory', 'MOT', 'Purchase', 'Sale', 'Delivery', 'Collection'];
        foreach ($dirs as $dir) {
            \Storage::makeDirectory("cars/{$stockId}/{$dir}");
        }
    }

    public function template()
    {
        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return response()->json(['error' => 'PhpSpreadsheet not installed. Run: composer require phpoffice/phpspreadsheet'], 500);
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        $sheetData = [
            'Stock Data' => ['Month', 'Date Acquired', 'Plate Number', 'Make & Model', 'Investor/MP', 'Source', 'Price', 'Reconditioning', 'Total Cost', 'Status', 'Notes'],
            'Sold Stock' => ['Month', 'Date Acquired', 'Number Plate', 'Make & Model', 'MP/Investor Name', 'Total Cost', 'Sold', 'Total Profit', 'Date Sold', 'Days to Sell', 'Platform', 'Invoice Number', 'Customer Name', 'Warranty', 'AutoGuard Number'],
            'Investor Budget' => ['Investors', 'Initial Balance', 'Capital Returned', 'Total Balance', 'Purchased', 'Total Profit (since Nov-25)', 'Available'],
        ];

        $first = true;
        foreach ($sheetData as $name => $headers) {
            $sheet = $first ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle($name);
            $first = false;
            foreach ($headers as $col => $header) {
                $sheet->setCellValue([$col + 1, 1], $header);
                $sheet->getStyle([$col + 1, 1])->getFont()->setBold(true);
                $sheet->getColumnDimensionByColumn($col + 1)->setAutoSize(true);
            }
        }

        $filename = 'DealerOS_Template.xlsx';
        $path = storage_path("app/private/exports/{$filename}");
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);
        return response()->download($path, $filename)->deleteFileAfterSend();
    }
}
