<?php
	namespace App\Modules\Users;

	use App\System\Cache;

	/**
	 * Stops who tries many passwords: too many failures block the login for a while.
	 * The failures are counted for the account from one IP address, and for the IP address alone.
	 * Config (config/users.php, key "auth"): login.max_attempts (default 5), login.max_attempts_per_ip (default 30),
	 * login.lock_minutes (default 15).
	 */
	class LoginThrottle {

		/**
		 * Checks both the account and the IP address.
		 * @param      string  $username  Username or email
		 * @return     bool
		 */
		public static function isBlocked(string $username): bool {
			foreach(self::getLimits($username) as $cache_key => $max_attempts) {
				if(self::countFailures($cache_key) >= $max_attempts) {
					return true;
				}
			}
			return false;
		}

		public static function recordFailure(string $username): void {
			$lock_seconds = (int)config("users.auth.login.lock_minutes", 15) * 60;
			foreach(array_keys(self::getLimits($username)) as $cache_key) {
				$failures = self::countFailures($cache_key) + 1;
				try {
					Cache::set($cache_key, $failures, $lock_seconds);
				}
				catch(\Throwable $cache_error) {
					//without the cache the login still works
					error_log("Login attempts not counted: " . $cache_error->getMessage());
				}
			}
		}

		/** After a good login the account starts again. The count of the IP address stays. */
		public static function clear(string $username): void {
			try {
				Cache::getAdapter()->removeItem(self::getAccountKey($username));
			}
			catch(\Throwable $cache_error) {
				error_log("Login attempts not cleared: " . $cache_error->getMessage());
			}
		}

		/**
		 * @return array<string, int> Most failures allowed, by cache key
		 */
		private static function getLimits(string $username): array {
			return [
				self::getAccountKey($username) => (int)config("users.auth.login.max_attempts", 5),
				"login_ip_" . sha1(self::getIpAddress()) => (int)config("users.auth.login.max_attempts_per_ip", 30)
			];
		}

		/**
		 * Failures are counted by account and IP address.
		 * @param      string  $username  Username or email
		 * @return     string
		 */
		private static function getAccountKey(string $username): string {
			return "login_user_" . sha1(mb_strtolower(trim($username)) . "|" . self::getIpAddress());
		}

		/**
		 * Empty if unknown.
		 * @return     string  Empty if unknown
		 */
		private static function getIpAddress(): string {
			return (string)($_SERVER["REMOTE_ADDR"] ?? "");
		}

		/**
		 * 0 if the cache is not available.
		 * @param      string  $cache_key  Cache key
		 * @return     int
		 */
		private static function countFailures(string $cache_key): int {
			try {
				return (int)Cache::get($cache_key, 0);
			}
			catch(\Throwable $cache_error) {
				return 0;
			}
		}
	}
