<?php

namespace App\Http\Requests;

use App\Services\BookingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'string'],
            'time' => ['required', 'string'],
            'guest_name' => ['required', 'string', 'min:2', 'max:120'],
            'guest_phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9\s\-]{6,17}$/'],
            'guest_company' => ['nullable', 'string', 'max:150'],
            'purpose' => ['required', 'string', 'min:2', 'max:255'],
            'host_id' => ['required', Rule::exists('hosts', 'id')->where('is_active', true)->where(fn ($q) => \App\Models\Branch::currentId() === null ? $q : $q->where('branch_id', \App\Models\Branch::currentId()))],
            'notes' => ['nullable', 'string', 'max:500'],
            'consent' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if (! $validator->errors()->hasAny(['date', 'time']) && ! app(BookingService::class)->startsAt($this->input('date'), $this->input('time'))) {
                $validator->errors()->add('time', __('public.booking.err.schedule'));
            }
        }];
    }

    public function messages(): array
    {
        return [
            'date.required' => __('public.booking.err.schedule'),
            'time.required' => __('public.booking.err.schedule'),
            'guest_name.required' => __('public.err.name'),
            'guest_phone.required' => __('public.err.phone'),
            'guest_phone.regex' => __('public.err.phone'),
            'purpose.required' => __('public.err.purpose'),
            'purpose.min' => __('public.err.purpose'),
            'purpose.max' => __('public.err.purpose_max'),
            'host_id.required' => __('public.err.host'),
            'host_id.exists' => __('public.err.host'),
            'consent.accepted' => __('public.err.consent'),
        ];
    }
}
