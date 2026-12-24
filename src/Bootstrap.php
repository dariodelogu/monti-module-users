<?php
	namespace App\Modules\Users;

    class Bootstrap {

        /**
         * Registers the "Auth" alias and denies disabled users.
         */
        public function init() {
            class_alias(\App\Modules\Users\Auth::class, "Auth");
			//a disabled user has no permission
			\App\System\Authorization\Authorizer::resolver(
				User::class,
				fn(User $user) => $user->enabled ? null : false,
				100
			);
			new Users()->load_routes();
			\App\System\MVC\View\View::addModuleSourcePath(__DIR__ . "/views", "Users");
			\App\System\Project::pushModule("Users", Users::class);
			\App\System\Events\Manager::getEvent("robots.onGenerate")->addListener(function(\App\Classes\Robots\Robots $robots) {
				$robots->disallow("/users/");
			});
        }
    }