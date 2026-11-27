<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoicePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'receipt' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'مبلغ الدفعة',
            'receipt' => 'إيصال التحويل',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'يرجى إدخال مبلغ الدفعة.',
            'amount.numeric' => 'يجب أن يكون مبلغ الدفعة رقمًا صحيحًا.',
            'amount.gt' => 'يجب أن يكون مبلغ الدفعة أكبر من صفر.',
            'amount.decimal' => 'لا يمكن أن يزيد مبلغ الدفعة عن منزلتين عشريتين.',
            'receipt.required' => 'يرجى إرفاق إيصال التحويل.',
            'receipt.mimes' => 'نوع الإيصال غير مسموح. ارفع PDF أو JPG أو JPEG أو PNG.',
            'receipt.max' => 'حجم الإيصال أكبر من الحد المسموح (10 ميجابايت).',
            'receipt.uploaded' => 'فشل رفع الإيصال. تحقق من حدود الرفع في PHP وحاول مرة أخرى.',
        ];
    }
}
