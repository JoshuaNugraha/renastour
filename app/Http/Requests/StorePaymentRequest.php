<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\PassengerType;
use App\Models\Tour;
use App\Models\TourVariant;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $authenticatedUser = $this->user();

        return $authenticatedUser instanceof User && $authenticatedUser->isVerifiedCustomer();
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'tour_id' => ['required', 'integer', 'min:1'],
            'tour_variant_id' => ['nullable', 'integer', 'min:1'],
            'total_adult' => ['required', 'integer', 'min:1', 'max:25'],
            'total_child' => ['required', 'integer', 'min:0', 'max:25'],
            'booker' => ['required', 'array'],
            'booker.name' => ['required', 'string', 'max:255'],
            'booker.email' => ['required', 'email', 'max:255'],
            'booker.phone' => ['required', 'string', 'max:50'],
            'booker.note' => ['nullable', 'string', 'max:1000'],
            'participants' => ['required', 'array', 'min:1', 'max:50'],
            'participants.*.type' => ['required', 'string', Rule::enum(PassengerType::class)],
            'participants.*.name' => ['required', 'string', 'max:255'],
            'participants.*.email' => ['nullable', 'email', 'max:255', 'required_if:participants.*.type,adult'],
            'participants.*.phone' => ['nullable', 'string', 'max:50', 'required_if:participants.*.type,adult'],
            'participants.*.gender' => ['required', 'string', Rule::enum(Gender::class)],
            'participants.*.birth_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $totalAdult = $this->integer('total_adult');
                $totalChild = $this->integer('total_child');
                $totalPax = $totalAdult + $totalChild;

                /** @var list<array{type?: string}> $participants */
                $participants = $this->input('participants', []);
                $adultParticipants = 0;
                $childParticipants = 0;

                foreach ($participants as $participant) {
                    if (($participant['type'] ?? null) === PassengerType::Adult->value) {
                        $adultParticipants++;
                    } elseif (($participant['type'] ?? null) === PassengerType::Child->value) {
                        $childParticipants++;
                    }
                }

                if ($adultParticipants !== $totalAdult || $childParticipants !== $totalChild) {
                    $validator->errors()->add(
                        'participants',
                        'Jumlah peserta dewasa dan anak tidak sesuai dengan daftar peserta yang diisi.',
                    );

                    return;
                }

                $tour = Tour::query()
                    ->active()
                    ->withCount(['variants as active_variants_count' => static function ($query): void {
                        $query->where('is_active', true);
                    }])
                    ->find($this->integer('tour_id'));

                if ($tour === null) {
                    $validator->errors()->add('tour_id', 'Paket tour tidak ditemukan atau sudah tidak aktif.');

                    return;
                }

                $rawVariantId = $this->input('tour_variant_id');
                $tourVariantId = $rawVariantId !== null && $rawVariantId !== '' ? (int) $rawVariantId : null;
                $hasActiveVariants = (int) $tour->getAttribute('active_variants_count') > 0;

                if ($hasActiveVariants && $tourVariantId === null) {
                    $validator->errors()->add('tour_variant_id', 'Jadwal keberangkatan wajib dipilih untuk paket tour ini.');

                    return;
                }

                if ($tourVariantId !== null) {
                    $tourVariant = TourVariant::query()
                        ->active()
                        ->where('tour_id', $tour->id)
                        ->find($tourVariantId);

                    if ($tourVariant === null) {
                        $validator->errors()->add('tour_variant_id', 'Jadwal keberangkatan tidak ditemukan atau tidak aktif.');

                        return;
                    }

                    if ($tourVariant->quota !== null && $totalPax > $tourVariant->quota) {
                        $validator->errors()->add(
                            'total_adult',
                            "Jumlah peserta ({$totalPax}) melebihi sisa kuota keberangkatan ({$tourVariant->quota} kursi).",
                        );
                    }
                }
            },
        ];
    }
}
