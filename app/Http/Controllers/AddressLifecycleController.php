<?php
namespace App\Http\Controllers;
use App\Http\Requests\UpdateAddressMetadataRequest; use App\Models\Address; use App\Models\AddressAuditLog; use Illuminate\Http\RedirectResponse; use Illuminate\Support\Facades\DB;
class AddressLifecycleController extends Controller
{
    public function update(UpdateAddressMetadataRequest $request,Address $address):RedirectResponse{$address->update([...$request->validated(),'unit_is_public'=>$request->boolean('unit_is_public')]);return back()->with('success','Taarifa za anwani zimehifadhiwa.');}
    public function archive(Address $address):RedirectResponse{$this->authorize('archive',$address);DB::transaction(function()use($address){$locked=Address::whereKey($address->id)->lockForUpdate()->firstOrFail();abort_unless($locked->status==='active',422);$locked->update(['status'=>'archived','archived_at'=>now()]);AddressAuditLog::create(['address_id'=>$locked->id,'user_id'=>auth()->id(),'action'=>'address_archived']);});return redirect()->route('my-addresses')->with('success','Anwani imehifadhiwa kwenye kumbukumbu.');}
}
