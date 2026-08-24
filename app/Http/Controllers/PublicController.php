<?php
namespace App\Http\Controllers;use Illuminate\Http\JsonResponse;use Illuminate\Support\Facades\DB;use Illuminate\View\View;use Throwable;
class PublicController extends Controller{public function home():View{return view('address.index');}public function address(string $digitalAddress):View{return view('address.index',['sharedDigitalAddress'=>$digitalAddress]);}public function health():JsonResponse{try{DB::select('select 1');return response()->json(['status'=>'ok','database'=>'ok']);}catch(Throwable){return response()->json(['status'=>'unavailable'],503);}}}
