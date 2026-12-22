<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\CouponBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CouponController extends Controller
{
    // No 0/O or 1/I/L, so codes are easy to read out loud and type from a phone
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function index()
    {
        $batches = CouponBatch::withCount([
            'coupons',
            'coupons as used_count' => fn ($q) => $q->where('uses_count', '>', 0),
        ])->withSum('coupons as uses_total', 'uses_count')->latest()->get();

        return view('admin.coupons.index', compact('batches'));
    }

    public function create()
    {
        return view('admin.coupons.create');
    }

    public function store(Request $request)
    {
        $request->merge(['prefix' => strtoupper(trim((string) $request->input('prefix')))]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'prefix' => ['required_without:manual_codes', 'nullable', 'regex:/^[A-Z0-9]{2,15}$/'],
            'count' => 'required_without:manual_codes|nullable|integer|min:1|max:5000',
            'manual_codes' => 'nullable|string|max:100000',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:1',
            'max_discount' => 'nullable|numeric|min:1',
            'min_order' => 'nullable|numeric|min:0',
            'expires_at' => 'nullable|date|after_or_equal:today',
            'uses_mode' => 'required|in:once,limited,unlimited',
            'uses_per_code' => 'required_if:uses_mode,limited|nullable|integer|min:2|max:1000000',
            'notes' => 'nullable|string|max:255',
        ], [
            'prefix.regex' => 'Prefix can only have letters and numbers (2 to 15 characters), e.g. YOLKAR.',
        ]);

        // Codes typed by hand (one per line or separated by commas) replace the random ones
        $manual = [];
        if (filled($validated['manual_codes'] ?? null)) {
            [$manual, $error] = $this->parseManualCodes($validated['manual_codes']);
            if ($error) {
                return back()->withInput()->withErrors(['manual_codes' => $error]);
            }
        }

        if ($validated['discount_type'] === 'percent' && $validated['discount_value'] > 100) {
            return back()->withInput()->withErrors(['discount_value' => 'A percentage cannot be more than 100.']);
        }
        if ($validated['discount_type'] === 'fixed') {
            $validated['max_discount'] = null; // the cap only makes sense for percentages
        }

        $batch = DB::transaction(function () use ($validated, $manual, $request) {
            $batch = CouponBatch::create([
                'name' => $validated['name'],
                'prefix' => $manual ? 'MANUAL' : $validated['prefix'],
                'discount_type' => $validated['discount_type'],
                'discount_value' => $validated['discount_value'],
                'max_discount' => $validated['max_discount'] ?? null,
                'min_order' => $validated['min_order'] ?? null,
                'expires_at' => $validated['expires_at'] ?? null,
                'once_per_customer' => $request->boolean('once_per_customer'),
                'uses_per_code' => match ($validated['uses_mode']) {
                    'once' => 1,
                    'limited' => (int) $validated['uses_per_code'],
                    default => null, // unlimited
                },
                'notes' => $validated['notes'] ?? null,
                'is_active' => true,
            ]);

            if ($manual) {
                $now = now();
                Coupon::insert(array_map(fn ($code) => [
                    'coupon_batch_id' => $batch->id, 'code' => $code, 'created_at' => $now, 'updated_at' => $now,
                ], $manual));
            } else {
                $this->generateCodes($batch, (int) $validated['count']);
            }

            return $batch;
        });

        $created = $manual ? count($manual) : (int) $validated['count'];

        return redirect()->route('admin.coupons.show', $batch)
            ->with('success', $created . ' promo codes created. Download the list and share it with your partner.');
    }

    public function edit(CouponBatch $batch)
    {
        return view('admin.coupons.edit', compact('batch'));
    }

    /** Change the discount and rules of a batch. All its codes follow, the ones already given out too. */
    public function update(Request $request, CouponBatch $batch)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:1',
            'max_discount' => 'nullable|numeric|min:1',
            'min_order' => 'nullable|numeric|min:0',
            'expires_at' => 'nullable|date',
            'uses_mode' => 'required|in:once,limited,unlimited',
            'uses_per_code' => 'required_if:uses_mode,limited|nullable|integer|min:2|max:1000000',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validated['discount_type'] === 'percent' && $validated['discount_value'] > 100) {
            return back()->withInput()->withErrors(['discount_value' => 'A percentage cannot be more than 100.']);
        }

        $batch->update([
            'name' => $validated['name'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'max_discount' => $validated['discount_type'] === 'percent' ? ($validated['max_discount'] ?? null) : null,
            'min_order' => $validated['min_order'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'once_per_customer' => $validated['uses_mode'] !== 'once' && $request->boolean('once_per_customer'),
            'uses_per_code' => match ($validated['uses_mode']) {
                'once' => 1,
                'limited' => (int) $validated['uses_per_code'],
                default => null,
            },
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.coupons.show', $batch)->with('success', 'Batch updated. The new discount applies to all its codes from now on.');
    }

    /** Add more codes to a batch that already exists (same discount and rules). */
    public function addCodes(Request $request, CouponBatch $batch)
    {
        $validated = $request->validate([
            'count' => 'nullable|integer|min:1|max:5000',
            'manual_codes' => 'nullable|string|max:100000',
        ]);

        if (filled($validated['manual_codes'] ?? null)) {
            [$codes, $error] = $this->parseManualCodes($validated['manual_codes']);
            if ($error) {
                return back()->withInput()->withErrors(['manual_codes' => $error]);
            }
            $now = now();
            Coupon::insert(array_map(fn ($code) => [
                'coupon_batch_id' => $batch->id, 'code' => $code, 'created_at' => $now, 'updated_at' => $now,
            ], $codes));
            $added = count($codes);
        } elseif (filled($validated['count'] ?? null)) {
            if ($batch->prefix === 'MANUAL') {
                return back()->withInput()->withErrors(['count' => 'This batch was made from typed codes, so it has no prefix. Type the new codes in the box instead.']);
            }
            $added = (int) $validated['count'];
            $this->generateCodes($batch, $added);
        } else {
            return back()->withInput()->withErrors(['count' => 'Enter how many codes to add, or type the new codes.']);
        }

        return redirect()->route('admin.coupons.show', $batch)
            ->with('success', $added . ' new codes added to this batch. Download the CSV to get the full list.');
    }

    /** @return array{0: array, 1: ?string} the clean codes, or an error message */
    private function parseManualCodes(string $raw): array
    {
        $codes = collect(preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($c) => Coupon::normalize($c))->unique()->values();

        $bad = $codes->first(fn ($c) => !preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/', $c));
        if ($bad) {
            return [[], "\"{$bad}\" is not allowed. Use 3 to 40 letters, numbers, - or _ (no spaces)."];
        }
        if ($codes->count() > 5000) {
            return [[], 'Please add at most 5000 codes at a time.'];
        }
        $taken = Coupon::whereIn('code', $codes->all())->pluck('code');
        if ($taken->isNotEmpty()) {
            return [[], 'Already exist: ' . $taken->take(10)->implode(', ') . ($taken->count() > 10 ? ' ...' : '')];
        }

        return [$codes->all(), null];
    }

    public function show(Request $request, CouponBatch $batch)
    {
        $query = $batch->coupons()->with('order:id,order_number')->orderBy('id');

        if ($request->filled('search')) {
            $query->where('code', 'like', '%' . Coupon::normalize($request->input('search')) . '%');
        }
        if ($request->input('status') === 'used') {
            $query->where('uses_count', '>', 0);
        } elseif ($request->input('status') === 'unused') {
            $query->where('uses_count', 0);
        }

        $coupons = $query->paginate(50)->withQueryString();
        $total = $batch->coupons()->count();
        $used = $batch->coupons()->where('uses_count', '>', 0)->count();
        $usesTotal = (int) $batch->coupons()->sum('uses_count');

        return view('admin.coupons.show', compact('batch', 'coupons', 'total', 'used', 'usesTotal'));
    }

    public function download(CouponBatch $batch)
    {
        $filename = Str::slug($batch->name ?: $batch->prefix) . '-promo-codes.csv';

        return response()->streamDownload(function () use ($batch) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'Discount', 'Uses allowed', 'Valid until', 'Times used']);
            $batch->coupons()->orderBy('id')->chunk(500, function ($rows) use ($out, $batch) {
                foreach ($rows as $coupon) {
                    fputcsv($out, [
                        $coupon->code,
                        $batch->discount_label,
                        $batch->uses_label,
                        $batch->expires_at ? $batch->expires_at->format('d M Y') : 'No expiry',
                        $coupon->uses_count,
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function toggle(CouponBatch $batch)
    {
        $batch->update(['is_active' => !$batch->is_active]);

        return back()->with('success', 'Batch ' . ($batch->is_active ? 'activated' : 'paused') . '.');
    }

    public function destroy(CouponBatch $batch)
    {
        if ($batch->coupons()->where('uses_count', '>', 0)->exists()) {
            return back()->with('error', 'Some codes of this batch were already used on orders, so it cannot be deleted. Pause it instead.');
        }

        $batch->coupons()->delete();
        $batch->delete();

        return redirect()->route('admin.coupons.index')->with('success', 'Batch deleted.');
    }

    private function generateCodes(CouponBatch $batch, int $count): void
    {
        $made = 0;
        $now = now();

        while ($made < $count) {
            $rows = [];
            $seen = [];
            $want = min(500, $count - $made);

            while (count($rows) < $want) {
                $code = $batch->prefix . '-' . $this->randomPart(6);
                if (isset($seen[$code])) {
                    continue;
                }
                $seen[$code] = true;
                $rows[$code] = [
                    'coupon_batch_id' => $batch->id,
                    'code' => $code,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Drop any code that already exists (other batches share the same table)
            $taken = Coupon::whereIn('code', array_keys($rows))->pluck('code')->all();
            foreach ($taken as $code) {
                unset($rows[$code]);
            }

            Coupon::insert(array_values($rows));
            $made += count($rows);
        }
    }

    private function randomPart(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $part = '';
        for ($i = 0; $i < $length; $i++) {
            $part .= self::ALPHABET[random_int(0, $max)];
        }
        return $part;
    }
}
