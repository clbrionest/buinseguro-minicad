<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PreventivePatrol extends Model
{
    public const MODE_PREDETERMINADO = 'predeterminado';

    public const MODE_AUTOMATICO = 'automatico';

    public const AUTO_LANDMARK_RADIUS_METERS = 100;

    public const STOP_RADIUS_METERS = 35;

    public const STOP_MIN_SECONDS = 120;

    protected $fillable = [
        'folio',
        'device_id',
        'sector_id',
        'user_id',
        'patrol_assignment_id',
        'patrol_type',
        'tracking_mode',
        'status',
        'started_at',
        'ended_at',
        'start_odometer',
        'end_odometer',
        'mission_objective',
        'completion_notes',
        'gps_route',
        'gps_stops',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'gps_route' => 'array',
        'gps_stops' => 'array',
    ];

    public function isAutomatic(): bool
    {
        return $this->tracking_mode === self::MODE_AUTOMATICO;
    }

    public static function generateNextFolio(): string
    {
        $year = Carbon::now()->format('Y');
        $last = self::whereYear('created_at', $year)->latest('id')->first();
        $nextNumber = $last ? ($last->id + 1) : 1;

        return sprintf('PAT-%s-%04d', $year, $nextNumber);
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function sector()
    {
        return $this->belongsTo(Sector::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function patrolAssignment()
    {
        return $this->belongsTo(PatrolAssignment::class);
    }

    public function checkpoints()
    {
        return $this->hasMany(PreventivePatrolCheckpoint::class)->orderBy('order');
    }

    public function procedures()
    {
        return $this->hasMany(Procedure::class, 'preventive_patrol_id');
    }

    public function getDurationMinutesAttribute(): ?int
    {
        if (! $this->started_at) {
            return null;
        }

        $end = $this->ended_at ?? now();

        return (int) round($this->started_at->diffInMinutes($end));
    }

    public function getDurationFormattedAttribute(): string
    {
        $mins = $this->duration_minutes;
        if (is_null($mins)) {
            return 'N/A';
        }

        $hours = intdiv($mins, 60);
        $remainder = $mins % 60;

        if ($hours > 0) {
            return "{$hours}h {$remainder}m";
        }

        return "{$remainder}m";
    }

    public function getValidatedCheckpointsCountAttribute(): int
    {
        return $this->checkpoints->where('status', 'Validado')->count();
    }

    public function getTotalCheckpointsCountAttribute(): int
    {
        return $this->checkpoints->count();
    }

    public function getValidationPercentageAttribute(): int
    {
        $total = $this->total_checkpoints_count;
        if ($total === 0) {
            return 100;
        }

        return (int) round(($this->validated_checkpoints_count / $total) * 100);
    }

    public function recordGpsPoint($lat, $lng, $speed = null, ?Carbon $recordedAt = null): void
    {
        if (is_null($lat) || is_null($lng) || $lat === '' || $lng === '') {
            return;
        }

        $numLat = round((float) $lat, 7);
        $numLng = round((float) $lng, 7);
        $timestamp = $recordedAt ? $recordedAt->copy() : now();

        $route = is_array($this->gps_route) ? $this->gps_route : [];
        $route[] = [
            'lat' => $numLat,
            'lng' => $numLng,
            'recorded_at' => $timestamp->toIso8601String(),
            'speed' => is_numeric($speed) ? round((float) $speed, 1) : null,
        ];

        $stops = is_array($this->gps_stops) ? $this->gps_stops : [];
        if ($this->isAutomatic()) {
            $stops = $this->detectAndMergeStop($route, $stops, $numLat, $numLng, $timestamp);
        }

        $this->update([
            'gps_route' => $route,
            'gps_stops' => $stops,
        ]);

        if ($this->isAutomatic()) {
            $this->registerNearbyLandmarks($numLat, $numLng, $timestamp);
        }
    }

    /**
     * Detecta si el móvil permanece detenido (>= STOP_MIN_SECONDS dentro de STOP_RADIUS_METERS)
     * y registra o actualiza la detención en el arreglo de detenciones.
     *
     * @param  array<int, array<string, mixed>>  $route
     * @param  array<int, array<string, mixed>>  $stops
     * @return array<int, array<string, mixed>>
     */
    protected function detectAndMergeStop(array $route, array $stops, float $lat, float $lng, Carbon $timestamp): array
    {
        $anchorTime = $timestamp;

        for ($i = count($route) - 2; $i >= 0; $i--) {
            $pt = $route[$i];
            if (! isset($pt['lat'], $pt['lng'], $pt['recorded_at'])) {
                break;
            }

            $dist = Procedure::calculateDistanceMeters((float) $pt['lat'], (float) $pt['lng'], $lat, $lng);
            if (is_null($dist) || $dist > self::STOP_RADIUS_METERS) {
                break;
            }

            $anchorTime = Carbon::parse($pt['recorded_at']);
        }

        $durationSeconds = (int) $anchorTime->diffInSeconds($timestamp);
        if ($durationSeconds < self::STOP_MIN_SECONDS) {
            return $stops;
        }

        $anchorIso = $anchorTime->toIso8601String();
        $endIso = $timestamp->toIso8601String();

        $lastIdx = count($stops) - 1;
        if ($lastIdx >= 0) {
            $lastStop = $stops[$lastIdx];
            $distToLast = Procedure::calculateDistanceMeters(
                (float) ($lastStop['lat'] ?? 0),
                (float) ($lastStop['lng'] ?? 0),
                $lat,
                $lng
            );

            if (($lastStop['started_at'] ?? null) === $anchorIso || (! is_null($distToLast) && $distToLast <= self::STOP_RADIUS_METERS && ($lastStop['ended_at'] ?? '') >= $anchorIso)) {
                $existingStart = Carbon::parse($lastStop['started_at']);
                $stops[$lastIdx]['ended_at'] = $endIso;
                $stops[$lastIdx]['duration_seconds'] = (int) $existingStart->diffInSeconds($timestamp);

                return $stops;
            }
        }

        $nearbyLandmark = $this->findClosestLandmark($lat, $lng, self::AUTO_LANDMARK_RADIUS_METERS);

        $stops[] = [
            'lat' => $lat,
            'lng' => $lng,
            'started_at' => $anchorIso,
            'ended_at' => $endIso,
            'duration_seconds' => $durationSeconds,
            'landmark_id' => $nearbyLandmark?->id,
            'landmark_name' => $nearbyLandmark?->name,
        ];

        return $stops;
    }

    /**
     * Registra y valida automáticamente hitos cercanos al paso del móvil en modo automático.
     */
    protected function registerNearbyLandmarks(float $lat, float $lng, Carbon $timestamp): void
    {
        $landmarks = Landmark::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'name', 'address', 'latitude', 'longitude']);

        if ($landmarks->isEmpty()) {
            return;
        }

        $existingLandmarkIds = $this->checkpoints()
            ->whereNotNull('landmark_id')
            ->pluck('landmark_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $nextOrder = ((int) $this->checkpoints()->max('order')) + 1;

        foreach ($landmarks as $lm) {
            if (in_array((int) $lm->id, $existingLandmarkIds, true)) {
                continue;
            }

            $dist = Procedure::calculateDistanceMeters((float) $lm->latitude, (float) $lm->longitude, $lat, $lng);
            if (! is_null($dist) && $dist <= self::AUTO_LANDMARK_RADIUS_METERS) {
                PreventivePatrolCheckpoint::create([
                    'preventive_patrol_id' => $this->id,
                    'landmark_id' => $lm->id,
                    'name' => $lm->name,
                    'address' => $lm->address,
                    'latitude' => (float) $lm->latitude,
                    'longitude' => (float) $lm->longitude,
                    'order' => $nextOrder++,
                    'status' => 'Validado',
                    'validated_at' => $timestamp,
                    'validated_by_user_id' => auth()->id(),
                    'validation_lat' => $lat,
                    'validation_lng' => $lng,
                    'validation_distance_meters' => $dist,
                    'notes' => 'Registrado automáticamente por paso GPS',
                ]);

                $existingLandmarkIds[] = (int) $lm->id;
            }
        }
    }

    protected function findClosestLandmark(float $lat, float $lng, int $maxMeters): ?Landmark
    {
        $closest = null;
        $bestDist = $maxMeters + 1;

        foreach (Landmark::whereNotNull('latitude')->whereNotNull('longitude')->get(['id', 'name', 'latitude', 'longitude']) as $lm) {
            $dist = Procedure::calculateDistanceMeters((float) $lm->latitude, (float) $lm->longitude, $lat, $lng);
            if (! is_null($dist) && $dist <= $maxMeters && $dist < $bestDist) {
                $bestDist = $dist;
                $closest = $lm;
            }
        }

        return $closest;
    }
}
