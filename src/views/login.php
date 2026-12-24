<?php
	\Document::get()->title = __("Login");
	$this->parent(view("html"));
?>

<?php $this->start_style() ?>
	<style>
		#main-wrapper {
			min-height: 100vh;
		}
	</style>
<?php $this->stop_style() ?>

<?php $this->start_section("body") ?>
	<div class="d-flex w-100" id="main-wrapper">
		<div class="container-fluid align-self-center w-100">
			<div class="row">
				<section class="col-sm-8 col-md-6 col-lg-4 m-auto">
					<?php if(!\Session::get_message("login_result", true)): ?>
						<div class="text-danger"><i class="fas fa-exclamation-circle me-2"></i><?=\Session::get_message("login_error")?></div>
					<?php endif; ?>
					<?php if(\Session::get_message("password_change_result", false)) : ?>
						<div class="text-success"><i class="fas fa-check-circle me-2"></i><?=__("Your password has been changed")?></div>
					<?php endif; ?>
					<?php if(\Session::get_message("reset_result", false) === true) : ?>
						<div class="text-success"><i class="fas fa-check-circle me-2"></i><?=\Session::get_message("reset_message")?></div>
					<?php endif; ?>
					<form method="POST" action="<?=$action?>">
						<?=csrf_input()?>
						<?=method_input($method ?? "POST")?>
						<div class="mb-3">
							<label class="col-12 p-0"><?=__("Username or email")?></label>
							<div>
								<input type="text" class="form-control" name="user_user" value="<?=htmlspecialchars((string)\Session::get_input("user_user"))?>" required/>
							</div>
						</div>
						<div class="mb-3">
							<label class="col-12 p-0"><?=__("Password")?></label>
							<div>
								<input type="password" class="form-control" name="user_password" required/>
							</div>
							<div class="row my-3">
								<div class="col-md-6">
									<?php
										if(config("users.remember_me", false)) {
											view("HTMLelements/checkbox", [
												"text" => __("Remember me"),
												"attributes" => [
													"name" => "remember_me",
													"value" => 1,
												]
											])->render();
										}
									?>
								</div>
								<div class="col-md-6 text-md-end mt-2 mt-md-0">
										<a href="<?=url("users.password.recover")?>" title="<?=__("Forgot your password?")?>"><?=__("Forgot your password?")?></a>
								</div>
							</div>
						</div>
						<div class="mb-3 text-center">
							<button type="submit" class="btn btn-primary">
								<?=__("Sign in")?>
							</button>
						</div>
					</form>
					<?php if(config("users.signup_enabled", true)): ?>
						<div class="text-center">
							<a href="<?=url("users.signup")?>" title="<?=__("or signup now!")?>"><?=__("or signup now!")?></a>
						</div>
					<?php endif; ?>
				</section>
			</div>
		</div>
	</div>
<?php $this->stop_section() ?>