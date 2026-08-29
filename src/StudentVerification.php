<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class StudentVerification extends Model
{
    public const TABLE = 'student_check_verifications';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $table = self::TABLE;

    protected $fillable = [
        'user_id',
        'real_name',
        'class_code',
        'seat_number',
        'status',
        'review_note',
        'submitted_at',
        'reviewed_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'uid');
    }

    public static function ensureTable(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        Schema::create(self::TABLE, function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('user_id')->unique();
            $table->string('real_name', StudentIdentity::MAX_NAME_LENGTH);
            $table->string('class_code', 3);
            $table->string('seat_number', 3);
            $table->string('status', 20)
                ->default(self::STATUS_PENDING)
                ->index();
            $table->text('review_note')->nullable();
            $table->dateTime('submitted_at');
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public static function submitPending(int $userId, array $data): self
    {
        return self::updateOrCreate(
            ['user_id' => $userId],
            [
                'real_name' => $data['real_name'],
                'class_code' => $data['class_code'],
                'seat_number' => $data['seat_number'],
                'status' => self::STATUS_PENDING,
                'review_note' => null,
                'submitted_at' => Carbon::now(),
                'reviewed_at' => null,
            ]
        );
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
