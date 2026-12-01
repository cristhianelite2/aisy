<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Prospect extends Model
{
    public const STAGES = [
        'nuevo' => 'Por contactar',
        'contactado' => 'Contactado',
        'respondio' => 'Respondió',
        'llamada' => 'Llamada agendada',
        'cliente' => 'Cliente',
        'descartado' => 'No contactar',
    ];

    // Días después del primer contacto en que toca cada recordatorio.
    public const FOLLOW_UP_DAYS = [3, 7];

    protected $guarded = ['id'];

    protected $casts = [
        'analysis' => 'array',
        'contacts' => 'array',
        'rating' => 'float',
        'analyzed_at' => 'datetime',
        'contacted_at' => 'datetime',
        'last_contact_at' => 'datetime',
        'replied_at' => 'datetime',
        'call_at' => 'datetime',
        'client_at' => 'datetime',
        'opted_out_at' => 'datetime',
        'report_opened_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(fn (Prospect $p) => $p->report_token ??= Str::random(32));
    }

    /** Listos para el primer mensaje: analizados y sin baja. */
    public function scopeReady(Builder $query): Builder
    {
        return $query->where('stage', 'nuevo')->where('analysis_status', 'done')->whereNull('opted_out_at');
    }

    /** Contactados sin respuesta cuyo siguiente recordatorio ya venció. */
    public function scopeFollowUpDue(Builder $query): Builder
    {
        return $query->where('stage', 'contactado')->whereNull('opted_out_at')
            ->where(function (Builder $q): void {
                foreach (self::FOLLOW_UP_DAYS as $n => $days) {
                    $q->orWhere(fn (Builder $w) => $w->where('follow_ups', $n)->where('contacted_at', '<=', now()->subDays($days)));
                }
            });
    }

    public static function contactedToday(): int
    {
        return static::where('last_contact_at', '>=', today())->count();
    }

    public function isFollowUpDue(): bool
    {
        $days = self::FOLLOW_UP_DAYS[$this->follow_ups] ?? null;

        return $this->stage === 'contactado' && !$this->opted_out_at && $days !== null
            && (bool) $this->contacted_at?->lte(now()->subDays($days));
    }

    public function canBeContacted(): bool
    {
        return !$this->opted_out_at && (($this->stage === 'nuevo' && $this->analysis_status === 'done') || $this->isFollowUpDue());
    }

    /** Teléfono en formato wa.me (52 + 10 dígitos), o null si no es un número mexicano válido. */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) ($this->contacts['whatsapp'] ?? $this->phone));
        $digits = preg_replace('/^(?:00)?521?(?=\d{10}$)/', '', $digits);

        return strlen($digits) === 10 ? "52{$digits}" : null;
    }

    /** Argumentos de venta del giro; los giros nuevos se agregan en config/aisy.php. */
    public function giroConfig(): array
    {
        $giros = config('aisy.prospecting.giros');

        return ($giros[$this->giro] ?? ['label' => Str::headline($this->giro)]) + $giros['default'];
    }
}
