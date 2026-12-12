<?php

namespace Database\Seeders;

use App\Actions\Inventory\RecordStockMovement;
use App\Actions\Inventory\SaveProduct;
use App\DataTransferObjects\ProductData;
use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Enums\ProductType;
use App\Enums\UnitOfMeasure;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ProductSeeder extends Seeder
{
    /**
     * SKU, name, type, unit, price in cents, reorder level, opening stock.
     */
    private const PRODUCTS = [
        ['RM-STEEL-15', 'Cold-rolled steel sheet 1.5 mm', 'raw_material', 'kg', 185, 2000, 6400],
        ['RM-TUBE-40', 'Square steel tube 40 x 40 mm', 'raw_material', 'm', 640, 800, 2350],
        ['RM-POWDER-GR', 'Powder coat, light grey', 'raw_material', 'kg', 920, 150, 420],
        ['RM-POWDER-BL', 'Powder coat, signal blue', 'raw_material', 'kg', 980, 100, 95],
        ['RM-BOLT-M8', 'Hex bolt M8 x 20, box of 500', 'raw_material', 'box', 2450, 40, 130],
        ['RM-MDF-18', 'MDF board 18 mm', 'raw_material', 'pcs', 2890, 60, 185],
        ['RM-CASTOR-100', 'Swivel castor 100 mm with brake', 'raw_material', 'pcs', 740, 200, 360],
        ['RM-THINNER', 'Cleaning thinner', 'raw_material', 'l', 410, 80, 240],
        ['FG-SHELF-180', 'Industrial shelf unit 180 cm, 5 levels', 'finished_good', 'pcs', 18900, 40, 220],
        ['FG-SHELF-220', 'Industrial shelf unit 220 cm, 6 levels', 'finished_good', 'pcs', 24900, 30, 140],
        ['FG-BENCH-150', 'Workbench 150 cm, beech top', 'finished_good', 'pcs', 32900, 15, 64],
        ['FG-BENCH-200', 'Workbench 200 cm with drawers', 'finished_good', 'pcs', 48900, 10, 38],
        ['FG-CAB-TOOL', 'Tool cabinet, 4 shelves, lockable', 'finished_good', 'pcs', 41500, 12, 45],
        ['FG-LOCK-3', 'Staff locker, 3 doors', 'finished_good', 'pcs', 27900, 20, 58],
        ['FG-LOCK-6', 'Staff locker, 6 doors', 'finished_good', 'pcs', 36900, 15, 41],
        ['FG-CART-250', 'Platform cart, 250 kg', 'finished_good', 'pcs', 15900, 25, 90],
        ['FG-RACK-BEAM', 'Pallet rack beam 270 cm, pair', 'finished_good', 'pcs', 7900, 100, 410],
        ['FG-RACK-FRAME', 'Pallet rack frame 400 cm', 'finished_good', 'pcs', 12900, 50, 175],
        ['FG-BIN-WALL', 'Wall panel with 24 storage bins', 'finished_good', 'pcs', 8900, 30, 120],
        ['FG-STEP-3', 'Workshop step, 3 treads', 'finished_good', 'pcs', 6900, 25, 25],
    ];

    public function run(SaveProduct $saveProduct, RecordStockMovement $recordStockMovement): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();
        $operator = User::query()->where('email', 'operator@example.com')->firstOrFail();

        Carbon::setTestNow(now()->subDays(45)->setTime(8, 0));

        foreach (self::PRODUCTS as [$sku, $name, $type, $unit, $priceCents, $reorderLevel, $openingStock]) {
            $product = $saveProduct->handle(new ProductData(
                sku: $sku,
                name: $name,
                description: null,
                type: ProductType::from($type),
                unit: UnitOfMeasure::from($unit),
                priceCents: $priceCents,
                reorderLevel: $reorderLevel,
            ));
            $recordStockMovement->handle(new StockMovementData($product, MovementType::Receipt, $openingStock, $manager, 'Opening stock'));

            if ($type === 'raw_material') {
                $recordStockMovement->handle(new StockMovementData(
                    $product, MovementType::Scrap, max(1, intdiv($openingStock, 90)), $operator, 'Damaged in storage',
                ));
            }

            Carbon::setTestNow(now()->addMinutes(7));
        }

        Carbon::setTestNow();
    }
}
