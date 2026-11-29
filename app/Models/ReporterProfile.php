<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporterProfile extends Model
{
    protected $guarded = [];

    protected $casts = [
        'user_id' => 'integer',
        'is_approved' => 'boolean',
    ];

    public function reporterTypes()
    {
        return $this->belongsToMany(ReporterType::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function divisionData()
    {
        return $this->belongsTo(Division::class, 'division', 'id');
    }

    public function districtData()
    {
        return $this->belongsTo(District::class, 'district', 'id');
    }

    public function upazilaData()
    {
        return $this->belongsTo(Upazila::class, 'upazila', 'id');
    }

    public function unionData()
    {
        return $this->belongsTo(Union::class, 'union', 'id');
    }

    public function bloodGroupData()
    {
        return $this->belongsTo(BloodGroup::class, 'blood_group', 'id');
    }

    public function cityCorporationData()
    {
        return $this->belongsTo(CityCorporation::class, 'city_corporation', 'id');
    }

    public function wardData()
    {
        return $this->belongsTo(Ward::class, 'ward', 'id');
    }

    public function getReporterTypesArrayAttribute(): array
    {
        if (empty($this->reporter_types)) {
            return [];
        }

        return array_filter(array_map('intval', explode(',', $this->reporter_types)));
    }

    public function pourashavaData()
    {
        return $this->belongsTo(Pourashava::class, 'pourashava', 'id');
    }

    public function pourashavaWardData()
    {
        return $this->belongsTo(PourashavaWard::class, 'pourashava_ward', 'id');
    }

    public function reporterAreaData()
    {
        return $this->belongsTo(ReporterArea::class, 'reporter_area', 'id');
    }

    /**
     * Return a collection of ReporterType models from the
     * comma-separated `reporter_types` column.
     */
    public function getReporterTypeModelsAttribute()
    {
        $ids = $this->getReporterTypesArrayAttribute();

        if (empty($ids)) {
            return collect();
        }

        return ReporterType::whereIn('id', $ids)->get();
    }

    /**
     * Primary type name (first ID only).
     * e.g. "17"  →  "সাংবাদিক"
     */
    public function getReporterTypeNameAttribute(): string
    {
        return $this->reporter_type_models->first()?->name ?? '';
    }

    /**
     * All type names joined with a comma.
     * e.g. "17,18"  →  "সাংবাদিক, ফটো সাংবাদিক"
     */
    public function getReporterTypeNamesAttribute(): string
    {
        return $this->reporter_type_models->pluck('name')->filter()->implode(', ');
    }

    /**
     * Array of {id, name} pairs — useful for Vue loops.
     */
    public function getReporterTypesListAttribute(): array
    {
        return $this->reporter_type_models
            ->map(fn($t) => ['id' => $t->id, 'name' => $t->name])
            ->values()
            ->all();
    }
}
