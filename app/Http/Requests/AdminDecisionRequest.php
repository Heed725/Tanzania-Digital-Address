<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class AdminDecisionRequest extends FormRequest
{
    public function authorize(): bool{return $this->user()?->isAdmin()??false;}
    public function rules(): array{return ['admin_note'=>[$this->routeIs('*.reject')?'required':'nullable','string','max:2000']];}
}
