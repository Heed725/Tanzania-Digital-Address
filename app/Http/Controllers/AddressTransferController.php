<?php
namespace App\Http\Controllers;
use App\Http\Requests\InitiateTransferRequest; use App\Models\Address; use App\Models\AddressTransferRequest; use App\Services\AddressTransferService; use Illuminate\Http\RedirectResponse; use Illuminate\View\View;
class AddressTransferController extends Controller
{
    public function __construct(private readonly AddressTransferService $service){}
    public function index():View{return view('transfers.index',['transfers'=>auth()->user()->incomingTransfers()->with(['address','sender'])->latest()->paginate(15)]);}
    public function store(InitiateTransferRequest $request,Address $address):RedirectResponse{$this->service->initiate($address,$request->user(),$request->validated('recipient'),$request->validated('note'));return back()->with('success','Ombi la uhamisho limetumwa.');}
    public function accept(AddressTransferRequest $transfer):RedirectResponse{$this->authorize('accept',$transfer);$this->service->accept($transfer,auth()->user());return back()->with('success','Uhamisho umekubaliwa na unasubiri admin.');}
    public function reject(AddressTransferRequest $transfer):RedirectResponse{$this->authorize('reject',$transfer);$this->service->rejectByRecipient($transfer,auth()->user());return back()->with('success','Uhamisho umekataliwa.');}
    public function cancel(AddressTransferRequest $transfer):RedirectResponse{$this->authorize('cancel',$transfer);$this->service->cancel($transfer,auth()->user());return back()->with('success','Uhamisho umeghairiwa.');}
}
