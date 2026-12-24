<?php
namespace App\Modules\Users;

class PasswordResetRequest extends \App\System\MVC\Model {
    protected $table = "password_recovers",
              $casts = [
                "created_at" => "datetime"
              ]
    ;
    /**
     * @var        bool  The table has no "updated_at" column
     */
    public $timestamps = false;



    /**
     * Seconds since the creation.
     * @return     int
     */
    public function getElapsedTimeAttribute() {
        return abs($this->created_at->getTimestamp() - time());
    }

    /**
     * Expiry from config "users.auth.passwords.expire", in minutes (default 15).
     * @return     bool
     */
    public function is_expired() {
        $expire_minutes = config("users.auth.passwords.expire", 15);
        return $this->elapsed_time > $expire_minutes * 60;
    }

    /**
     * From config "users.auth.passwords.throttle", in minutes (default 1).
     * @return     bool
     */
    public function trigger_throttling() {
        $throttle_minutes = config("users.auth.passwords.throttle", 1);
        return $this->elapsed_time <= $throttle_minutes * 60;
    }

    /**
     * @param      User  $user  User who asks the reset
     * @return     static
     */
    public static function create_for_user($user) {
        $token = bin2hex(random_bytes(20));
        $req = new static();
        $req->user_id = $user->id;
        $req->email = $user->email;
        $req->token = $token;
        $req->created_at = time();
        $req->save();
        $req->setRelation("user", $user);
        return $req;
    }

    /**
     * @return     \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    #[\Override]
    public function user() {
        return $this->belongsTo(\App\Modules\Users\User::class);
    }
}
