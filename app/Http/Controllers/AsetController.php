<?php

namespace App\Http\Controllers;

use Auth;
use App\Models\Aset;
use App\Models\Wilayah;
use Illuminate\Http\Request;

class AsetController extends Controller
{
    public function index(){
        $query = Aset::where('is_hidden', 0);

        if(Auth::user()->role !== 1){
            $query->where('wilayah_id', Auth::user()->wilayah_id);
        }

        $asets = $query->get();
        return view('asset.index', compact('asets'));
    }

    public function create(){
        if(Auth::user()->role !== 1){
            return redirect('/asset');
        }
        $wilayah = Wilayah::all();
        return view('asset.create', compact('wilayah'));
    }
}
