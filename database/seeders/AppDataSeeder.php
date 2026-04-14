<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AppDataSeeder extends Seeder
{
    /**
     * Seed the database from the exported APP_DATA JSON.
     * Idempotent: skips if vehicles table already has data.
     */
    public function run(): void
    {
        // Idempotency check
        if (DB::table('vehicles')->count() > 0) {
            $this->command->info('Vehicles table already has data — skipping AppDataSeeder.');
            return;
        }

        $path = database_path('seeders/app_data.json');
        $data = json_decode(file_get_contents($path), true);

        if (! $data) {
            $this->command->error('Failed to parse app_data.json');
            return;
        }

        // ---------------------------------------------------------------
        // 1. Investors
        // ---------------------------------------------------------------
        $investorMap = []; // name => id

        foreach ($data['investors'] as $inv) {
            $id = DB::table('investors')->insertGetId([
                'name'             => $inv['name'],
                'initial_balance'  => $inv['initial_balance'] ?? 0,
                'capital_returned' => $inv['capital_returned'] ?? 0,
                'total_balance'    => $inv['total_balance'] ?? 0,
                'purchased'        => $inv['purchased'] ?? 0,
                'total_profit'     => $inv['total_profit'] ?? 0,
                'available'        => $inv['available'] ?? 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
            $investorMap[$inv['name']] = $id;
        }

        // Create MP investor (the owner) if not already in the list
        if (! isset($investorMap['MP'])) {
            $id = DB::table('investors')->insertGetId([
                'name'             => 'MP',
                'initial_balance'  => 0,
                'capital_returned' => 0,
                'total_balance'    => 0,
                'purchased'        => 0,
                'total_profit'     => 0,
                'available'        => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
            $investorMap['MP'] = $id;
        }

        $this->command->info('Inserted ' . count($investorMap) . ' investors.');

        // Helper: resolve investor name to id — auto-creates missing investors
        $resolveInvestor = function (string $name) use (&$investorMap): ?int {
            $name = trim($name);
            if ($name === '') {
                return null;
            }
            if (isset($investorMap[$name])) {
                return $investorMap[$name];
            }
            // Auto-create investor not in the JSON investors array
            $id = DB::table('investors')->insertGetId([
                'name'             => $name,
                'initial_balance'  => 0,
                'capital_returned' => 0,
                'total_balance'    => 0,
                'purchased'        => 0,
                'total_profit'     => 0,
                'available'        => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
            $investorMap[$name] = $id;
            // Create investor folder
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
            Storage::makeDirectory("investors/{$safeName}/Invoices");
            return $id;
        };

        // ---------------------------------------------------------------
        // 2. Stock vehicles (SA-0001 .. SA-XXXX)
        // ---------------------------------------------------------------
        $seq = 1;
        $plateLookup = []; // plate => stock_id

        $folders = ['Photos', 'Documents', 'ServiceHistory', 'MOT', 'Purchase', 'Sale', 'Delivery', 'Collection'];

        foreach ($data['stock'] as $v) {
            $stockId = sprintf('SA-%04d', $seq++);
            $plateLookup[$v['plate']] = $stockId;

            DB::table('vehicles')->insert([
                'stock_id'       => $stockId,
                'plate'          => $v['plate'],
                'model'          => $v['model'],
                'month'          => $v['month'] ?? null,
                'date_acquired'  => $v['date_acquired'] ?? null,
                'source'         => $v['source'] ?? null,
                'investor_id'    => $resolveInvestor($v['investor'] ?? ''),
                'purchase_price' => $v['purchase_price'] ?? 0,
                'recon_cost'     => $v['recon_cost'] ?? 0,
                'total_cost'     => $v['total_cost'] ?? 0,
                'status'         => $v['status'] ?? 'In Stock',
                'notes'          => $v['notes'] ?? null,
                'days_in_stock'  => $v['days_in_stock'] ?? 0,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            // Create folder structure
            foreach ($folders as $folder) {
                Storage::makeDirectory("cars/{$stockId}/{$folder}");
            }
        }

        $this->command->info('Inserted ' . count($data['stock']) . ' stock vehicles.');

        // ---------------------------------------------------------------
        // 3. Sold vehicles (continuing sequence)
        // ---------------------------------------------------------------
        foreach ($data['sold'] as $v) {
            $stockId = sprintf('SA-%04d', $seq++);
            $plateLookup[$v['plate']] = $stockId;

            DB::table('vehicles')->insert([
                'stock_id'       => $stockId,
                'plate'          => $v['plate'],
                'model'          => $v['model'],
                'month'          => $v['month'] ?? null,
                'date_acquired'  => $v['date_acquired'] ?? null,
                'investor_id'    => $resolveInvestor($v['investor'] ?? ''),
                'total_cost'     => $v['total_cost'] ?? 0,
                'status'         => 'Sold',
                'days_in_stock'  => $v['days_in_stock'] ?? 0,
                'date_sold'      => $v['date_sold'] ?? null,
                'sold_price'     => $v['sold_price'] ?? null,
                'profit'         => $v['profit'] ?? null,
                'platform'       => $v['platform'] ?? null,
                'customer_name'  => $v['customer_name'] ?? null,
                'contact_info'   => $v['contact_info'] ?? null,
                'warranty'       => $v['warranty'] ?? null,
                'invoice_number' => $v['invoice_number'] ?? null,
                'autoguard'      => $v['autoguard'] ?? null,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            // Create folder structure for sold vehicles too
            foreach ($folders as $folder) {
                Storage::makeDirectory("cars/{$stockId}/{$folder}");
            }
        }

        $this->command->info('Inserted ' . count($data['sold']) . ' sold vehicles.');

        // ---------------------------------------------------------------
        // 4. Expenses
        // ---------------------------------------------------------------
        // UK plate pattern for matching plates in the "from" field
        $platePattern = '/\b[A-Z]{2}\d{2}\s?[A-Z]{3}\b/i';

        foreach ($data['expenses'] as $e) {
            $stockId = null;
            $plate = null;

            // Try to find a plate in the "from" field
            if (! empty($e['from']) && preg_match($platePattern, $e['from'], $m)) {
                $plate = strtoupper(str_replace(' ', '', $m[0]));
                $stockId = $plateLookup[$plate] ?? null;
            }

            DB::table('expenses')->insert([
                'stock_id'    => $stockId,
                'plate'       => $plate,
                'month'       => $e['month'] ?? null,
                'category'    => $e['category'] ?? null,
                'description' => $e['from'] ?? null,
                'amount'      => $e['amount'] ?? 0,
                'paid_by'     => $e['paid_by'] ?? null,
                'notes'       => $e['notes'] ?? null,
                'direction'   => 'out',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        $this->command->info('Inserted ' . count($data['expenses']) . ' expenses.');

        // ---------------------------------------------------------------
        // 5. Money In (as expenses with direction = 'in')
        // ---------------------------------------------------------------
        foreach ($data['money_in'] as $m) {
            $plate = ! empty($m['plate']) ? strtoupper(str_replace(' ', '', $m['plate'])) : null;
            $stockId = $plate ? ($plateLookup[$plate] ?? null) : null;

            DB::table('expenses')->insert([
                'stock_id'    => $stockId,
                'plate'       => $plate,
                'date'        => $m['date'] ?? null,
                'month'       => $m['month'] ?? null,
                'category'    => $m['category'] ?? null,
                'amount'      => $m['amount'] ?? 0,
                'notes'       => $m['notes'] ?? null,
                'direction'   => 'in',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        $this->command->info('Inserted ' . count($data['money_in']) . ' money_in entries.');

        // ---------------------------------------------------------------
        // 6. Money Out (as expenses with direction = 'out')
        // ---------------------------------------------------------------
        foreach ($data['money_out'] as $m) {
            DB::table('expenses')->insert([
                'date'       => $m['date'] ?? null,
                'month'      => $m['month'] ?? null,
                'category'   => $m['category'] ?? null,
                'amount'     => $m['amount'] ?? 0,
                'notes'      => $m['notes'] ?? null,
                'direction'  => 'out',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('Inserted ' . count($data['money_out']) . ' money_out entries.');

        // ---------------------------------------------------------------
        // 7. Collections
        // ---------------------------------------------------------------
        foreach ($data['collections'] as $c) {
            $plate = ! empty($c['plate']) ? strtoupper(str_replace(' ', '', $c['plate'])) : null;
            $stockId = $plate ? ($plateLookup[$plate] ?? null) : null;

            DB::table('collections_deliveries')->insert([
                'stock_id'        => $stockId,
                'plate'           => $plate,
                'model'           => $c['model'] ?? null,
                'type'            => 'Collection',
                'source'          => $c['source'] ?? null,
                'date_won'        => $c['date_won'] ?? null,
                'collection_date' => ! empty($c['collection_date']) ? $c['collection_date'] : null,
                'address'         => $c['addr'] ?? null,
                'distance_note'   => $c['distance_note'] ?? null,
                'status'          => $c['status'] ?? 'Pending',
                'days_pending'    => $c['days_pending'] ?? 0,
                'notes'           => $c['notes'] ?? null,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        $this->command->info('Inserted ' . count($data['collections']) . ' collections.');

        // ---------------------------------------------------------------
        // 8. Monthly summaries
        // ---------------------------------------------------------------
        foreach ($data['monthly'] as $m) {
            DB::table('monthly_summaries')->insert([
                'month'        => $m['month'],
                'label'        => $m['label'] ?? null,
                'cars_sold'    => $m['cars_sold'] ?? 0,
                'revenue'      => $m['revenue'] ?? 0,
                'gross_profit' => $m['gross_profit'] ?? 0,
                'net_profit'   => $m['net_profit'] ?? 0,
                'expenses'     => $m['expenses'] ?? 0,
                'fuel'         => $m['fuel'] ?? 0,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }

        $this->command->info('Inserted ' . count($data['monthly']) . ' monthly summaries.');

        // ---------------------------------------------------------------
        // 9. Update stock_id sequence
        // ---------------------------------------------------------------
        DB::table('stock_id_sequence')->update(['next_val' => $seq]);

        $this->command->info("Stock ID sequence set to {$seq}.");
        $this->command->info('AppDataSeeder completed successfully.');
    }
}
