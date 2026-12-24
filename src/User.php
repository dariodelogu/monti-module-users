<?php
	namespace App\Modules\Users;

	class User extends \App\System\MVC\Model {

		/**
		 * Letters, numbers, dot and underscore.
		 */
		public const USERNAME_VALIDATION_RULE = 'regex:/^[A-Za-z0-9._]+\z/';

		use \Illuminate\Database\Eloquent\SoftDeletes;
		use \App\System\Authorization\Authorizable;

		/**
		 * Cookie options of the "remember me" cookie.
		 *
		 * @param      int    $expires  Expiration timestamp
		 *
		 * @return     array
		 */
		private function sessionCookieOptions(int $expires): array {
			$is_https = !empty($_SERVER["HTTPS"]) || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";
			return [
				"expires" => $expires,
				"path" => "/",
				"secure" => $is_https,
				"httponly" => true,
				"samesite" => "Lax",
			];
		}

		/**
		 * "Remember me" token and cookie. The duration is the config "users.remember_me_days", 365 by default.
		 * @return     bool
		 */
		public function setSessionToken() {
			$token = bin2hex(random_bytes(32));
			//only the hash is saved: who reads the database can't use it as a cookie
			$this->session_token = self::hashSessionToken($token);
			$remember_me_days = (int)config("users.remember_me_days", 365);
			setcookie("app_sessid", $token, $this->sessionCookieOptions(time() + (3600 * 24 * $remember_me_days)));
			return $this->save();
		}

		/**
		 * @param      string  $token  Value of the "remember me" cookie
		 * @return     string
		 */
		public static function hashSessionToken(#[\SensitiveParameter] string $token): string {
			return hash("sha256", $token);
		}

		/**
		 * @return     bool
		 */
		public function unsetSessionToken() {
			if(isset($_COOKIE["app_sessid"])) {
				setcookie("app_sessid", "", $this->sessionCookieOptions(time() - 1));
			}
			$this->session_token = null;
			return $this->save();
		}

		/**
		 * Generates the code if empty, avoiding duplicates.
		 * @param      string  $code  Requested code
		 */
		public function setCodeAttribute(string $code) {
	        $max = User::all()->count();
	        if(empty($code)) {
	            $code = substr(sha1(microtime() . rand(0, 9999)), 0, 8);
	        }
	        $code_has_changed = $this->id > 0 && $this->code != $code;
	        $this->attributes["code"] = null;
	        if($this->id < 1 || $code_has_changed) {
	            if($max == 0) {
	                $this->attributes["code"] = $code;
	            }
	            else {
	                $loop = 0;
	                while(User::codeExists($code) && $loop < $max) {
	                    $loop++;
	                    $code = substr(sha1(microtime() . rand(0, 9999)), 0, 8);
	                }
	                if(!User::codeExists($code)) {
	                    $this->attributes["code"] = $code;
	                }
	            }
	        }
	        else {
	            $this->attributes["code"] = $code;
	        }
	    }

		/**
		 * Generated if not set.
		 * @return     string
		 */
		public function getCodeAttribute() {
			return $this->attributes["code"] ?? self::generateCode();
		}

	    /**
	     * @param      string  $code  Code
	     * @return     bool
	     */
	    public static function codeExists(string $code) {
	        return User::where("code", $code)->count() > 0;
	    }

	    /**
	     * 8 hexadecimal characters.
	     * @return     string
	     */
	    public static function generateCode() {
	        return substr(sha1(microtime() . rand(0, 9999)), 0, 8);
	    }

		/**
		 * Empty if not set.
		 * @return     string  Empty if not set
		 */
		public function getUsernameAttribute() {
			return $this->attributes["username"] ?? "";
		}

		/**
		 * Whether the username is not used by another user, soft-deleted ones included.
		 */
		public static function isUsernameAvailable(string $username, ?int $exclude_user_id = null): bool {
			$query = self::withTrashed()->whereRaw("lower(username) = lower(?)", [$username]);
			if($exclude_user_id) {
				$query->where("id", "!=", $exclude_user_id);
			}
			return !$query->exists();
		}

		/**
		 * Whether the email is not used by another user, soft-deleted ones included.
		 */
		public static function isEmailAvailable(string $email, ?int $exclude_user_id = null): bool {
			$query = self::withTrashed()->whereRaw("lower(email) = lower(?)", [$email]);
			if($exclude_user_id) {
				$query->where("id", "!=", $exclude_user_id);
			}
			return !$query->exists();
		}

		/**
		 * Stores the bcrypt hash and forgets the "remember me" token.
		 * @param      string  $pw  Plain password
		 */
		public function setPasswordAttribute(string $pw) {
			$this->attributes["password"] = password_hash($pw, PASSWORD_BCRYPT, [
				"cost" => (int)config("users.auth.passwords.bcrypt_cost", 12)
			]);
			$this->attributes["session_token"] = null;
		}

		/**
		 * @param      string  $pw  Plain password
		 * @return     bool
		 */
		public function is_current_password(string $pw) {
			return password_verify($pw, $this->password);
		}
	}