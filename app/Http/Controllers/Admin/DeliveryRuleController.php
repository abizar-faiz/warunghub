<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit;
use App\Domain\RecommendationEngine;
use App\Http\Controllers\Controller;
use App\Models\DeliveryDestination;
use App\Models\DeliveryHour;
use App\Models\DeliveryRule;
use App\Models\Location;
use App\Models\ScheduleException;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DeliveryRuleController extends Controller
{
    public function index(Warung $warung)
    {
        $warung->load(['deliveryRules.hours', 'deliveryRules.destination', 'deliveryRules.location', 'deliveryRules.exceptions']);

        return view('admin.cakupan.index', [
            'warung' => $warung,
            'rules' => $warung->deliveryRules,
            'locations' => Location::orderBy('type')->orderBy('name')->get(),
            'destinations' => DeliveryDestination::with('location')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Warung $warung)
    {
        $validated = $this->validatePayload($request);
        $validated['warung_id'] = $warung->id;

        $duplicate = $warung->deliveryRules()
            ->where('delivery_type', $validated['delivery_type'])
            ->where('target_type', $validated['target_type'])
            ->where('location_id', $validated['location_id'])
            ->where('destination_id', $validated['destination_id'])
            ->exists();

        if ($duplicate) {
            return back()->with('error', 'Aturan duplikat untuk kombinasi warung, tujuan, dan jenis delivery ini.');
        }

        $rule = DeliveryRule::create($validated);
        $this->syncHours($rule, $request);
        $warung->increment('version');

        Audit::log('delivery_rule.created', $rule);

        return back()->with('success', 'Aturan cakupan disimpan. Verifikasi tarif agar masuk rekomendasi.');
    }

    public function update(Request $request, DeliveryRule $rule)
    {
        $validated = $this->validatePayload($request);

        if ($validated['target_type'] === 'destination' && ! $validated['destination_id']) {
            return back()->with('error', 'Aturan tingkat titik wajib memilih titik tujuan publik.');
        }

        if ($validated['target_type'] === 'location' && ! $validated['location_id']) {
            return back()->with('error', 'Aturan tingkat wilayah wajib memilih wilayah.');
        }

        $validated['verified_at'] = null;
        $validated['verified_by'] = null;

        $rule->update($validated);
        $this->syncHours($rule, $request);
        $rule->warung->increment('version');

        Audit::log('delivery_rule.updated', $rule);

        return back()->with('success', 'Aturan diperbarui. Verifikasi ulang tarif setelah perubahan.');
    }

    public function destroy(DeliveryRule $rule)
    {
        $rule->warung->increment('version');
        Audit::log('delivery_rule.deleted', $rule);
        $rule->delete();

        return back()->with('success', 'Aturan cakupan dihapus.');
    }

    public function verify(DeliveryRule $rule)
    {
        $rule->update([
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        $rule->warung->increment('version');
        Audit::log('delivery_rule.verified', $rule);

        return back()->with('success', 'Aturan diverifikasi. Berlaku 30 hari untuk rekomendasi terverifikasi.');
    }

    public function test(Request $request, Warung $warung)
    {
        $now = Carbon::now($warung->timezone);

        $engine = RecommendationEngine::forRequest(
            (int) $request->input('budget', 20000),
            (int) $request->input('people', 1),
            $request->integer('destination_id') ?: null,
            $request->integer('location_id') ?: null,
            (string) $request->input('waktu', $now->copy()->addHour()->format('H:i')),
            null,
            $now,
        );

        $result = $engine?->run();

        return back()->with('success', $result
            ? 'Uji kecocokan: '.$result['verified']->count().' terverifikasi, '.$result['unconfirmed']->count().' perlu konfirmasi, alasan gagal: '.json_encode($result['reasons'])
            : 'Input uji tidak valid. Isi budget, orang, waktu, dan tujuan.');
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'target_type' => ['required', 'in:location,destination'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'destination_id' => ['nullable', 'exists:delivery_destinations,id'],
            'delivery_type' => ['required', 'in:mandiri,pihak_ketiga'],
            'minimum_subtotal' => ['integer', 'min:0'],
            'delivery_fee_type' => ['required', 'in:free,fixed,confirm'],
            'delivery_fee' => ['integer', 'min:0'],
            'packaging_fee_per_person' => ['integer', 'min:0'],
            'order_fee' => ['integer', 'min:0'],
        ]);

        if ($validated['target_type'] === 'destination') {
            $validated['location_id'] = null;
        } else {
            $validated['destination_id'] = null;
        }

        if ($validated['delivery_fee_type'] !== DeliveryRule::FEE_FIXED) {
            $validated['delivery_fee'] = 0;
        }

        return [
            'target_type' => $validated['target_type'],
            'location_id' => $validated['location_id'] ?? null,
            'destination_id' => $validated['destination_id'] ?? null,
            'delivery_type' => $validated['delivery_type'],
            'is_served' => $request->boolean('is_served', true),
            'minimum_subtotal' => $validated['minimum_subtotal'] ?? 0,
            'delivery_fee_type' => $validated['delivery_fee_type'],
            'delivery_fee' => $validated['delivery_fee'] ?? 0,
            'packaging_fee_per_person' => $validated['packaging_fee_per_person'] ?? 0,
            'packaging_fee_confirmed' => $request->boolean('packaging_fee_confirmed'),
            'order_fee' => $validated['order_fee'] ?? 0,
            'order_fee_confirmed' => $request->boolean('order_fee_confirmed'),
            'note' => $request->input('note'),
        ];
    }

    private function syncHours(DeliveryRule $rule, Request $request): void
    {
        foreach (range(1, 7) as $day) {
            $payload = $request->input("hours.$day", []);

            DeliveryHour::updateOrCreate(
                ['delivery_rule_id' => $rule->id, 'day' => $day],
                [
                    'is_24h' => (bool) ($payload['is_24h'] ?? false),
                    'is_closed' => (bool) ($payload['is_closed'] ?? false),
                    'open_time' => $payload['open_time'] ?? null,
                    'close_time' => $payload['close_time'] ?? null,
                ],
            );
        }

        $rule->exceptions()->delete();

        foreach ($request->input('exceptions', []) as $exception) {
            if (blank($exception['date'] ?? null)) {
                continue;
            }

            ScheduleException::create([
                'delivery_rule_id' => $rule->id,
                'date' => $exception['date'],
                'is_closed' => (bool) ($exception['is_closed'] ?? true),
                'open_time' => $exception['open_time'] ?? null,
                'close_time' => $exception['close_time'] ?? null,
                'note' => $exception['note'] ?? null,
            ]);
        }
    }
}
