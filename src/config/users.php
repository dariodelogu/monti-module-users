<?php
	return [
		/**
		 * Public registration: GET /users/signup and the link in the login page
		 */
		"signup_enabled" => true,

		/**
		 * "Remember me" checkbox in the login page
		 */
		"remember_me" => false,

		/**
		 * Days the "remember me" cookie lasts
		 */
		"remember_me_days" => 365,

		"auth" => [
			"login" => [
				/**
				 * Failed logins of the same account (username or email) from the same address before the lock
				 */
				"max_attempts" => 5,

				/**
				 * Failed logins from the same address before the lock, whatever the account
				 */
				"max_attempts_per_ip" => 30,

				/**
				 * Minutes of the lock. Every failed login starts the count again
				 */
				"lock_minutes" => 15
			],
			"passwords" => [
				/**
				 * Minimum length of a new password (sign up, password reset, admin)
				 */
				"min_length" => 8,

				/**
				 * Cost of the bcrypt hash of the passwords. A higher value is slower to compute and to break
				 */
				"bcrypt_cost" => 12,

				/**
				 * Minutes a password reset link lasts
				 */
				"expire" => 15,

				/**
				 * Minutes to wait before asking a new reset email
				 */
				"throttle" => 1
			]
		]
	];
