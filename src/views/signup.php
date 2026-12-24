<?php
	\Document::get()->title = __("Sign up");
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
	<div class="d-flex" id="main-wrapper">
		<div class="container-fluid align-self-center w-100">
			<div class="row">
				<section class="col-sm-8 col-md-6 col-lg-4 m-auto">
					<?php if(!\Session::get_message("signup_result", true)): ?>
						<div class="text-danger"><?=\Session::get_message("signup_error")?></div>
					<?php endif; ?>
					<form method="POST" action="<?=$action?>">
						<?=csrf_input()?>
						<?=method_input($method ?? "POST")?>
						<div class="mb-3">
							<label><?=__("Username")?></label>
							<input type="text" class="form-control" name="user_user" data-format="username" value="<?=htmlspecialchars((string)\Session::get_input("user_user"))?>"/>
						</div>
						<div class="mb-3">
							<label><?=__("Email")?></label>
							<input type="email" class="form-control" name="user_email" value="<?=htmlspecialchars((string)\Session::get_input("user_email"))?>"/>
						</div>
						<div class="mb-3">
							<label><?=__("Password")?></label>
							<input type="password" class="form-control" name="user_password" required/>
						</div>
						<div class="mb-3">
							<label><?=__("Confirm your password")?></label>
							<input type="password" class="form-control" name="user_password_confirm" required/>
						</div>
						<div class="text-center">
							<button type="submit" class="btn btn-primary"><?=__("Signup")?></button>
						</div>
					</form>
					<?=module_view("Users::username_input_script")?>
				</section>
			</div>
		</div>
	</div>
<?php $this->stop_section() ?>