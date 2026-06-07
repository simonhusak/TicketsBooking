<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReserveTicketsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $eventId = $this->route('event')?->id;

        return [
            'ticket_category_id' => [
                'required',
                'integer',
                "exists:ticket_categories,id,event_id,{$eventId}",
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticket_category_id.exists' => 'The selected ticket category does not belong to this event.',
            'quantity.max'              => 'You may reserve a maximum of 10 tickets per order.',
        ];
    }
}
