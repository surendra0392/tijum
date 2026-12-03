<?php

declare(strict_types=1);

namespace App\Http\Requests\Kyc;

use App\Enums\CustomerKycDocumentType;
use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminApproveManualKycRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return $admin instanceof Admin && $admin->hasPermission('customer_kyc.review');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'document_type' => ['required', 'string', Rule::in(CustomerKycDocumentType::values())],
            'verified_name' => ['required', 'string', 'min:2', 'max:150'],
            'evidence_reference' => ['required', 'string', 'min:4', 'max:120'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'masked_identifier' => ['nullable', 'string', 'max:32'],
            'issuer_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
