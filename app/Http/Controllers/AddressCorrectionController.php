<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreCorrectionRequest; use App\Models\Address; use App\Services\AddressCorrectionService; use Illuminate\Http\RedirectResponse;
class AddressCorrectionController extends Controller
{
    public function __construct(private readonly AddressCorrectionService $service){}
    public function store(StoreCorrectionRequest $request,Address $address):RedirectResponse{$this->service->request($address,$request->user(),$request->validated());return back()->with('success','Ombi la marekebisho limewasilishwa.');}
}
