<?php

namespace App\Services;

use App\Models\FeeComponent;
use App\Models\FeeRate;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Property;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceGenerationService
{
    /**
     * Resolve the currently effective active rates for a property type at a given date.
     * When multiple active rates exist for the same component, the latest effective one wins.
     */
    public function ratesFor(string $type, Carbon $date): Collection
    {
        return FeeRate::query()
            ->with('feeComponent')
            ->where('property_type', $type)
            ->where('status', 'active')
            ->where('effective_from', '<=', $date->toDateString())
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $date->toDateString());
            })
            ->orderBy('effective_from')
            ->orderBy('id')
            ->get()
            ->groupBy('fee_component_id')
            ->map(fn (Collection $group) => $group->last())
            ->values();
    }

    /**
     * Generate invoices for every active property that has an owner
     * (user_id set), regardless of occupancy status:
     *  - occupied properties are billed with the standard fee rates that
     *    apply to their property type at the billing period (see ratesFor);
     *  - empty (Kosong) properties are billed with their configured
     *    empty_rate, never the type default.
     * Properties without an owner never get an invoice here.
     *
     * This is intentionally separate from the C4.5 prediction dataset, which
     * only considers occupied properties (see PredictionController).
     *
     * @return array{total:int, created:int, skipped:int, failed:int}
     */
    public function generate(Carbon $period, Carbon $dueDate): array
    {
        $counts = ['total' => 0, 'created' => 0, 'skipped' => 0, 'failed' => 0];

        DB::transaction(function () use ($period, $dueDate, &$counts) {
            $properties = Property::where('status', 'active')
                ->whereNotNull('user_id')
                ->get();
            $counts['total'] = $properties->count();

            foreach ($properties as $property) {
                if ($this->hasInvoice($property->id, $period)) {
                    $counts['skipped']++;

                    continue;
                }

                $items = $property->isEmpty()
                    ? $this->emptyRateItems($property)
                    : $this->standardRateItems($property, $period);

                if ($items === null) {
                    $counts['failed']++;

                    continue;
                }

                $subtotal = (string) round($items->sum(fn (array $item) => (float) $item['amount']), 2);

                $invoice = Invoice::create([
                    'invoice_number' => $this->nextInvoiceNumber($period),
                    'user_id' => $property->user_id,
                    'property_id' => $property->id,
                    'billing_period' => $period->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'subtotal' => $subtotal,
                    'total_amount' => $subtotal,
                    'status' => 'unpaid',
                    'generated_at' => now(),
                ]);

                foreach ($items as $item) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'fee_component_id' => $item['fee_component_id'],
                        'component_name' => $item['component_name'],
                        'amount' => $item['amount'],
                        'status' => 'unpaid',
                    ]);
                }

                $counts['created']++;
            }
        });

        return $counts;
    }

    /**
     * Itemized standard tariff for an occupied property: the latest active
     * fee rate per component for its property type at the billing period.
     * Returns null when no active tariff applies to that type.
     */
    private function standardRateItems(Property $property, Carbon $period): ?Collection
    {
        $rates = $this->ratesFor($property->type, $period);

        if ($rates->isEmpty()) {
            return null;
        }

        return $rates->map(fn (FeeRate $rate) => [
            'fee_component_id' => $rate->fee_component_id,
            'component_name' => $rate->feeComponent->name,
            'amount' => $rate->amount,
        ]);
    }

    /**
     * Itemized tariff for an empty property: the admin-defined empty_rate,
     * regardless of property type. Returns null when no tariff is configured.
     */
    private function emptyRateItems(Property $property): ?Collection
    {
        if ($property->empty_rate === null) {
            return null;
        }

        $component = $this->emptyRateComponent();

        return collect([
            [
                'fee_component_id' => $component->id,
                'component_name' => $component->name,
                'amount' => (string) round((float) $property->empty_rate, 2),
            ],
        ]);
    }

    private function hasInvoice(int $propertyId, Carbon $period): bool
    {
        return Invoice::where('property_id', $propertyId)
            ->where('billing_period', $period->toDateString())
            ->exists();
    }

    /**
     * Create a single special invoice for an empty (Kosong) property using the
     * admin-defined empty_rate. Empty-house invoices are optional, never use the
     * standard tariff, and are excluded from warga billing/arrears/C4.5 logic.
     */
    public function generateForEmptyProperty(Property $property, Carbon $period, Carbon $dueDate): Invoice
    {
        return DB::transaction(function () use ($property, $period, $dueDate) {
            if ($property->occupancy_status !== 'empty') {
                throw new RuntimeException('Property terpilih bukan rumah kosong.');
            }

            if ($property->empty_rate === null) {
                throw new RuntimeException('Tarif rumah kosong belum diatur.');
            }

            if ($this->hasInvoice($property->id, $period)) {
                throw new RuntimeException('Tagihan untuk periode tersebut sudah ada.');
            }

            $component = $this->emptyRateComponent();
            $amount = (string) round((float) $property->empty_rate, 2);

            $invoice = Invoice::create([
                'invoice_number' => $this->nextInvoiceNumber($period),
                'user_id' => null,
                'property_id' => $property->id,
                'billing_period' => $period->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'subtotal' => $amount,
                'total_amount' => $amount,
                'status' => 'unpaid',
                'generated_at' => now(),
            ]);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'fee_component_id' => $component->id,
                'component_name' => $component->name,
                'amount' => $amount,
                'status' => 'unpaid',
            ]);

            return $invoice;
        });
    }

    private function emptyRateComponent(): FeeComponent
    {
        return FeeComponent::firstOrCreate(
            ['code' => 'rumah-kosong'],
            ['name' => 'Tarif Rumah Kosong', 'status' => 'active'],
        );
    }

    private function nextInvoiceNumber(Carbon $period): string
    {
        $prefix = 'IPL-'.$period->format('Ym').'-';
        $last = Invoice::where('invoice_number', 'like', $prefix.'%')->max('invoice_number');
        $sequence = $last === null ? 1 : ((int) substr($last, -6)) + 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
