<?php
	namespace App\Modules\Users;

	use App\System\Http\ServerRequest;
	use App\System\Domain;
	use Illuminate\Database\Schema\Blueprint;

	class Users extends \App\System\MVC\Controller {

		public function setup(array $options = []) {
			$this->copyResources("Users", [
				"only" => [
					"config"
				]
			]);
		}

		/**
		 * Options asked to the user before running setup().
		 * The admin password is needed only on the first setup, when there are no users.
		 *
		 * @return     array  Option name => ["label" => string, "secret" => bool]
		 */
		public function setupOptions(): array {
			if($this->hasUsers()) {
				return [];
			}
			return [
				"admin_password" => [
					"label" => "Admin password",
					"secret" => true,
				],
			];
		}

		/**
		 * @return     array  List of arrays with "name" and "name_display"
		 */
		public function permissions(): array {
			return [
				[
					"name" => "users.show",
					"name_display" => "Show users"
				],
				[
					"name" => "users.create",
					"name_display" => "Create users"
				],
				[
					"name" => "users.edit",
					"name_display" => "Edit users"
				],
				[
					"name" => "users.delete",
					"name_display" => "Delete users"
				]
			];
		}

		/**
		 * Creates the admin if there are no users, "admin_password" is then required.
		 * @param      array  $options  "admin_password", required when there are no users
		 * @throws     \Exception  If the admin must be created without a password
		 */
		public function setupDatabase(array $options = []) {
			$schema = \App\System\Database::schema();

			if(!$schema->hasTable("users")) {
				$schema->create("users", function(Blueprint $table) {
					$table->integer("id", true);
					$table->string("code", 40)->nullable();
					$table->string("session_token")->nullable();
					$table->string("username", 50)->nullable();
					$table->string("email", 100)->nullable();
					$table->string("password")->nullable();
					$table->boolean("enabled")->default(false);
					$table->dateTime("created_at")->useCurrent();
					$table->dateTime("updated_at")->useCurrent()->useCurrentOnUpdate();
					$table->dateTime("deleted_at")->nullable();
					$table->unique("username");
					$table->unique("email");
				});
			}

			if(!$schema->hasTable("password_recovers")) {
				$schema->create("password_recovers", function(Blueprint $table) {
					$table->integer("id", true);
					$table->string("token", 40);
					$table->string("email");
					$table->integer("user_id");
					$table->dateTime("created_at")->useCurrent();
					$table->unique("token");
					$table->unique("user_id");
				});
			}

			//existing installations were created with a mandatory email
			$email_column = collect($schema->getColumns("users"))->firstWhere("name", "email");
			if(!$email_column["nullable"]) {
				$schema->table("users", function(Blueprint $table) {
					$table->string("email", 100)->nullable()->change();
				});
			}
			if(!$this->hasUsers()) {
				$this->createAdminUser($options["admin_password"] ?? "");
			}
		}

		/**
		 * Whether at least one user exists, soft-deleted ones included.
		 * hasTable() tells if the table exists, even if empty, and returns false when it's missing.
		 * exists() tells if the table has at least one row, and throws when the table is missing.
		 * The table is checked first because setupOptions() calls this method before setupDatabase() has created it.
		 * Checking only the table is not enough: it can exist and still be empty, and the admin must be created.
		 *
		 * @return     bool
		 */
		private function hasUsers(): bool {
			return \App\System\Database::schema()->hasTable("users") && \App\System\Database::table("users")->exists();
		}

		/**
		 * @param      string  $password  Plain password
		 * @throws     \Exception  If the password is empty
		 */
		private function createAdminUser(string $password): void {
			if(empty($password)) {
				throw new \Exception('Missing "admin_password" option');
			}
			\App\System\Database::table("users")->insert([
				"code" => \App\Classes\Str::rand_str(),
				"username" => "admin",
				"email" => "admin@app.loc",
				"password" => password_hash($password, PASSWORD_BCRYPT, [
					"cost" => (int)config("users.auth.passwords.bcrypt_cost", 12)
				]),
				"enabled" => 1
			]);
		}

		public function boot_admin() {
			\App\Modules\Admin\MenuComposer\MenuComposer::push([
				"title" => __("Users"),
				"link" => url("users.admin.list"),
				"icon" => "bi bi-people",
				"can" => "users.show"
			], "users");
		}

		/**
		 * @return     mixed  Module view "Users::login"
		 */
		public function login() {
			return module_view("Users::login", [
				"action" => url("users.authenticate"),
				"method" => "POST"
			]);
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse  To the previous page or home, or back to the login on failure
		 */
		public function authenticate(ServerRequest $request) {
			$result = false;
			$v = validator($request->all(), [
				"user_user" => ["required", "string"],
				"user_password" => ["required", "string"],
			]);
			
			if($v->success()) {
				$result = \Auth::attemptLogin($request->input("user_user"), $request->input("user_password"), $request->filled("remember_me"));
			}
			if($result) {
				if(\Session::contains("login_redirect_url")) {
					$redirect_to = \Session::get("login_redirect_url");
					\Session::delete("login_redirect_url");
					return redirect($redirect_to);
				}
				return redirect("/");
			}

			$is_blocked = $v->success() && LoginThrottle::isBlocked($request->input("user_user"));
			return redirect(url("users.login"), [
				"with_inputs" => true,
				"messages" => [
					"login_result" => false,
					"login_error" => $is_blocked ? __("Too many failed attempts, try again in a few minutes") : __("Wrong username or password")
				]
			]);
		}

		/**
		 * Dispatches "users.onLogout".
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function logout() {
			$user = \Auth::user();
			\Auth::logout();
			\App\System\Events\Manager::getEvent("users.onLogout")->dispatch($user);
			return redirect("/");
		}

		/**
		 * @return     mixed  Module view "Users::signup"
		 */
		public function signup() {
			return module_view("Users::signup", [
				"action" => url("users.signup_store"),
				"method" => "POST"
			]);
		}

		/**
		 * Dispatches "users.onRegister".
		 * Listeners of "users.onRegisterValidation" can add rules to $validation->rules.
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function signup_store(ServerRequest $request) {
			$validation = new \stdClass();
			$validation->rules = [
				"user_user" => ["required_without:user_email", "string", User::USERNAME_VALIDATION_RULE],
				"user_email" => ["required_without:user_user", "email"],
				"user_password" => ["required", "string", "min:" . $this->passwordMinLength(), "same:user_password_confirm"],
				"user_password_confirm" => ["required", "string", "same:user_password"]
			];
			\App\System\Events\Manager::getEvent("users.onRegisterValidation")->dispatch($validation, $request);
			$v = validator($request->all(), $validation->rules);

			$username = $request->input("user_user") ?: null;
			$email = $request->input("user_email") ?: null;

			//the error message stays generic, to not reveal which accounts exist
			if($v->success() && $this->getUniquenessError($username, $email) === null) {
				$u = new User();
				$u->enabled = 1;
				$u->code = \App\Classes\Str::rand_str();
				$u->username = $username;
				$u->email = $email;
				$u->password = $request->input("user_password");
				if($u->save()) {
					\App\System\Events\Manager::getEvent("users.onRegister")->dispatch($u);
					\Auth::attemptLogin($username ?? $email, $request->input("user_password"));
					return redirect("/");
				}
			}

			return redirect(url("users.signup"), [
				"with_inputs" => true,
				"messages" => [
					"signup_result" => false,
					"signup_error" => $this->isPasswordTooShort($request) ? $this->getPasswordTooShortError() : __("Something went wrong")
				]
			]);
		}

		/**
		 * Minimum length of a new password, "users.auth.passwords.min_length".
		 */
		private function passwordMinLength(): int {
			return (int)config("users.auth.passwords.min_length", 8);
		}

		/**
		 * Whether a password was sent and it is shorter than the minimum.
		 */
		private function isPasswordTooShort(ServerRequest $request): bool {
			$password = (string)$request->input("user_password");
			return $password !== "" && mb_strlen($password) < $this->passwordMinLength();
		}

		private function getPasswordTooShortError(): string {
			return __("The password must be at least :length characters", ["length" => $this->passwordMinLength()]);
		}

		/**
		 * @param      string  $token  Reset token
		 * @return     PasswordResetRequest|null  Null if unknown or expired
		 */
		private function get_token_data(#[\SensitiveParameter] $token) {
			$reset_request = PasswordResetRequest::where("token", $token)->orderBy("created_at", "desc")->first();
			if($reset_request?->is_expired()) {
				$reset_request->delete();
				return null;
			}
			return $reset_request;
		}

		/**
		 * If the email cannot be sent the request is deleted.
		 * @param      PasswordResetRequest  $req  Reset request
		 * @return     bool
		 */
		private function send_reset_email($req) {
			//a missing or wrong configuration must not change the answer, it would reveal the accounts
			try {
				$m = new \App\Classes\Email(config("email.PHPMailer"));
				$m->setFrom(config("email.sender.address"), config("email.sender.name"));
				$m->addAddress($req->user->email);
				$m->Subject = __("Password reset");
				$m->Body = __("It seems that you have forgotten your password, :link to restore it", ["link" => '<a href="' . Domain::getOrigin() . url("users.password.reset", ["token" => $req->token]) . '">' . __("click here") . '</a>']);
				$is_sent = $m->send();
			}
			catch(\Throwable $email_error) {
				error_log("Password reset email not sent: " . $email_error->getMessage());
				$is_sent = false;
			}
			if(!$is_sent) {
				$req->delete();
			}
			return $is_sent;
		}

		/**
		 * @return     mixed  Module view "Users::password_recover_email"
		 */
		public function password_recover() {
			return module_view("Users::password_recover_email", [
				"action" => url("users.password.recover_store"),
				"method" => "POST"
			]);
		}

		/**
		 * Same message in any case, to not reveal which accounts exist.
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function password_recover_store(ServerRequest $request) {
			$generic_message = __("You'll receive an email at the address you entered. Check your inbox to continue. If you haven't received it, check your spam or wait a few minutes and try again.");
			$v = validator($request->all(), [
				"user_email" => ["required", "email"]
			]);
			if(!$v->success()) {
				return redirect(url("users.password.recover"), [
					"messages" => [
						"reset_result" => true,
						"reset_message" => $generic_message
					]
				]);
			}

			$user = User::
			whereRaw("lower(email) = lower(?)", [$request->input("user_email")])
			->orWhereRaw("lower(username) = lower(?)", [$request->input("user_email")])
			->orWhere("code", $request->input("user_email"))
			->first();
			if($user === null || empty($user->email)) {
				return redirect(url("users.password.recover"), [
					"messages" => [
						"reset_result" => true,
						"reset_message" => $generic_message
					]
				]);
			}

			$last_reset = PasswordResetRequest::where("user_id", $user->id)->orderBy("created_at", "desc")->first();
			//an expired link is replaced by a new one
			if($last_reset?->is_expired()) {
				$last_reset->delete();
				$last_reset = null;
			}
			if($last_reset !== null) {
				//request too close to the previous one
				if($last_reset->trigger_throttling()) {
					return redirect(url("users.password.recover"), [
						"messages" => [
							"reset_result" => true,
							"reset_message" => $generic_message
						]
					]);
				}
			}
			else {
				$last_reset = PasswordResetRequest::create_for_user($user);
			}

			$this->send_reset_email($last_reset);

			return redirect(url("users.password.recover"), [
				"messages" => [
					"reset_result" => true,
					"reset_message" => $generic_message
				]
			]);
		}

		/**
		 * 404 if the token is unknown or expired.
		 * @param      string  $token  Reset token
		 * @return     mixed  Module view "Users::password_reset"
		 */
		public function password_reset(#[\SensitiveParameter] $token) {
			$request = $this->get_token_data($token);
			abort_if(!$request, 404);
			return module_view("Users::password_reset", [
				"action" => url("users.password.reset_store", ["token" => $token]),
				"method" => "POST"
			]);
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @param      string  $token  Reset token
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function password_reset_store(ServerRequest $request, #[\SensitiveParameter] $token) {
			$data = $this->get_token_data($token);
			abort_if(!$data, 404);
			$min_length = $this->passwordMinLength();
			$v = validator($request->all(), [
				"user_new_password" => ["required", "string", "min:" . $min_length, "same:user_confirm_password"],
				"user_confirm_password" => ["required", "string", "min:" . $min_length, "same:user_new_password"]
			]);
			if(!$v->success()) {
				return redirect(url("users.password.reset", ["token" => $token]), [
					"messages" => [
						"reset_result" => false,
						"reset_message" => __("Something went wrong")
					]
				]);
			}

			$data->user->password = $request->input("user_new_password");
			$data->user->save();
			PasswordResetRequest::where("token", $token)->delete();
			return redirect(url("users.login"), [
				"messages" => [
					"reset_result" => true,
					"reset_message" => __("Your password has been changed")
				]
			]);
		}

		/**
		 * @return     mixed  Module view "Users::admin/index"
		 */
		public function admin_list() {
			return module_view("Users::admin/index", [
				"advanced" => true
			]);
		}

		/**
		 * @param      ServerRequest  $request  Table request
		 * @return     array  MontiTable response
		 */
		public function admin_list_data(ServerRequest $request) {
			$model = \App\Modules\Users\User::query();
			$dt = new \App\Classes\MontiTable($model, $request);
			$dt->setColumnsOrder([
				"users.username",
				"users.created_at",
				"users.enabled",
				"users.username"
			]);
			$can_edit = \Auth::user()->can("users.edit");
			$can_delete = \Auth::user()->can("users.delete");
			$dt->parseRows(function($item) use ($can_edit, $can_delete) {
				$edit_btn = "";
				if($can_edit) {
					$edit_btn = '<a href="' . url("users.admin.edit", ["user_id" => $item->id]) . '" class="btn btn-sm text-primary">' . __("Edit") . '</a>';
				}
				$delete_btn = "";
				if($can_delete && $item->id !== \Auth::id()) {
					$delete_btn = '<a href="#" class="btn btn-sm text-danger btn-delete" data-model="' . $item->id . '">' . __("Delete") . '</a>';
				}
				return [
					$item->username,
					$item->created_at->format("d/m/Y H:i"),
					$item->enabled ? __("Yes") : __("No"),
					$edit_btn . $delete_btn
				];
			});
			return $dt->getResponseArray();
		}

		/**
		 * @return     mixed  Module view "Users::admin/form"
		 */
		public function admin_new() {
			return module_view("Users::admin/form", [
				"user" => new User(),
				"action" => url("users.admin.store"),
				"method" => "POST"
			]);
		}

		/**
		 * The new user is enabled only with "user_enabled".
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function admin_store(ServerRequest $request) {
			$v = validator($request->all(), [
				"user_enabled" => ["nullable", "boolean"],
				"user_username" => ["required_without:user_email", "string", User::USERNAME_VALIDATION_RULE],
				"user_email" => ["required_without:user_username", "string", "email"],
				"user_password" => ["required", "string", "min:" . $this->passwordMinLength(), "same:user_password_confirm"],
				"user_password_confirm" => ["required", "string", "same:user_password"]
			]);
			$username = $request->input("user_username") ?: null;
			$email = $request->input("user_email") ?: null;
			$error_message = __("Something went wrong");
			if($v->success()) {
				$error_message = $this->getUniquenessError($username, $email);
			}
			else if($this->isPasswordTooShort($request)) {
				$error_message = $this->getPasswordTooShortError();
			}
			if($v->success() && $error_message === null) {
				$user = new User();
				$user->code = \App\Classes\Str::rand_str();
				$user->enabled = $request->filled("user_enabled");
				$user->username = $username;
				$user->email = $email;
				$user->password = $request->input("user_password");
				$save = $user->save();
				if($save) {
					return redirect(url("users.admin.edit", ["user_id" => $user->id]));
				}
				$error_message = __("Something went wrong");
			}
			return redirect(url("users.admin.new"), [
				"with_inputs" => true,
				"messages" => [
					"save_result" => false,
					"save_error" => $error_message
				]
			]);
		}

		/**
		 * @param      int|string  $user_id  User id
		 * @return     mixed  Module view "Users::admin/form"
		 */
		public function admin_edit($user_id) {
			$user = User::findOr404($user_id);
			return module_view("Users::admin/form", [
				"user" => $user,
				"action" => url("users.admin.update", ["user_id" => $user->id]),
				"method" => "PATCH"
			]);
		}

		/**
		 * A new email deletes the pending reset links.
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|string  $user_id  User id
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function admin_update(ServerRequest $request, $user_id) {
			$user = User::findOr404($user_id);
			$username = $request->input("user_username") ?: null;
			$email = $request->input("user_email") ?: null;
			$v = validator($request->all(), [
				"user_enabled" => ["nullable", "boolean"],
				"user_username" => ["required_without:user_email", "string", User::USERNAME_VALIDATION_RULE],
				"user_email" => ["required_without:user_username", "string", "email"],
				"user_password" => ["nullable", "string", "min:" . $this->passwordMinLength(), "same:user_password_confirm"],
				"user_password_confirm" => ["nullable", "string", "same:user_password"]
			]);
			$error_message = __("Something went wrong");
			if($v->success()) {
				$error_message = $this->getUniquenessError($username, $email, $user->id);
			}
			else if($this->isPasswordTooShort($request)) {
				$error_message = $this->getPasswordTooShortError();
			}
			if($v->success() && $error_message === null) {
				$email_has_changed = $email !== $user->email;
				$password_has_changed = !empty($request->input("user_password"));
				$is_own_account = $user->id === \Auth::id();
				//read before the new password removes the token
				$was_remembered = $is_own_account && \Auth::isRemembered($user);
				$user->username = $username;
				$user->email = $email;
				//who disables their own account would be locked out
				$user->enabled = $is_own_account || $request->filled("user_enabled");
				if($password_has_changed) {
					$user->password = $request->input("user_password");
				}
				if($user->save()) {
					//who changes their own password stays logged in, the others must log in again
					if($is_own_account && $password_has_changed) {
						\Auth::startSession($user);
						if($was_remembered) {
							$user->setSessionToken();
						}
					}
					//reset links sent to the old address must stop working
					if($email_has_changed) {
						PasswordResetRequest::where("user_id", $user->id)->delete();
					}
					return redirect(url("users.admin.edit", ["user_id" => $user->id]));
				}
				$error_message = __("Something went wrong");
			}
			return redirect(url("users.admin.edit", ["user_id" => $user->id]), [
				"with_inputs" => true,
				"messages" => [
					"save_result" => false,
					"save_error" => $error_message
				]
			]);
		}

		/**
		 * Null values are not checked.
		 *
		 * @return     null|string  Error message, null if the values are available
		 */
		private function getUniquenessError(?string $username, ?string $email, ?int $exclude_user_id = null): ?string {
			if($username !== null && !User::isUsernameAvailable($username, $exclude_user_id)) {
				return __("Username already in use");
			}
			if($email !== null && !User::isEmailAvailable($email, $exclude_user_id)) {
				return __("Email already in use");
			}
			return null;
		}

		/**
		 * @param      int|string  $user_id  User id
		 * @return     bool
		 */
		public function admin_delete($user_id) {
			$user = User::findOr404($user_id);
			//deleting the own account would lock the user out
			if($user->id === \Auth::id()) {
				return false;
			}
			return (bool)$user->delete();
		}
	}