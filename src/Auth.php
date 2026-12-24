<?php
	namespace App\Modules\Users;

	class Auth {

		/**
		 * @var        User|null  Logged user, once resolved
		 */
		public static $user = null;
		
		/**
		 * Get the logged user
		 *
		 * @return     \App\Modules\Users\User|null
		 */
		public static function user() {
			if(isset(self::$user) && is_object(self::$user) && self::$user->id) {
				return self::$user;
			}
			\Session::start();
			self::$user = self::userFromSession();
			if(self::$user === null && isset($_COOKIE["app_sessid"])) {
				self::$user = User::where("session_token", User::hashSessionToken((string)$_COOKIE["app_sessid"]))->first();
			}
			//a disabled user is logged out
			if(self::$user !== null && !self::$user->enabled) {
				self::$user = null;
			}
			return self::$user;
		}

		/**
		 * A password changed elsewhere closes the session: its data are removed, to not block the next login.
		 *
		 * @return     User|null
		 */
		private static function userFromSession(): ?User {
			if(!\Session::get("app_auth_user", false)) {
				return null;
			}
			$session_user = User::find(\Session::get("app_auth_user"));
			if($session_user !== null && hash_equals(self::passwordFingerprint($session_user), (string)\Session::get("app_auth_password", ""))) {
				return $session_user;
			}
			\Session::delete("app_auth_user");
			\Session::delete("app_auth_password");
			return null;
		}

		/**
		 * Whether this browser holds the "remember me" cookie of the user.
		 *
		 * @param      User  $user
		 * @return     bool
		 */
		public static function isRemembered(User $user): bool {
			$cookie_token = (string)($_COOKIE["app_sessid"] ?? "");
			return $cookie_token !== "" && hash_equals((string)$user->session_token, User::hashSessionToken($cookie_token));
		}

		/**
		 * Logs the user in the current session, bound to the password: changing it closes the other sessions.
		 *
		 * @param      User  $user
		 */
		public static function startSession(User $user): void {
			\Session::set("app_auth_user", $user->id);
			\Session::set("app_auth_password", self::passwordFingerprint($user));
		}

		private static function passwordFingerprint(User $user): string {
			return hash("sha256", (string)$user->password);
		}

		/**
		 * Get the logged user id
		 *
		 * @return     int|null
		 */
		public static function id() {
			return self::isLogged() ? self::user()->id : null;
		}

		/**
		 * Determines if user is logged.
		 *
		 * @return     bool  True if logged, False otherwise.
		 */
		public static function isLogged() {
			$user = self::user();
			return $user instanceof \App\Modules\Users\User;
		}

		/**
		 * Attempt to login with given credentials
		 *
		 * @param      string  $username     Username or email
		 * @param      string  $password
		 * @param      bool    $remember_me  Keep the user logged with a persistent cookie
		 *
		 * @return     bool    True on login success, False otherwise, also when there were too many failures (see LoginThrottle).
		 */
		public static function attemptLogin(string $username, #[\SensitiveParameter] string $password, bool $remember_me = false) {
			if(LoginThrottle::isBlocked($username)) {
				return false;
			}
			$u = User::where(function($query) use ($username) {
				//case insensitive on every database
				$query->whereRaw("lower(email) = lower(?)", [$username])
				->orWhereRaw("lower(username) = lower(?)", [$username]);
			})
			->where("enabled", 1)
			->first();
			if(!$u) {
				LoginThrottle::recordFailure($username);
				return false;
			}
			if(password_verify($password, $u->password)) {
				LoginThrottle::clear($username);
				//an id given to the visitor before the login must not become a logged one
				\App\System\Session::regenerateId();
				if($remember_me) {
					$u->setSessionToken();
					self::$user = $u;
				}
				else {
					self::startSession($u);
				}
				return true;
			}
			LoginThrottle::recordFailure($username);
			return false;
		}

		/**
		 * Logout the current logged user
		 *
		 * @return     bool    True on logout success, False otherwise.
		 */
		public static function logout() {
			\Auth::user()->unsetSessionToken();
			self::$user = null;
			\Session::delete("app_auth_user");
			\Session::delete("app_auth_password");
		}
	}