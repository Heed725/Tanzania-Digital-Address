<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class InitiateTransferRequest extends FormRequest
{
    public function authorize(): bool{return $this->user()?->can('initiateTransfer',$this->route('address'))??false;}
    public function rules(): array{return ['recipient'=>['required','string','max:255'],'note'=>['nullable','string','max:1000']];}
}
