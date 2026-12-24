<?php
	router()->group("users", function($g) {
		router()->group("", function($g) {
			router()->group("", function($g) {
				$g->get("/login", "Users@login")->name("users.login");
				$g->post("/authenticate", "Users@authenticate")->name("users.authenticate");
			});
			router()->group("", function($g) {
				//public registration, a project can turn it off with config/users.php
				if(config("users.signup_enabled", true)) {
					$g->get("/signup", "Users@signup")->name("users.signup");
					$g->post("/signup-store", "Users@signup_store")->name("users.signup_store");
				}

				$g->get("/password-recover", "Users@password_recover")->name("users.password.recover");
				$g->post("/password-recover-store", "Users@password_recover_store")->name("users.password.recover_store");
				
				$g->addRoute(["GET", "POST"], "/password-reset/{token:[a-z0-9]+}", "Users@password_reset")->name("users.password.reset");
				$g->addRoute(["GET", "POST"], "/password-reset-store/{token:[a-z0-9]+}", "Users@password_reset_store")->name("users.password.reset_store");
			});
		})->middleware(\App\Modules\Users\Middlewares\NotIsLogged::class);

		router()->group("", function($g) {
			$g->get("/logout", "Users@logout")->name("users.logout");
		})->middleware(\App\Modules\Users\Middlewares\IsLogged::class);
	})->namespace("\App\Modules\Users");

	router()->group("/admin/users", function($g) {
		$g->get("/list", "Users@admin_list")->name("users.admin.list")
			->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "users.show");
		$g->get("/list/data", "Users@admin_list_data")->name("users.admin.index_data")
			->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "users.show");

		$g->get("/new", "Users@admin_new")->name("users.admin.new")
			->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "users.create");
		$g->post("/store", "Users@admin_store")->name("users.admin.store")
			->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "users.create");

		$g->get("/edit/{user_id:[0-9]+}", "Users@admin_edit")->name("users.admin.edit")
			->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "users.edit");
		$g->patch("/update/{user_id:[0-9]+}", "Users@admin_update")->name("users.admin.update")
			->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "users.edit");

		$g->delete("/delete/{user_id:[0-9]+}", "Users@admin_delete")->name("users.admin.delete")
			->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "users.delete");
	})
	->namespace("\App\Modules\Users")
	->middleware(\App\Modules\Users\Middlewares\IsLogged::class)
	->middleware(\App\Modules\Admin\Middlewares\AdminMiddleware::class);