<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureSearchIndex extends Model
{
    protected $table = 'procedure_search_indexes';

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'procedure_id';

    protected $fillable = [
        'procedure_id',
        'searchable_text',
        'metadata_text',
        'logs_text',
        'updated_at',
    ];

    protected $casts = [
        'updated_at' => 'datetime',
    ];

    public function procedure()
    {
        return $this->belongsTo(Procedure::class);
    }
}
