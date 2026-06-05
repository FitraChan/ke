<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use Illuminate\Http\Request;
use DataTables;

class BankController extends Controller
{
    public function index()
    {
        return view('bank.index');
    }

    public function datatable(Request $request)
    {
        if ($request->ajax()) {
            $data = Bank::latest()->get();
            return datatables()->of($data)
                ->addIndexColumn()
                ->addColumn('action', function($row){
                    $btn = '<a href="javascript:void(0)" data-toggle="tooltip" data-id="'.$row->id.'" data-original-title="Edit" class="edit btn btn-info btn-sm edit-bank">Edit</a>';
                    $btn = $btn.' <a href="javascript:void(0)" data-toggle="tooltip" data-id="'.$row->id.'" data-original-title="Delete" class="btn btn-danger btn-sm delete-bank">Delete</a>';
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
    }

    public function create()
    {
        return view('bank.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_bank' => 'required|string|max:255',
            
        ]);

        Bank::create($request->all());

        return response()->json(['success' => 'Bank berhasil ditambahkan']);
    }

    public function edit($id)
    {
        $bank = Bank::find($id);
        return response()->json($bank);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_bank' => 'required|string|max:255',
           
        ]);

        $bank = Bank::find($id);
        $bank->update($request->all());

        return response()->json(['success' => 'Bank berhasil diperbarui']);
    }

    public function destroy($id)
    {
        $bank = Bank::find($id);
        $bank->delete();

        return response()->json(['success' => 'Bank berhasil dihapus']);
    }
}