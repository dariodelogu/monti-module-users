<?php
	\Document::get()->title = __("Reset your password");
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
					<div class="row">
						<?php if(\Session::get_message("reset_result") === false): ?>
							<div class="text-danger"><?=\Session::get_message("reset_message")?></div>
						<?php endif; ?>
						<?php if(\Session::get_message("reset_result") === true): ?>
							<div class="text-success"><?=\Session::get_message("reset_message")?></div>
						<?php endif; ?>
						<form method="POST" action="<?=$action?>">
							<?=csrf_input()?>
							<?=method_input($method ?? "POST")?>
							<div class="mt-3">
								<div><?=__("Insert your account email")?></div>
								<div><?=__("You will receive an email with the steps to follow")?></div>
								<div>
									<input type="email" class="form-control" name="user_email" required/>
								</div>
							</div>
							<div class="mt-3 text-center">
								<button type="submit" class="btn btn-primary"><?=__("Confirm")?></button>
							</div>
						</form>
					</div>
				</section>
			</div>
		</div>
	</div>
<?php $this->stop_section() ?>