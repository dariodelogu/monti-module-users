<?php
	\Document::get()->title = $user->id ? ($user->username ?: $user->email) : __("New User");
	$this->parent(module_view("Admin::template"));
?>

<?php $this->start_section("admin_content") ?>
	<form method="POST" action="<?=$action?>">
		<?=csrf_input()?>
		<?=method_input($method ?? "POST")?>
		<?php if(!\Session::get_message("save_result", true)): ?>
			<div class="text-danger mb-3"><?=\Session::get_message("save_error")?></div>
		<?php endif; ?>
		<div class="card mb-3">
			<div class="card-body">
				<h2 class="h6 mb-3"><?=__("Account")?></h2>
				<div class="row">
					<div class="col-md-4 mb-3">
						<label><?=__("Username")?></label>
						<?=view("HTMLelements/input-text", [
							"attributes" => [
								"name" => "user_username",
								"data-format" => "username",
								"value" => \Session::get_input("user_username", $user->username),
								"placeholder" => __("Username"),
							]
						])?>
					</div>
					<div class="col-md-4 mb-3">
						<label><?=__("Email")?></label>
						<?=view("HTMLelements/input-email", [
							"attributes" => [
								"name" => "user_email",
								"value" => \Session::get_input("user_email", $user->email),
								"placeholder" => __("Email"),
							]
						])?>
					</div>
					<div class="col-md-4">
						<label><?=__("Enabled")?></label>
						<div>
							<?= view('HTMLelements/checkbox', [
								"text" => __("Yes/No"),
								"checked" => $user->enabled == 1,
								"attributes" => [
									"value" => 1,
									"name" => "user_enabled",
									"data-model" => $user->id
								]
							]) ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
				<h2 class="h6 mb-3"><?=__("Password")?></h2>
				<div class="row">
					<div class="col-md-4">
						<label><?=__("Password")?>*</label>
						<?=view("HTMLelements/input-password", [
							"attributes" => array_merge([
								"name" => "user_password",
								"value" => "",
								"placeholder" => __("Password"),
							], !$user->id ? ["required"] : [])
						])?>
					</div>
					<div class="col-md-4">
						<label><?=__("Password confirm")?>*</label>
						<?=view("HTMLelements/input-password", [
							"attributes" => array_merge([
								"name" => "user_password_confirm",
								"value" => "",
								"placeholder" => __("Password confirm"),
							], !$user->id ? ["required"] : [])
						])?>
					</div>
				</div>
			</div>
		</div>
		<div class="text-end mb-3">
			<button type="submit" class="btn btn-primary"><?=__("Save")?></button>
		</div>
	</form>
	<?=module_view("Users::username_input_script")?>
<?php $this->stop_section() ?>