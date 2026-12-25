<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BugTicket extends Model
{
    use HasFactory;

    public const PRIORITIES = [
        'rendah' => ['label' => 'Rendah', 'color' => '#64748B'],
        'sedang' => ['label' => 'Sedang', 'color' => '#F59E0B'],
        'tinggi' => ['label' => 'Tinggi', 'color' => '#EF4444'],
    ];

    public const STATUSES = [
        'baru'     => ['label' => 'Baru',     'color' => '#2563EB'],
        'diproses' => ['label' => 'Diproses', 'color' => '#F59E0B'],
        'selesai'  => ['label' => 'Selesai',  'color' => '#10B981'],
        'ditutup'  => ['label' => 'Ditutup',  'color' => '#64748B'],
    ];

    protected $fillable = [
        'ticket_code', 'reporter_name', 'reporter_contact', 'title', 'page_url',
        'priority', 'description', 'screenshot', 'status', 'admin_note',
    ];

    /**
     * Kode tiket memakai ID agar unik tanpa balapan counter antar-request.
     */
    public static function createWithCode(array $attributes): self
    {
        return DB::transaction(function () use ($attributes) {
            $ticket = static::create($attributes + [
                'ticket_code' => 'TMP-'.Str::random(12),
            ]);

            $ticket->update([
                'ticket_code' => 'BUG-'.str_pad((string) $ticket->id, 3, '0', STR_PAD_LEFT),
            ]);

            return $ticket;
        });
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority]['label'] ?? 'Sedang';
    }

    public function priorityColor(): string
    {
        return self::PRIORITIES[$this->priority]['color'] ?? '#F59E0B';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]['label'] ?? 'Baru';
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status]['color'] ?? '#2563EB';
    }
}
