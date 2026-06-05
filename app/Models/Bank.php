<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Bank extends Model
{
    use HasFactory;

    protected $table = 'tb_bank';
    //protected $primaryKey = 'id_bank';
    //public $timestamps = false;

    protected $fillable = [
        'nama_bank',
       // 'keterangan'
    ];
}