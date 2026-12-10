<?php

namespace App\Http\Requests;

class UpdateCtnReservationMessageRequest extends StoreCtnReservationMessageRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }
}
