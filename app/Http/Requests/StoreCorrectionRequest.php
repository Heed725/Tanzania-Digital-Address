<?php
namespace App\Http\Requests;
use App\Models\AddressCorrectionRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class StoreCorrectionRequest extends FormRequest
{
    public function authorize(): bool{return $this->user()?->can('requestCorrection',$this->route('address'))??false;}
    public function rules(): array{return ['correction_type'=>['required',Rule::in(AddressCorrectionRequest::TYPES)],'requested_value'=>['nullable','string','max:2000','required_unless:correction_type,location'],'requested_latitude'=>['nullable','required_if:correction_type,location','numeric','between:-90,90'],'requested_longitude'=>['nullable','required_if:correction_type,location','numeric','between:-180,180'],'reason'=>['required','string','max:2000']];}
}
