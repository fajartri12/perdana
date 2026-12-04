<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    protected $table = 'produk';

    protected $primaryKey = 'kode';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'hpp' => 'float',
        'harga' => 'float',
        'harga2' => 'float',
        'stok' => 'float',
        'kategori' => 'integer',
        'tampil' => 'integer',
    ];

    public function scopeTampil($query)
    {
        return $query->where('tampil', 1);
    }

    public function scopeCari($query, ?string $keyword)
    {
        if ($keyword === null || $keyword === '') {
            return $query;
        }

        $like = '%'.$keyword.'%';

        return $query->where(function ($q) use ($like) {
            $q->where('nama', 'like', $like)->orWhere('kode', 'like', $like);
        });
    }
}
