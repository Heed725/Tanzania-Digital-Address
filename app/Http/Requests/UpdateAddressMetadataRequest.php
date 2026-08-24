<?php
namespace App\Http\Requests;
use App\Models\Address;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UpdateAddressMetadataRequest extends FormRequest
{
    public function authorize(): bool{return $this->user()?->can('updateMetadata',$this->route('address'))??false;}
    public function rules(): array{return ['address_type'=>['required',Rule::in(Address::TYPES)],'label'=>['nullable','string','max:100'],'building_name'=>['nullable','string','max:160'],'unit_number'=>['nullable','string','max:50'],'floor_number'=>['nullable','string','max:50'],'unit_is_public'=>['sometimes','boolean']];}
}
