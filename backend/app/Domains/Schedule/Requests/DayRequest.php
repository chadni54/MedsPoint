<?php

namespace App\Domains\Schedule\Requests;

use App\Domains\Deliveries\Services\DeliveryDates;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class DayRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $first = CarbonImmutable::parse(UkDate::today())->subDays(config('schedule.dates.max_days_back'))->toDateString();

        return [
            'date' => [
                'bail', 'nullable', 'string', 'date_format:Y-m-d',
                "after_or_equal:{$first}", 'before_or_equal:'.DeliveryDates::last(),
            ],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['date.*' => 'Choose another date.'];
    }

    public function day(): string
    {
        return $this->validated('date') ?? UkDate::today();
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
