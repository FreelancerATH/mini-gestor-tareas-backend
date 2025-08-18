<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tarea extends Model
{
    use HasFactory;

    protected $table = 'tareas';

    const STATUS_PENDING = 'pendiente';
    const STATUS_IN_PROGRESS = 'en_procreso';
    const STATUS_COMPLETED = 'completada';
    const STATUS_CANCELLED = 'cancelada';

    protected $fillable = [
        'title',
        'description',
        'status' => self::STATUS_PENDING,
    ];

    

    public static function getStatuses()
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function validateStatus($status)
    {
        return in_array($status, self::getStatuses());
    }

    // Scopes para Query Builder
    public static function applyStatusFilter($query, $status)
    {
        if ($status && in_array($status, self::getStatuses())) {
            $query->where('status', $status);
        }
        return $query;
    }

    public static function applySearchFilter($query, $searchTerm)
    {
        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%");
            });
        }
        return $query;
    }

    public static function applySorting($query, $sortBy, $sortDir)
    {
        $validSortFields = ['title', 'status', 'created_at', 'updated_at'];
        $validSortDirections = ['asc', 'desc'];

        if (in_array($sortBy, $validSortFields)) {
            $direction = in_array($sortDir, $validSortDirections) ? $sortDir : 'asc';
            $query->orderBy($sortBy, $direction);
        }
        return $query;
    }
}
