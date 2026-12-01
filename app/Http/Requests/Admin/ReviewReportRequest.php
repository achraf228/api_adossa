<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ApiRequest;

class ReviewReportRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['status' => ['required', 'in:reviewed,dismissed']];
    }
}
